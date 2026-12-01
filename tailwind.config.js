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
            fontFamily: {
                sans: ['Poppins', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                bps: {
                    blue: '#0284C7',
                    'blue-dark': '#0369A1',
                    'blue-soft': '#F0F9FF',
                    emerald: '#059669',
                    'emerald-soft': '#ECFDF5',
                },
            },
        },
    },

    plugins: [forms],
};
