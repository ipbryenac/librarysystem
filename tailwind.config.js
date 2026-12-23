import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    darkMode: 'class',

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Instrument Sans"', 'Figtree', ...defaultTheme.fontFamily.sans],
                serif: ['"Playfair Display"', 'Georgia', ...defaultTheme.fontFamily.serif],
                // Handwritten script: full voice on the parchment auth forms
                // (login/register), used sparingly elsewhere site-wide
                // (brand signatures and quotes only — never body text).
                script: ['"Dancing Script"', 'cursive'],
            },
            colors: {
                // Calm & Scholarly (Option 1):
                // Background #F8F6F0 (warm alabaster), Primary #1E3A5F (deep navy),
                // Accent #C67D20 (muted amber), cards crisp white.
                // Warm sepia ink — reads as old letterpress on parchment,
                // where a blue-grey slate ink read as "modern web app".
                ink: {
                    DEFAULT: '#332A1F',
                    soft: '#4E3D2A',
                    muted: '#6B5741',
                },
                paper: {
                    // Warm parchment cream used for cards/sheets site-wide
                    // (very light, so ink contrast stays high); page ground
                    // itself stays neutral alabaster via .bg-scholarly.
                    DEFAULT: '#FAF3E2',
                    rose: '#F6ECD2',
                },
                parchment: {
                    // Warm cream → tan paper family. The old 200–400 shades
                    // were cool slate blues, which cooled every border and
                    // label on the dashboards.
                    50: '#FAF4E8',
                    100: '#F6EDDA',
                    200: '#E7D9BD',
                    300: '#D6C3A1',
                    400: '#B09A79',
                    500: '#8C7457',
                },
                walnut: {
                    // Binding leather: light sepia → deep espresso. The deep
                    // end doubles as the dark-mode ground (night reading room).
                    50: '#F7F0E1',
                    100: '#EFE3CC',
                    200: '#DFCDAE',
                    300: '#BFA984',
                    400: '#937B5E',
                    500: '#6E5B44',
                    600: '#54452F',
                    700: '#3D3122',
                    800: '#2F2619',
                    900: '#241D14',
                    950: '#19130D',
                },
                brass: {
                    50: '#FDF6E9',
                    100: '#FAEED3',
                    200: '#F3DDB4',
                    300: '#E9C47C',
                    400: '#DCA94E',
                    500: '#C67D20',
                    600: '#B06F1C',
                    700: '#8F5A18',
                    800: '#6B4413',
                    900: '#4E3410',
                },
                // Terracotta/clay — a warmer mid-tone for stat chips and chart
                // legends where sky blue used to sit.
                clay: {
                    300: '#D6A179',
                    400: '#C08552',
                    500: '#A86A3C',
                    600: '#8A5530',
                    700: '#6F4426',
                },
                moss: {
                    300: '#9cb68f',
                    400: '#6d8a61',
                    500: '#5d7a52',
                    600: '#4b6642',
                    700: '#3d5437',
                },
                burgundy: {
                    300: '#e0a29b',
                    400: '#b3534a',
                    500: '#9a4038',
                    600: '#7f2f29',
                    700: '#6a2621',
                },
            },
            boxShadow: {
                warm: '0 1px 2px rgba(74, 51, 36, 0.06), 0 10px 30px -18px rgba(74, 51, 36, 0.35)',
                'warm-lg': '0 1px 2px rgba(74, 51, 36, 0.08), 0 24px 48px -24px rgba(74, 51, 36, 0.45)',
            },
            backgroundImage: {
                'paper-grain':
                    'radial-gradient(circle at 18% 8%, rgba(190, 152, 96, 0.20), transparent 42%), radial-gradient(circle at 82% 0%, rgba(168, 132, 79, 0.16), transparent 38%), radial-gradient(circle at 50% 100%, rgba(120, 90, 50, 0.10), transparent 55%)',
            },
        },
    },

    plugins: [forms],
};
