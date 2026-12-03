import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * Identité ImmoGestion
 * - brand : vert profond (patrimoine, confiance). Remplace l'ancien « indigo » : les vues
 *   existantes héritent ainsi automatiquement de la nouvelle charte.
 * - gray / slate : neutres chauds, papier plutôt que gris bleuté.
 * - ochre : accent ponctuel (terre de latérite), utilisé avec parcimonie.
 */
const brand = {
    50: '#f2f7f4',
    100: '#e0ede5',
    200: '#c2dbcc',
    300: '#97c1a8',
    400: '#66a07f',
    500: '#438462',
    600: '#30694d',
    700: '#27543f',
    800: '#214434',
    900: '#1c382c',
    950: '#0e1f18',
};

// Accent latérite, utilisé aussi pour les états « attention » (orange / ambre / jaune).
const ochre = {
    50: '#fbf6ec',
    100: '#f6e8cc',
    200: '#edd09a',
    300: '#e2b264',
    400: '#d69a3c',
    500: '#bf7f24',
    600: '#9c641d',
    700: '#7a4d1b',
    800: '#5f3c19',
    900: '#4a3016',
    950: '#2a190a',
};

const neutral = {
    50: '#faf9f6',
    100: '#f4f2ed',
    200: '#e8e4dc',
    300: '#d6d0c5',
    400: '#a8a194',
    500: '#7d766a',
    600: '#615b51',
    700: '#4a453e',
    800: '#2f2c28',
    900: '#1d1b18',
    950: '#11100e',
};

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './app/**/*.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Instrument Sans"', ...defaultTheme.fontFamily.sans],
                display: ['Fraunces', ...defaultTheme.fontFamily.serif],
                mono: ['"JetBrains Mono"', ...defaultTheme.fontFamily.mono],
            },
            colors: {
                brand,
                indigo: brand,
                violet: brand,
                purple: brand,
                blue: brand,
                sky: brand,
                emerald: brand,
                green: brand,
                orange: ochre,
                amber: ochre,
                yellow: ochre,
                gray: neutral,
                slate: neutral,
                ink: neutral[900],
                paper: '#f7f5f0',
                ochre,
            },
            boxShadow: {
                card: '0 1px 2px rgba(29, 27, 24, 0.04), 0 1px 1px rgba(29, 27, 24, 0.03)',
                lift: '0 12px 32px -12px rgba(29, 27, 24, 0.18)',
                ring: '0 0 0 4px rgba(48, 105, 77, 0.12)',
            },
            transitionTimingFunction: {
                out: 'cubic-bezier(0.22, 1, 0.36, 1)',
            },
            keyframes: {
                'fade-up': {
                    from: { opacity: '0', transform: 'translateY(10px)' },
                    to: { opacity: '1', transform: 'translateY(0)' },
                },
                'fade-in': {
                    from: { opacity: '0' },
                    to: { opacity: '1' },
                },
                'slide-in-right': {
                    from: { opacity: '0', transform: 'translateX(16px)' },
                    to: { opacity: '1', transform: 'translateX(0)' },
                },
                draw: {
                    from: { strokeDashoffset: 'var(--len, 400)' },
                    to: { strokeDashoffset: '0' },
                },
            },
            animation: {
                'fade-up': 'fade-up 0.6s cubic-bezier(0.22, 1, 0.36, 1) both',
                'fade-in': 'fade-in 0.5s ease-out both',
                'slide-in-right': 'slide-in-right 0.45s cubic-bezier(0.22, 1, 0.36, 1) both',
            },
        },
    },

    plugins: [forms],
};
