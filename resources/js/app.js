import Alpine from 'alpinejs';

window.Alpine = Alpine;
Alpine.start();

const root = document.documentElement;

window.JariSign = window.JariSign || {};
window.JariSign.lang = (document.documentElement.lang || '').toLowerCase().startsWith('en') ? 'en' : 'bm';
window.JariSign.tts = localStorage.getItem('jarisign-tts') === 'on';

// Client-side UI strings. Laravel Blade still handles server-rendered copy;
// this dictionary covers dynamic text and JS-generated messages.
const I18N = {
    en: {
        'status.ready': 'Ready. Start the camera, then sign.',
        'status.camera_ready': 'Camera ready. Sign when ready — capture is automatic.',
        'status.sign_detected': 'Sign detected — capturing…',
        'status.recognised': 'Sign recognised.',
        'status.uncertain': 'Uncertain result. Try the sign again or adjust the lighting.',
        'status.loading_landmarks': 'Loading landmark model…',
        'status.loading_model': 'Loading recognition model…',
        'status.starting_ort': 'Starting ONNX Runtime…',
        'status.starting_landmarker': 'Starting landmark extractor…',
        'status.cpu_fallback': 'Landmark detector switched to CPU mode.',
        'status.no_body': 'No body detected — step back so your head, shoulders and hands are in view.',
        'status.no_usable_pose': 'No usable pose detected. Every attempt is logged.',
        'status.detection_failed': 'Landmark detection failed. Every attempt is logged.',
        'error.no_usable_pose': 'No usable pose was detected. Face the camera with your shoulders visible, then try again.',
        'error.detection': 'Landmark detection is not working in this browser. Try the latest Chrome or Edge.',
        'error.inference': 'The recognition model could not run this clip.',
        'error.no_gloss': 'No active gloss matches the model output.',
        'error.camera': 'Camera unavailable: ',
        'error.start': 'Could not start the recognition page: ',
        'error.inference_status': 'Inference error: ',
        'error.auto_capture': 'Auto-capture failed: ',
        'error.detection_status': 'Landmark detection error: ',
        'result.accepted': 'Accepted',
        'result.uncertain': 'Uncertain',
        'result.not_recognised': 'Not recognised',
        'result.did_you_mean': 'Did you mean :first (:firstPct) or :second (:secondPct)?',
        'result.below_threshold': 'Best match :first is below the confidence threshold.',
        'result.confidence': ':pct% confidence',
        'result.threshold': 'threshold :pct%',
        'toast.copied': 'Transcript copied.',
        'toast.copy_failed': 'Copy failed — select the text and copy manually.',
    },
    bm: {
        'status.ready': 'Sedia. Mulakan kamera, kemudian buat isyarat.',
        'status.camera_ready': 'Kamera sedia. Buat isyarat apabila bersedia — rakaman adalah automatik.',
        'status.sign_detected': 'Isyarat dikesan — merakam…',
        'status.recognised': 'Isyarat dikenali.',
        'status.uncertain': 'Keputusan tidak pasti. Cuba isyarat itu lagi atau laraskan pencahayaan.',
        'status.loading_landmarks': 'Memuatkan model mercu tanda…',
        'status.loading_model': 'Memuatkan model pengecaman…',
        'status.starting_ort': 'Memulakan ONNX Runtime…',
        'status.starting_landmarker': 'Memulakan pengekstrak mercu tanda…',
        'status.cpu_fallback': 'Pengesan mercu tanda bertukar ke mod CPU.',
        'status.no_body': 'Tiada badan dikesan — kebelakang supaya kepala, bahu dan tangan kelihatan.',
        'status.no_usable_pose': 'Tiada poses boleh digunakan. Setiap percubaan direkodkan.',
        'status.detection_failed': 'Pengesanan mercu tanda gagal. Setiap percubaan direkodkan.',
        'error.no_usable_pose': 'Tiada poses boleh digunakan. Hadapkan kamera dengan bahu kelihatan, kemudian cuba lagi.',
        'error.detection': 'Pengesanan mercu tanda tidak berfungsi dalam pelayar ini. Cuba Chrome atau Edge terkini.',
        'error.inference': 'Model pengecaman tidak dapat memproses klip ini.',
        'error.no_gloss': 'Tiada glos aktif sepadan dengan output model.',
        'error.camera': 'Kamera tidak tersedia: ',
        'error.start': 'Tidak dapat memulakan halaman pengecaman: ',
        'error.inference_status': 'Ralat inferens: ',
        'error.auto_capture': 'Auto-rakam gagal: ',
        'error.detection_status': 'Ralat pengesanan mercu tanda: ',
        'result.accepted': 'Diterima',
        'result.uncertain': 'Tidak pasti',
        'result.not_recognised': 'Tidak dikenali',
        'result.did_you_mean': 'Adakah anda maksudkan :first (:firstPct) atau :second (:secondPct)?',
        'result.below_threshold': 'Padanan terbaik :first di bawah ambang keyakinan.',
        'result.confidence': ':pct% keyakinan',
        'result.threshold': 'ambang :pct%',
        'toast.copied': 'Transkrip disalin.',
        'toast.copy_failed': 'Salin gagal — pilih teks dan salin secara manual.',
    },
};

window.JariSign.t = (key, replacements = {}) => {
    const dict = I18N[window.JariSign.lang] || I18N.bm;
    let text = dict[key] ?? I18N.en[key] ?? key;
    for (const [name, value] of Object.entries(replacements)) {
        text = text.replace(`:${name}`, value);
    }
    return text;
};

function applyLanguage() {
    const lang = window.JariSign.lang;
    document.querySelectorAll('[data-bm]').forEach((el) => {
        const text = el.dataset[lang];
        if (typeof text === 'string') {
            el.textContent = text;
        }
    });
    document.querySelectorAll('[data-lang-label]').forEach((el) => {
        el.textContent = lang === 'en' ? 'EN' : 'BM';
    });
    document.querySelectorAll('[data-label-bm]').forEach((el) => {
        el.textContent = el.dataset[`label${lang === 'en' ? 'En' : 'Bm'}`] || el.textContent;
    });
    document.dispatchEvent(new CustomEvent('jarisign:lang', { detail: { lang } }));
}

function applyTheme() {
    const saved = localStorage.getItem('jarisign-theme');
    const dark = saved
        ? saved === 'dark'
        : window.matchMedia('(prefers-color-scheme: dark)').matches;
    root.classList.toggle('dark', dark);
}

window.JariSign.applyLanguage = applyLanguage;

document.addEventListener('click', (event) => {
    if (event.target.closest('[data-theme-toggle]')) {
        const light = root.classList.toggle('dark') === false;
        localStorage.setItem('jarisign-theme', light ? 'light' : 'dark');
    }
});

window.JariSign.setTts = (on) => {
    window.JariSign.tts = on;
    localStorage.setItem('jarisign-tts', on ? 'on' : 'off');
};

window.JariSign.speak = (text) => {
    if (!window.JariSign.tts || !text || !('speechSynthesis' in window)) {
        return false;
    }
    const synth = window.speechSynthesis;
    const lang = window.JariSign.lang === 'en' ? 'en-MY' : 'ms-MY';

    const pickVoice = () => {
        const voices = synth.getVoices();
        for (const code of [lang, lang.slice(0, 2), 'id', 'en']) {
            const match = voices.find((v) => v.lang && v.lang.toLowerCase().startsWith(code.toLowerCase()));
            if (match) {
                return match;
            }
        }
        return voices[0] || null;
    };

    // Chrome loads voices asynchronously; speaking before they arrive can be silent.
    const deliver = (attempt) => {
        const voices = synth.getVoices();
        if (voices.length === 0 && attempt < 6) {
            window.setTimeout(() => deliver(attempt + 1), 100);
            return;
        }
        const voice = pickVoice();
        const utterance = new SpeechSynthesisUtterance(text);
        utterance.lang = voice ? voice.lang : lang;
        if (voice) {
            utterance.voice = voice;
        }
        utterance.onerror = (event) => console.warn('[JariSign] speech error', event.error);
        console.info('[JariSign] speak', {
            text,
            lang: utterance.lang,
            voice: voice ? voice.name : null,
            voices: voices.length,
        });
        if (synth.speaking || synth.pending) {
            synth.cancel();
        }
        // Some engines drop an utterance queued in the same task as cancel().
        window.setTimeout(() => synth.speak(utterance), 0);
    };

    deliver(0);
    return true;
};

applyLanguage();
applyTheme();
window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (event) => {
    if (!localStorage.getItem('jarisign-theme')) {
        root.classList.toggle('dark', event.matches);
    }
});
