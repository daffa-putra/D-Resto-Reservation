import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            colors: {
                ink: '#0B0B0B',
                coal: '#171717',
                card: '#1F1F1F',
                gold: {
                    DEFAULT: '#D4AF37',
                    deep: '#C9A45B',
                    light: '#F0D78C',
                },
                cream: '#F5F5F5',
                muted: '#B8B8B8',
            },
            fontFamily: {
                display: ['"Playfair Display"', 'Cormorant Garamond', 'serif'],
                sans: ['Inter', 'Figtree', ...defaultTheme.fontFamily.sans],
            },
            boxShadow: {
                subtle: '0 8px 24px -12px rgba(0, 0, 0, 0.6)',
                pop: '0 16px 48px -12px rgba(0, 0, 0, 0.65)',
            },
        },
    },

    plugins: [forms],
};
