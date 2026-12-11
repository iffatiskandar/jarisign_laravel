/**
 * Recognition page: camera -> MediaPipe Holistic -> 287-dim vector -> ONNX Runtime Web.
 *
 * The vector contract matches training/01_prep.py exactly:
 *   13 pose x 3, 40 face x 3, 21 left x 3, 21 right x 3, left flag, right flag = 287
 * Normalise by shoulder midpoint and width before zero-filling absent hands.
 * A frame without a complete face set is invalid, as in training.
 */
import { FilesetResolver, HolisticLandmarker } from '@mediapipe/tasks-vision';
import * as ort from 'onnxruntime-web';

const POSE_IDX = [0, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 23, 24];
// Subset of the first 468 face mesh points, from config.yaml.
const FACE_IDX = [61, 291, 0, 17, 84, 314, 91, 321,
    13, 14, 82, 312, 78, 308,
    70, 63, 105, 66, 107,
    336, 296, 334, 293, 300,
    33, 133, 159, 145,
    362, 263, 386, 374,
    1, 2, 98, 327,
    172, 397, 234, 454];
const EPS = 1e-3;
const SEQ_LEN = 60;
const CAPTURE_MS = 1000;
const MIN_VALID_FRAMES = 5;

// Auto-capture (opt-in): segment one sign by hand travel, then reuse the 1 s path.
// Thresholds are hand travel over MOTION_WINDOW_MS, in shoulder widths.
const MOTION_WINDOW_MS = 300;
const MOTION_START = 0.07;
const MOTION_STOP = 0.04;
const MOTION_START_FRAMES = 2;
const MOTION_STOP_FRAMES = 6;
const AUTO_MAX_MS = 6000;
const AUTO_COOLDOWN_MS = 900;

const POSE_CONNECTIONS = [
    [0, 7], [0, 8], [7, 9], [8, 10], [9, 11], [10, 12], [11, 12],
    [11, 13], [12, 14], [13, 15], [14, 16], [11, 23], [12, 24], [23, 24],
];
const HAND_CONNECTIONS = [
    [0, 1], [1, 2], [2, 3], [3, 4], [0, 5], [5, 6], [6, 7], [7, 8],
    [5, 9], [9, 10], [10, 11], [11, 12], [9, 13], [13, 14], [14, 15],
    [15, 16], [13, 17], [17, 18], [18, 19], [19, 20], [0, 17],
];

const root = document.getElementById('recognition-root');
if (root) {
    start(root).catch((error) => {
        console.error(error);
        setStatus(window.JariSign.t('error.start') + error.message, 'error');
    });
}

async function start(rootEl) {
    const cfg = JSON.parse(document.getElementById('recognition-config').textContent);
    const glossByIndex = cfg.glosses;

    const video = document.getElementById('camera');
    const overlay = document.getElementById('camera-overlay');
    const recordButton = document.getElementById('record');
    const startCameraButton = document.getElementById('start-camera');
    const progress = document.getElementById('capture-progress');
    const status = document.getElementById('status');
    const loadProgress = document.getElementById('model-progress');
    const resultRegion = document.getElementById('result');
    const debugToggle = document.getElementById('debug-toggle');
    const overlayToggle = document.getElementById('overlay-toggle');
    const modeRecordButton = document.getElementById('mode-record');
    const modeAutoButton = document.getElementById('mode-auto');
    const ttsToggle = document.getElementById('tts-toggle');
    const transcript = document.getElementById('transcript');
    const toast = document.getElementById('toast');

    let session = null;
    let holistic = null;
    let stream = null;
    let recording = false;
    let lastResult = null;
    let lastHands = null;
    let recognitionSessionId = null;
    let lastRecognitionId = null;
    let debugVisible = false;
    let liveLoop = null;
    let lastLiveDetect = 0;
    let taskAsset = null;
    let delegate = 'GPU';
    let swapping = false;
    let detectFailureReported = false;
    let livePoseReported = false;
    let livePoseSeen = false;
    let liveStartedAt = 0;
    let noPoseHinted = false;
    let autoMode = false;
    let autoState = 'idle';
    let autoFrames = [];
    let preRoll = [];
    let autoStartedAt = 0;
    let cooldownUntil = 0;
    let motionRun = 0;
    let stillRun = 0;
    let motionHistory = [];

    ttsToggle.checked = window.JariSign.tts;
    autoMode = localStorage.getItem('jarisign-auto') === '1';
    const debugLabel = debugToggle.closest('label');
    debugLabel.style.display = cfg.debug ? '' : 'none';
    renderCaptureMode();

    function renderCaptureMode() {
        modeRecordButton.setAttribute('aria-checked', autoMode ? 'false' : 'true');
        modeAutoButton.setAttribute('aria-checked', autoMode ? 'true' : 'false');
        recordButton.textContent = window.JariSign.t(autoMode ? 'record.stop_auto' : 'record.1s');
    }

    ort.env.wasm.numThreads = 1;
    ort.env.wasm.simd = true;
    ort.env.wasm.wasmPaths = '/ort/';

    function setStatus(message, tone = 'info') {
        status.textContent = message;
        status.dataset.tone = tone;
    }

    function showToast(message) {
        toast.textContent = message;
        toast.hidden = false;
        window.clearTimeout(showToast.timer);
        showToast.timer = window.setTimeout(() => { toast.hidden = true; }, 2600);
    }

    // ---- Model + landmarker loading with determinate progress -----------------
    async function fetchBuffer(url, onProgress) {
        return new Promise((resolve, reject) => {
            const xhr = new XMLHttpRequest();
            xhr.open('GET', url, true);
            xhr.responseType = 'arraybuffer';
            xhr.onprogress = (event) => {
                if (event.lengthComputable) {
                    onProgress(event.loaded / event.total);
                }
            };
            xhr.onload = () => (xhr.status === 200 ? resolve(xhr.response) : reject(new Error(`HTTP ${xhr.status} for ${url}`)));
            xhr.onerror = () => reject(new Error(`Network error loading ${url}`));
            xhr.send();
        });
    }

    async function loadModels() {
        loadProgress.hidden = false;
        setStatus(window.JariSign.t('status.loading_landmarks'));
        taskAsset = new Uint8Array(await fetchBuffer('/mediapipe/holistic_landmarker.task', (fraction) => {
            loadProgress.value = Math.round(fraction * 65);
        }));

        setStatus(window.JariSign.t('status.loading_model'));
        const modelBuffer = await fetchBuffer(cfg.modelPath, (fraction) => {
            loadProgress.value = 65 + Math.round(fraction * 20);
        });

        setStatus(window.JariSign.t('status.starting_ort'));
        session = await ort.InferenceSession.create(modelBuffer, {
            executionProviders: ['wasm'],
            graphOptimizationLevel: 'all',
        });
        if (session.inputNames.length !== 1) {
            throw new Error('Expected a single model input.');
        }
        loadProgress.value = 90;

        setStatus(window.JariSign.t('status.starting_landmarker'));
        try {
            holistic = await createLandmarker('GPU');
            delegate = 'GPU';
        } catch (error) {
            console.warn('GPU delegate failed, retrying on CPU.', error);
            holistic = await createLandmarker('CPU');
            delegate = 'CPU';
        }

        loadProgress.value = 100;
        loadProgress.hidden = true;
        setStatus(window.JariSign.t('status.ready'));
        startCameraButton.disabled = false;
        updateDebug();
    }

    async function createLandmarker(kind) {
        const fileset = await FilesetResolver.forVisionTasks('/mediapipe/wasm');
        return HolisticLandmarker.createFromOptions(fileset, holisticOptions(taskAsset, kind));
    }

    async function fallbackToCpu(reason) {
        if (swapping || delegate === 'CPU' || !taskAsset) {
            return;
        }
        swapping = true;
        delegate = 'CPU';
        try {
            holistic = await createLandmarker('CPU');
            console.warn('[JariSign] landmarker fell back to CPU.', reason);
            setStatus(window.JariSign.t('status.cpu_fallback'));
        } catch (error) {
            console.error('[JariSign] CPU fallback failed.', error);
        } finally {
            swapping = false;
        }
    }

    function holisticOptions(buffer, delegateKind) {
        return {
            baseOptions: { modelAssetBuffer: buffer, delegate: delegateKind },
            runningMode: 'VIDEO',
            minFaceDetectionConfidence: 0.5,
            minFacePresenceConfidence: 0.5,
            minPoseDetectionConfidence: 0.5,
            minPosePresenceConfidence: 0.5,
            minHandLandmarksConfidence: 0.5,
            outputFaceBlendshapes: false,
            outputPoseSegmentationMasks: false,
        };
    }

    // ---- Camera ---------------------------------------------------------------
    async function startCamera() {
        startCameraButton.disabled = true;
        try {
            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'user', width: { ideal: 960 }, height: { ideal: 720 } },
                audio: false,
            });
            video.srcObject = stream;
            await video.play();
            overlay.width = video.videoWidth || 960;
            overlay.height = video.videoHeight || 720;
            document.getElementById('camera-placeholder').hidden = true;
            recordButton.disabled = false;
            livePoseReported = false;
            livePoseSeen = false;
            noPoseHinted = false;
            detectFailureReported = false;
            resetAutoMotion();
            liveStartedAt = performance.now();
            setStatus(window.JariSign.t('status.camera_ready'));
            watchLiveOverlay();
        } catch (error) {
            startCameraButton.disabled = false;
            setStatus(window.JariSign.t('error.camera') + error.message, 'error');
        }
    }

    function watchLiveOverlay() {
        if (liveLoop) {
            cancelAnimationFrame(liveLoop);
        }
        const tick = () => {
            liveLoop = requestAnimationFrame(tick);
            if (!holistic || recording || video.readyState < 2) {
                return;
            }
            if (!overlayToggle.checked && !autoMode) {
                clearOverlay();
                return;
            }
            const now = Math.round(performance.now());
            if (now - lastLiveDetect < 66) {
                return;
            }
            lastLiveDetect = now;
            try {
                const result = normaliseResult(holistic.detectForVideo(video, now));
                lastHands = result;
                const poseCount = result.poseLandmarks ? result.poseLandmarks.length : 0;
                if (!livePoseReported) {
                    livePoseReported = true;
                    console.info('[JariSign] live landmarks', {
                        delegate,
                        pose: poseCount,
                        left: result.leftHandLandmarks ? result.leftHandLandmarks.length : 0,
                        right: result.rightHandLandmarks ? result.rightHandLandmarks.length : 0,
                    });
                }
                if (poseCount) {
                    livePoseSeen = true;
                } else if (!livePoseSeen && now - liveStartedAt > 4000) {
                    if (delegate === 'GPU') {
                        // Some browsers accept the GPU delegate but return no landmarks.
                        liveStartedAt = now;
                        fallbackToCpu('no pose detected with the GPU delegate');
                    } else if (!noPoseHinted) {
                        noPoseHinted = true;
                        setStatus(window.JariSign.t('status.no_body'));
                    }
                }
                drawLandmarks(result);
                if (autoMode) {
                    updateAuto(result, now);
                }
            } catch (error) {
                if (!detectFailureReported) {
                    detectFailureReported = true;
                    console.error('[JariSign] landmark detection failed', error);
                    setStatus(window.JariSign.t('error.detection_status') + error.message, 'error');
                }
                fallbackToCpu(error);
            }
        };
        tick();
    }

    // ---- Landmark drawing -----------------------------------------------------
    // tasks-vision returns NormalizedLandmark[][] (one array per detected face,
    // pose, or hand). The app works with the single (first) set.
    function unwrapLandmarks(value) {
        if (!Array.isArray(value) || value.length === 0) {
            return null;
        }
        return Array.isArray(value[0]) ? value[0] : value;
    }

    function normaliseResult(raw) {
        return {
            poseLandmarks: unwrapLandmarks(raw.poseLandmarks),
            faceLandmarks: unwrapLandmarks(raw.faceLandmarks),
            leftHandLandmarks: unwrapLandmarks(raw.leftHandLandmarks),
            rightHandLandmarks: unwrapLandmarks(raw.rightHandLandmarks),
        };
    }

    function clearOverlay() {
        const ctx = overlay.getContext('2d');
        ctx.clearRect(0, 0, overlay.width, overlay.height);
    }

    function drawLandmarks(result) {
        const ctx = overlay.getContext('2d');
        const w = overlay.width;
        const h = overlay.height;
        ctx.clearRect(0, 0, w, h);
        if (!result) {
            return;
        }

        const line = (points, connections, color) => {
            if (!points || points.length < 21) {
                return;
            }
            ctx.strokeStyle = color;
            ctx.lineWidth = Math.max(2, w / 320);
            ctx.beginPath();
            for (const [a, b] of connections) {
                const pa = points[a];
                const pb = points[b];
                if (!pa || !pb) {
                    continue;
                }
                ctx.moveTo(pa.x * w, pa.y * h);
                ctx.lineTo(pb.x * w, pb.y * h);
            }
            ctx.stroke();
            ctx.fillStyle = color;
            for (const point of points) {
                ctx.beginPath();
                ctx.arc(point.x * w, point.y * h, Math.max(2, w / 400), 0, Math.PI * 2);
                ctx.fill();
            }
        };

        line(result.poseLandmarks, POSE_CONNECTIONS, '#38bdf8');
        line(result.leftHandLandmarks, HAND_CONNECTIONS, '#f472b6');
        line(result.rightHandLandmarks, HAND_CONNECTIONS, '#fbbf24');
    }

    // ---- Auto-capture (opt-in) -------------------------------------------------
    // Runs one inference per completed sign, not per frame. A sign starts when
    // hand travel crosses MOTION_START and ends after a short stillness.
    function handCentroid(landmarks) {
        if (!landmarks || landmarks.length === 0) {
            return null;
        }
        let x = 0;
        let y = 0;
        for (const point of landmarks) {
            x += point.x;
            y += point.y;
        }
        return { x: x / landmarks.length, y: y / landmarks.length };
    }

    function shoulderSpan(result) {
        const pose = result.poseLandmarks;
        if (!pose || pose.length < 25) {
            return 0;
        }
        return Math.hypot(pose[12].x - pose[11].x, pose[12].y - pose[11].y);
    }

    function recordMotion(result, now) {
        const pose = result.poseLandmarks;
        const wrist = (index) => (pose && pose.length > index ? { x: pose[index].x, y: pose[index].y } : null);
        const sample = {
            t: now,
            l: handCentroid(result.leftHandLandmarks),
            r: handCentroid(result.rightHandLandmarks),
            wl: wrist(15),
            wr: wrist(16),
            span: shoulderSpan(result),
        };
        motionHistory.push(sample);
        while (motionHistory.length > 2 && now - motionHistory[0].t > MOTION_WINDOW_MS * 2) {
            motionHistory.shift();
        }
        return sample;
    }

    // Hand travel over the motion window, in shoulder widths (less camera-distance sensitive).
    function movement(sample) {
        const target = sample.t - MOTION_WINDOW_MS;
        let baseline = null;
        for (const item of motionHistory) {
            if (item.t <= target) {
                baseline = item;
            } else {
                break;
            }
        }
        if (!baseline) {
            baseline = motionHistory[0];
        }
        if (!baseline || baseline === sample) {
            return 0;
        }
        const span = sample.span || baseline.span;
        if (!(span > 0.02)) {
            return 0;
        }
        let travel = 0;
        for (const [a, b] of [
            [sample.l, baseline.l],
            [sample.r, baseline.r],
            [sample.wl, baseline.wl],
            [sample.wr, baseline.wr],
        ]) {
            if (a && b) {
                travel = Math.max(travel, Math.hypot(a.x - b.x, a.y - b.y));
            }
        }
        return travel / span;
    }

    function resetAutoMotion() {
        autoState = 'idle';
        autoFrames = [];
        preRoll = [];
        autoStartedAt = 0;
        cooldownUntil = 0;
        motionRun = 0;
        stillRun = 0;
        motionHistory = [];
        rootEl.dataset.autoState = 'idle';
        rootEl.dataset.autoMotion = '0';
    }

    function updateAuto(result, now) {
        if (autoState === 'cooldown') {
            if (now < cooldownUntil) {
                return;
            }
            autoState = 'idle';
            motionHistory = [];
            preRoll = [];
        }

        const sample = recordMotion(result, now);
        const travel = movement(sample);
        rootEl.dataset.autoState = autoState;
        rootEl.dataset.autoMotion = travel.toFixed(3);

        if (autoState === 'idle') {
            preRoll.push({ pose: result.poseLandmarks, face: result.faceLandmarks, left: result.leftHandLandmarks, right: result.rightHandLandmarks });
            if (preRoll.length > 3) {
                preRoll.shift();
            }
            motionRun = travel >= MOTION_START ? motionRun + 1 : 0;
            if (motionRun >= MOTION_START_FRAMES) {
                autoState = 'signing';
                autoStartedAt = now;
                autoFrames = preRoll.slice();
                stillRun = 0;
                setStatus(window.JariSign.t('status.sign_detected'));
            }
            return;
        }

        autoFrames.push({ pose: result.poseLandmarks, face: result.faceLandmarks, left: result.leftHandLandmarks, right: result.rightHandLandmarks });
        stillRun = travel <= MOTION_STOP ? stillRun + 1 : 0;

        const elapsed = now - autoStartedAt;
        if (stillRun >= MOTION_STOP_FRAMES || elapsed >= AUTO_MAX_MS) {
            const frames = autoFrames;
            autoFrames = [];
            preRoll = [];
            motionHistory = [];
            autoState = 'cooldown';
            cooldownUntil = now + AUTO_COOLDOWN_MS;
            processFrames(frames, elapsed, 0).catch((error) => {
                console.error('[JariSign] auto-capture failed', error);
                setStatus(window.JariSign.t('error.auto_capture') + error.message, 'error');
                autoState = 'idle';
            });
        }
    }

    // ---- Capture + vector -----------------------------------------------------
    async function capture() {
        if (recording || !holistic || !session) {
            return;
        }
        recording = true;
        resetAutoMotion();
        lastRecognitionId = null;
        document.getElementById('feedback-link').hidden = true;
        recordButton.disabled = true;
        recordButton.setAttribute('aria-busy', 'true');
        progress.value = 0;
        progress.hidden = false;
        resultRegion.dataset.state = 'working';
        setStatus(window.JariSign.t('status.recording'));

        const frames = [];
        let detectErrors = 0;
        const started = performance.now();
        let lastTimestamp = 0;

        await new Promise((resolve) => {
            const step = () => {
                const elapsed = performance.now() - started;
                progress.value = Math.min(100, Math.round((elapsed / CAPTURE_MS) * 100));
                if (video.readyState >= 2) {
                    const timestamp = Math.round(performance.now());
                    if (timestamp > lastTimestamp) {
                        lastTimestamp = timestamp;
                        try {
                            const result = normaliseResult(holistic.detectForVideo(video, timestamp));
                            if (overlayToggle.checked) {
                                drawLandmarks(result);
                            }
                            frames.push({
                                pose: result.poseLandmarks,
                                face: result.faceLandmarks,
                                left: result.leftHandLandmarks,
                                right: result.rightHandLandmarks,
                            });
                        } catch (error) {
                            detectErrors += 1;
                            if (detectErrors === 1) {
                                console.error('[JariSign] landmark detection failed during capture', error);
                                fallbackToCpu(error);
                            }
                        }
                    }
                }
                if (elapsed >= CAPTURE_MS) {
                    resolve();
                } else {
                    requestAnimationFrame(step);
                }
            };
            requestAnimationFrame(step);
        });

        recording = false;
        recordButton.removeAttribute('aria-busy');
        recordButton.disabled = false;
        progress.hidden = true;
        clearOverlay();

        await processFrames(frames, CAPTURE_MS, detectErrors);
    }

    async function processFrames(frames, elapsedMs, detectErrors) {
        const captured = frames.length;
        const handsSeen = frames.filter((frame) => frame.left || frame.right).length;
        const vectors = frames.map(frameToVector).filter(Boolean);
        const fps = elapsedMs > 0 ? captured / (elapsedMs / 1000) : 0;
        const handRatio = captured ? handsSeen / captured : 0;
        const handPose = describeHands(frames);
        const debugInfo = { fps, captured, valid: vectors.length, handRatio, detectErrors, handPose };

        if (vectors.length < MIN_VALID_FRAMES) {
            lastResult = null;
            if (captured && detectErrors >= captured) {
                renderError(window.JariSign.t('error.detection'));
                setStatus(window.JariSign.t('status.detection_failed'), 'error');
            } else {
                renderError(window.JariSign.t('error.no_usable_pose'));
                setStatus(window.JariSign.t('status.no_usable_pose'), 'error');
            }
            await logAttempt({ glossId: null, confidence: null, latency: null });
            updateDebug(debugInfo);
            return;
        }

        const data = resample(vectors);
        const tensor = new ort.Tensor('float32', data, [1, SEQ_LEN, 287]);
        let outputs;
        const inferenceStarted = performance.now();
        try {
            outputs = await session.run({ [session.inputNames[0]]: tensor });
        } catch (error) {
            lastResult = null;
            renderError(window.JariSign.t('error.inference'));
            setStatus(window.JariSign.t('error.inference_status') + error.message, 'error');
            await logAttempt({ glossId: null, confidence: null, latency: null });
            updateDebug(debugInfo);
            return;
        }
        const latency = performance.now() - inferenceStarted;
        const logits = outputs[session.outputNames[0]].data;
        const candidates = rankCandidates(logits);

        if (candidates.length === 0) {
            lastResult = null;
            renderError(window.JariSign.t('error.no_gloss'));
            setStatus('No active gloss available for the model output.', 'error');
            await logAttempt({ glossId: null, confidence: null, latency });
            updateDebug({ ...debugInfo, latency });
            return;
        }

        const top = candidates[0];
        const accepted = top.probability >= cfg.threshold;
        lastResult = { candidates, accepted, latency };

        renderResult();
        setStatus(window.JariSign.t(accepted ? 'status.recognised' : 'status.uncertain'));

        if (accepted) {
            const spoken = top.gloss[window.JariSign.lang === 'en' ? 'en' : 'bm'];
            appendTranscript(spoken);
            if (window.JariSign.tts) {
                window.JariSign.speak(spoken);
            }
        }

        await logAttempt({
            glossId: accepted ? top.gloss.id : null,
            confidence: accepted ? top.probability : top.probability,
            latency,
        });
        updateDebug({ ...debugInfo, latency, candidates });
    }

    function frameToVector(frame) {
        const pose = frame.pose;
        const face = frame.face;
        if (!pose || pose.length < 25) {
            return null;
        }
        // Training rejects frames whose face points are not all finite, so a
        // missing or partial face set makes the whole frame invalid.
        if (!face || face.length < 468 || !FACE_IDX.every((index) => isFinitePoint(face[index]))) {
            return null;
        }
        const p11 = pose[11];
        const p12 = pose[12];
        if (!isFinitePoint(p11) || !isFinitePoint(p12)) {
            return null;
        }
        const width = Math.hypot(p12.x - p11.x, p12.y - p11.y);
        if (!(width >= EPS)) {
            return null;
        }
        const mid = {
            x: (p11.x + p12.x) / 2,
            y: (p11.y + p12.y) / 2,
            z: (p11.z + p12.z) / 2,
        };

        const out = new Float32Array(287);
        let offset = 0;
        for (const index of POSE_IDX) {
            const point = pose[index];
            if (!isFinitePoint(point)) {
                return null;
            }
            out[offset++] = (point.x - mid.x) / width;
            out[offset++] = (point.y - mid.y) / width;
            out[offset++] = (point.z - mid.z) / width;
        }

        for (const index of FACE_IDX) {
            const point = face[index];
            out[offset++] = (point.x - mid.x) / width;
            out[offset++] = (point.y - mid.y) / width;
            out[offset++] = (point.z - mid.z) / width;
        }

        const left = frame.left && frame.left.length >= 21 ? frame.left : null;
        const right = frame.right && frame.right.length >= 21 ? frame.right : null;
        if ((left && !left.every(isFinitePoint)) || (right && !right.every(isFinitePoint))) {
            return null;
        }

        if (left) {
            for (const point of left) {
                out[offset++] = (point.x - mid.x) / width;
                out[offset++] = (point.y - mid.y) / width;
                out[offset++] = (point.z - mid.z) / width;
            }
        } else {
            offset += 63;
        }

        if (right) {
            for (const point of right) {
                out[offset++] = (point.x - mid.x) / width;
                out[offset++] = (point.y - mid.y) / width;
                out[offset++] = (point.z - mid.z) / width;
            }
        } else {
            offset += 63;
        }

        out[285] = left ? 1 : 0;
        out[286] = right ? 1 : 0;
        return out;
    }

    function isFinitePoint(point) {
        return point && Number.isFinite(point.x) && Number.isFinite(point.y) && Number.isFinite(point.z);
    }

    // ---- Hand pose description (geometric, no model) ---------------------------
    // Landmark topology: 0 wrist; thumb 1-4, index 5-8, middle 9-12,
    // ring 13-16, pinky 17-20. Curl is judged from the angle at each
    // interphalangeal joint, which is scale-invariant, so no normalisation
    // beyond MediaPipe's own output is needed.
    const FINGER_CHAINS = {
        thumb: [1, 2, 3, 4],
        index: [5, 6, 7, 8],
        middle: [9, 10, 11, 12],
        ring: [13, 14, 15, 16],
        pinky: [17, 18, 19, 20],
    };

    function jointAngle(a, b, c) {
        const abx = a.x - b.x, aby = a.y - b.y, abz = (a.z ?? 0) - (b.z ?? 0);
        const bcx = c.x - b.x, bcy = c.y - b.y, bcz = (c.z ?? 0) - (b.z ?? 0);
        const dot = abx * bcx + aby * bcy + abz * bcz;
        const magA = Math.hypot(abx, aby, abz);
        const magB = Math.hypot(bcx, bcy, bcz);
        if (!(magA > 1e-6 && magB > 1e-6)) {
            return 180;
        }
        return (Math.acos(Math.min(1, Math.max(-1, dot / (magA * magB)))) * 180) / Math.PI;
    }

    // A finger is extended when its interphalangeal joints stay near straight.
    function fingerExtended(landmarks, chain) {
        const [mcp, pip, dip, tip] = chain.map((i) => landmarks[i]);
        return jointAngle(mcp, pip, dip) > 160 && jointAngle(pip, dip, tip) > 150;
    }

    function handShapeName(states, thumbOpposed, spread) {
        const [thumb, index, middle, ring, pinky] = states;
        const others = [index, middle, ring, pinky];
        if (others.every(Boolean) && !thumb) return 'open palm';
        if (!others.some(Boolean) && !thumb) return 'fist';
        if (index && !middle && !ring && !pinky) return thumb ? 'L shape' : 'pointing';
        if (index && middle && !ring && !pinky) return 'peace sign';
        if (index && pinky && !middle && !ring) return 'rock sign';
        if (thumb && !others.some(Boolean)) return 'thumbs up/side';
        if (thumb && index && !middle && !ring && !pinky) return 'pinch/L';
        if (others.every(Boolean) && thumb && spread > 0.5) return 'spread palm';
        if (others.every(Boolean) && thumb) return 'all fingers open';
        return states.map((s) => (s ? 'ext' : 'curl')).join('-');
    }

    // Thumb opposition: thumb tip near the index or middle MCP pad.
    function thumbOpposed(landmarks, scale) {
        const tip = landmarks[4];
        const near = Math.min(
            Math.hypot(tip.x - landmarks[5].x, tip.y - landmarks[5].y, (tip.z ?? 0) - (landmarks[5].z ?? 0)),
            Math.hypot(tip.x - landmarks[9].x, tip.y - landmarks[9].y, (tip.z ?? 0) - (landmarks[9].z ?? 0)),
        );
        return scale > 1e-6 && near / scale < 0.45;
    }

    // Spread: angle between index and pinky metacarpal directions at the wrist.
    function fingerSpread(landmarks) {
        const wrist = landmarks[0];
        const indexMcp = landmarks[5];
        const pinkyMcp = landmarks[17];
        return jointAngle(indexMcp, wrist, pinkyMcp) / 180;
    }

    // Scale reference: wrist -> middle MCP (palm length), view-independent-ish.
    function handScale(landmarks) {
        const wrist = landmarks[0];
        const midMcp = landmarks[9];
        return Math.hypot(midMcp.x - wrist.x, midMcp.y - wrist.y, (midMcp.z ?? 0) - (wrist.z ?? 0));
    }

    // Aggregate per-finger states over the clip by majority vote, then name
    // the shape from the winning state. Returns null when hands were absent.
    function describeHands(frames) {
        const seen = { left: [], right: [] };
        for (const frame of frames) {
            for (const side of ['left', 'right']) {
                const hand = frame[side];
                if (hand && hand.length >= 21 && hand.every(isFinitePoint)) {
                    const scale = handScale(hand);
                    seen[side].push({
                        states: Object.values(FINGER_CHAINS).map((chain) => fingerExtended(hand, chain)),
                        opposed: thumbOpposed(hand, scale),
                        spread: fingerSpread(hand),
                    });
                }
            }
        }
        const describe = (side) => {
            const samples = seen[side];
            if (samples.length === 0) {
                return null;
            }
            const states = [0, 1, 2, 3, 4].map((i) => samples.filter((s) => s.states[i]).length > samples.length / 2);
            const opposed = samples.filter((s) => s.opposed).length > samples.length / 2;
            const spread = samples.reduce((sum, s) => sum + s.spread, 0) / samples.length;
            return {
                shape: handShapeName(states, opposed, spread),
                states,
                opposed,
                spread: Math.round(spread * 100) / 100,
            };
        };
        return { left: describe('left'), right: describe('right') };
    }

    function formatHandDescription(name, info) {
        const detail = info.states.map((s) => (s ? '1' : '0')).join('');
        const extras = [
            info.opposed ? 'thumb opposed' : null,
            `spread ${info.spread}`,
        ].filter(Boolean).join(', ');
        return `${name} [${detail}] — ${info.shape}${extras ? ` (${extras})` : ''}`;
    }

    function resample(vectors) {
        const count = vectors.length;
        const out = new Float32Array(SEQ_LEN * 287);
        for (let step = 0; step < SEQ_LEN; step += 1) {
            const position = count === 1 ? 0 : (step * (count - 1)) / (SEQ_LEN - 1);
            const low = Math.floor(position);
            const high = Math.min(low + 1, count - 1);
            const weight = position - low;
            for (let channel = 0; channel < 285; channel += 1) {
                out[step * 287 + channel] = vectors[low][channel] * (1 - weight) + vectors[high][channel] * weight;
            }
            const nearest = Math.round(position);
            out[step * 287 + 285] = vectors[nearest][285];
            out[step * 287 + 286] = vectors[nearest][286];
        }
        return out;
    }

    function rankCandidates(logits) {
        let max = -Infinity;
        for (const value of logits) {
            if (value > max) {
                max = value;
            }
        }
        let sum = 0;
        const probabilities = Array.from(logits, (value) => Math.exp(value - max));
        for (const value of probabilities) {
            sum += value;
        }

        const ranked = [];
        probabilities.forEach((value, index) => {
            const gloss = glossByIndex[index];
            if (gloss && gloss.active) {
                ranked.push({ index, gloss, probability: value / sum });
            }
        });
        ranked.sort((a, b) => b.probability - a.probability);
        return ranked.slice(0, 5);
    }

    // ---- Rendering ------------------------------------------------------------
    function renderResult() {
        const resultState = document.getElementById('result-state');
        const label = document.getElementById('result-label');
        const confidence = document.getElementById('result-confidence');
        const secondary = document.getElementById('result-secondary');
        const link = document.getElementById('result-link');
        const feedback = document.getElementById('feedback-link');
        const speakButton = document.getElementById('speak');
        const top = lastResult.candidates[0];
        const percent = (top.probability * 100).toFixed(1);
        const lang = window.JariSign.lang === 'en' ? 'en' : 'bm';

        resultRegion.dataset.state = lastResult.accepted ? 'accepted' : 'uncertain';
        resultState.textContent = window.JariSign.t(lastResult.accepted ? 'result.accepted' : 'result.uncertain');
        document.getElementById('result-icon').textContent = lastResult.accepted ? '✓' : '?';
        label.textContent = top.gloss[lang];
        confidence.textContent = `${window.JariSign.t('result.confidence', { pct: percent })} (${window.JariSign.t('result.threshold', { pct: (cfg.threshold * 100).toFixed(1) })})`;

        if (lastResult.accepted) {
            secondary.textContent = '';
            link.href = top.gloss.url;
            link.hidden = false;
            speechText = top.gloss[lang];
        } else {
            const runnerUp = lastResult.candidates[1];
            secondary.textContent = runnerUp
                ? window.JariSign.t('result.did_you_mean', {
                    first: top.gloss[lang],
                    firstPct: percent,
                    second: runnerUp.gloss[lang],
                    secondPct: (runnerUp.probability * 100).toFixed(1),
                })
                : window.JariSign.t('result.below_threshold', { first: top.gloss[lang] });
            link.hidden = true;
        }

        feedback.hidden = !lastRecognitionId;
        if (lastRecognitionId) {
            feedback.href = `/feedback?recognition_id=${lastRecognitionId}`;
        }
        speakButton.hidden = !lastResult.accepted;
        speechText = lastResult.accepted ? top.gloss[lang] : '';
    }

    let speechText = '';

    function renderError(message) {
        resultRegion.dataset.state = 'error';
        document.getElementById('result-icon').textContent = '!';
        document.getElementById('result-state').textContent = window.JariSign.t('result.not_recognised');
        document.getElementById('result-label').textContent = '—';
        document.getElementById('result-confidence').textContent = '';
        document.getElementById('result-secondary').textContent = message;
        document.getElementById('result-link').hidden = true;
        document.getElementById('speak').hidden = true;
        const feedback = document.getElementById('feedback-link');
        feedback.hidden = !lastRecognitionId;
        if (lastRecognitionId) {
            feedback.href = `/feedback?recognition_id=${lastRecognitionId}`;
        }
    }

    // Transcript state: the string is the source of truth, the element only
    // renders it. Keeps user edits, browser-inserted <br>s, and caret loss
    // from corrupting the text between recognitions.
    let transcriptText = '';
    transcript.addEventListener('input', () => {
        transcriptText = transcript.innerText.replace(/\n{2,}/g, '\n');
    });

    function appendTranscript(text) {
        if (!text) {
            return;
        }
        transcriptText = transcriptText.trimEnd();
        transcriptText = transcriptText ? `${transcriptText} ${text}` : text;
        renderTranscript();
    }

    function renderTranscript() {
        transcript.innerText = transcriptText;
    }

    // ---- Logging --------------------------------------------------------------
    async function logAttempt({ glossId, confidence, latency }) {
        try {
            const response = await fetch(cfg.logUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({
                    session_id: recognitionSessionId,
                    gloss_id: glossId,
                    confidence,
                    latency_ms: latency,
                    model_version_id: cfg.modelVersionId,
                }),
            });
            if (!response.ok) {
                return;
            }
            const data = await response.json();
            recognitionSessionId = data.session_id;
            lastRecognitionId = data.recognition_id;
            if (lastResult) {
                renderResult();
            }
        } catch (error) {
            // Logging is best-effort; recognition itself already succeeded.
        }
    }

    // ---- Debug panel ----------------------------------------------------------
    function updateDebug(info = {}) {
        if (!cfg.debug || !debugVisible) {
            return;
        }
        const panel = document.getElementById('debug-body');
        const top = info.candidates || lastResult?.candidates || [];
        const lines = [
            `Model: ${cfg.arch} (version ${cfg.modelVersionId})`,
            `Input shape: [${cfg.inputShape.join(', ')}]`,
            `Threshold: ${(cfg.threshold * 100).toFixed(1)}%`,
            `Detector: ${delegate}${info.detectErrors ? ' — errors ' + info.detectErrors : ''}`,
            `Frame rate: ${info.fps ? info.fps.toFixed(1) : '—'} fps`,
            `Frames captured: ${info.captured ?? '—'} (valid ${info.valid ?? '—'})`,
            `Hand presence: ${info.handRatio != null ? (info.handRatio * 100).toFixed(0) + '%' : '—'}`,
            `Inference: ${info.latency != null ? info.latency.toFixed(1) + ' ms' : '—'}`,
            'Top 3:',
            ...top.slice(0, 3).map((candidate) => `  ${candidate.gloss.bm} — ${(candidate.probability * 100).toFixed(1)}%`),
        ];
        if (info.handPose) {
            for (const side of ['left', 'right']) {
                const pose = info.handPose[side];
                if (pose) {
                    lines.push(`Hand ${side}: ${formatHandDescription(side, pose)}`);
                }
            }
        }
        panel.textContent = lines.join('\n');
    }

    // ---- Controls -------------------------------------------------------------
    startCameraButton.addEventListener('click', startCamera);
    recordButton.addEventListener('click', () => {
        if (autoMode) {
            setAutoMode(false);
            return;
        }
        capture();
    });

    overlayToggle.addEventListener('change', () => {
        if (!overlayToggle.checked) {
            clearOverlay();
        } else if (lastHands) {
            drawLandmarks(lastHands);
        }
    });

    function setAutoMode(on) {
        autoMode = on;
        localStorage.setItem('jarisign-auto', on ? '1' : '0');
        renderCaptureMode();
        resetAutoMotion();
        setStatus(window.JariSign.t(on ? 'status.auto_on' : 'status.auto_off'));
    }

    modeRecordButton.addEventListener('click', () => setAutoMode(false));
    modeAutoButton.addEventListener('click', () => setAutoMode(true));

    ttsToggle.addEventListener('change', () => {
        window.JariSign.setTts(ttsToggle.checked);
    });

    debugToggle.addEventListener('change', () => {
        debugVisible = debugToggle.checked;
        document.getElementById('debug').hidden = !debugVisible;
        updateDebug();
    });

    document.getElementById('speak').addEventListener('click', () => {
        if (speechText) {
            window.JariSign.setTts(true);
            ttsToggle.checked = true;
            window.JariSign.speak(speechText);
        }
    });

    document.getElementById('copy-transcript').addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(transcriptText.trim());
            showToast(window.JariSign.t('toast.copied'));
        } catch (error) {
            showToast(window.JariSign.t('toast.copy_failed'));
        }
    });

    document.getElementById('clear-transcript').addEventListener('click', () => {
        transcriptText = '';
        renderTranscript();
        transcript.focus();
    });

    document.addEventListener('jarisign:lang', () => {
        renderCaptureMode();
        if (lastResult) {
            renderResult();
        }
        updateDebug();
    });

    await loadModels();
}
