import Alpine from 'alpinejs';

window.Alpine = Alpine;
Alpine.start();

const root = document.documentElement;

window.JariSign = window.JariSign || {};
window.JariSign.lang = localStorage.getItem('jarisign-lang') === 'en' ? 'en' : 'bm';
window.JariSign.tts = localStorage.getItem('jarisign-tts') === 'on';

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
window.JariSign.setLanguage = (lang) => {
    window.JariSign.lang = lang === 'en' ? 'en' : 'bm';
    localStorage.setItem('jarisign-lang', window.JariSign.lang);
    applyLanguage();
};

document.addEventListener('click', (event) => {
    if (event.target.closest('[data-theme-toggle]')) {
        const light = root.classList.toggle('dark') === false;
        localStorage.setItem('jarisign-theme', light ? 'light' : 'dark');
    }

    if (event.target.closest('[data-lang-toggle]')) {
        window.JariSign.setLanguage(window.JariSign.lang === 'en' ? 'bm' : 'en');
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
