# JariSign — Laravel app (Phase 2)

Browser-based recognition of isolated Bahasa Isyarat Malaysia (BIM) signs.
MediaPipe Holistic extracts landmarks in the browser, a 60 × 167 sequence is
classified with the Phase 1 ONNX model through ONNX Runtime Web, and Laravel
stores only the resulting gloss, confidence, latency, and session — never video
or landmarks.

## Stack

- Laravel 13, Blade, Breeze session auth, Pest
- Supabase PostgreSQL (session pooler, port 5432)
- MediaPipe Tasks Vision 1.3.0 (`HolisticLandmarker`)
- ONNX Runtime Web 1.31.1 (WASM, single thread)

## Local setup

```powershell
composer install
npm install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

Open <http://127.0.0.1:8000>. Camera access requires `localhost`/`127.0.0.1` or HTTPS.

Seeded admin account: `admin@jarisign.test` / `password` — change it before any
shared deployment. Public registration is disabled; admins create accounts under
**Admin → Users**.

The seeders copy the canonical class order from Phase 1
(`database/data/label_order.json`), create all 117 glosses with placeholder
diagrams, and register both int8 models. LSTM int8 is the production row.

## Browser pipeline

`resources/js/recognition-page.js` mirrors `training/01_prep.py`:

- 13 pose points `[0,7,8,9,10,11,12,13,14,15,16,23,24]`, then left hand, then right hand
- normalise x/y/z by the shoulder midpoint and Euclidean shoulder width (image x/y)
- drop frames with non-finite values or shoulder width `< 1e-3`
- reject a clip with fewer than 5 valid frames
- zero-fill an absent hand, then append the two presence flags
- uniform-resample to 60 frames; flags use nearest-neighbour
- one inference per **Record** press on the full 1 s clip

`@mediapipe/tasks-vision` returns every landmark group as `NormalizedLandmark[][]`
(one array per face/pose/hand). The page unwraps the first set before drawing or
building the 167-vector; reading it as a flat array silently disables both.

### Auto-capture (opt-in)

Record stays the default. An **Auto-capture** checkbox (remembered in
`localStorage`) watches hand and wrist travel and runs **one** inference when a
sign ends. It is still isolated-sign recognition, not continuous inference: the
model receives one 60-frame clip per segment. Motion thresholds are in
`resources/js/recognition-page.js` (`MOTION_START`, `MOTION_STOP`,
`MOTION_STOP_FRAMES`). It can miss subtle or held signs and split signs that
pause, so Record remains available. `implementation.md` specifies explicit
capture, so auto-capture is an addition, not a replacement.

### Speech

"Speak result" uses the Web Speech API. Voices load asynchronously, so the page
waits for them, then tries `ms-MY → ms → id → en → first available`. Windows
ships no Malay voice by default, so BM text is read by an installed English voice
until one is added in *Settings → Time & Language → Speech*. Only accepted
results and the **Speak** button trigger speech.

Confidence is the softmax probability of the top active gloss. It is accepted at
or above the calibrated threshold stored in `model_versions.metrics_json`
(LSTM int8: 0.3591, the validation precision-0.90 operating point).

## Tests

```powershell
php artisan test                          # 50 feature tests (SQLite in-memory)
```

Browser smoke (server must be running on port 8001 with seeded data):

```powershell
php artisan serve --host=127.0.0.1 --port=8001
python tests/browser/smoke.py             # Playwright + Edge; axe WCAG A/AA
python tests/browser/detect_check.py      # real-person clip: skeleton + inference
python tests/browser/auto_check.py        # moving clip: motion-triggered capture
python tests/browser/tts_check.py         # speech wiring + voice selection log
```

`detect_check.py` turns `tests/browser/fixtures/person.jpg` into a Y4M clip and
feeds it to Edge's fake camera, then asserts the overlay is drawn and a record
attempt reaches the model. It exists because the landmark result shape
(`NormalizedLandmark[][]`) is easy to read wrongly, which disabled both the
skeleton and recognition while every error-path test still passed.

The smoke test uses Edge's fake camera because the dataset has no raw video. It
proves loading, camera lifecycle, error-path logging, transcript copy/clear,
library, login, admin pages, language toggle, dark theme, and zero serious axe
violations. A real human signing check is still manual.

## Database notes

The Supabase **direct** host resolved poorly from this machine; the **session
pooler on 5432** was verified for both DDL and queries, so it is used for the app
and migrations. The transaction pooler on 6543 also connects, but session mode
avoids prepared-statement surprises.

`jarisign_test` exists on Supabase for manual testing, but PHPUnit runs against
SQLite in-memory via `phpunit.xml`, so the test suite never touches remote data.

## Privacy

`POST /recognitions` accepts only `{session_id?, gloss_id?, confidence, latency_ms,
model_version_id}`. There is no image, video, or landmark upload path. Recognition
and feedback logs contain scores only.

## Known limits

- Recognition accuracy figures from Phase 1 use a clip-level random split with no
  signer IDs; treat them as an upper bound.
- The browser extractor has not been parity-checked against the dataset's original
  MediaPipe build on a real clip, because the dataset ships keypoints only.
- Logging is a network round-trip to Supabase (~5 s from this location on first
  insert). The result is shown before the log completes.
- Model files and diagrams are served from `public/`; production should move them
  to object storage with immutable, hashed URLs (Phase 3).
