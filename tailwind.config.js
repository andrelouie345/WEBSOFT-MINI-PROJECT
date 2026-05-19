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
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                indigo: {
                    50: '#F0E3D7',   /* Tranquil Cream */
                    100: '#D1E8D2',  /* Vibrant Pale Green */
                    200: '#A8D8B9',  /* Tranquil Sage Green */
                    300: '#8cc7a0',
                    400: '#64af7e',
                    500: '#4A7C2A',  /* Vibrant Rich Green */
                    600: '#3A6221',  /* Deep Forest Green */
                    700: '#2A4718',
                    800: '#1B2C0F',
                    900: '#0E1708',
                    950: '#070C04',
                },
                violet: {
                    50: '#F0E3D7',
                    100: '#D1E8D2',
                    200: '#A8D8B9',
                    300: '#8cc7a0',
                    400: '#64af7e',
                    500: '#4A7C2A',
                    600: '#3A6221',
                    700: '#2A4718',
                    800: '#1B2C0F',
                    900: '#0E1708',
                    950: '#070C04',
                }
            }
        },
    },

    plugins: [forms],
};
