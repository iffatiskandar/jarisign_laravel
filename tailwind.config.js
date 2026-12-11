import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Epilogue', ...defaultTheme.fontFamily.sans],
                mono: ['IBM Plex Mono', ...defaultTheme.fontFamily.mono],
            },
            colors: {
                paper: 'var(--color-paper)',
                'paper-2': 'var(--color-paper-2)',
                'paper-3': 'var(--color-paper-3)',
                ink: 'var(--color-ink)',
                'ink-2': 'var(--color-ink-2)',
                muted: 'var(--color-muted)',
                rule: 'var(--color-rule)',
                'rule-2': 'var(--color-rule-2)',
                accent: 'var(--color-accent)',
                'accent-ink': 'var(--color-accent-ink)',
                'accent-soft': 'var(--color-accent-soft)',
                'accent-soft-ink': 'var(--color-accent-soft-ink)',
                focus: 'var(--color-focus)',
                error: 'var(--color-error)',
                success: 'var(--color-success)',
            },
            borderRadius: {
                card: 'var(--radius-card)',
            },
            minHeight: {
                touch: '44px',
            },
        },
    },

    plugins: [forms],
};
