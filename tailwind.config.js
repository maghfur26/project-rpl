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
                // Hijau rumput lapangan — warna merek utama (tombol, tautan, status aktif).
                brand: {
                    50: '#ECFDF3',
                    100: '#D1FAE0',
                    200: '#A6F2C4',
                    300: '#6EE3A0',
                    400: '#34CB78',
                    500: '#16A85A',
                    600: '#0E8A4A',
                    700: '#0C6E3E',
                    800: '#0D5734',
                    900: '#0B472C',
                    950: '#04271A',
                },
                // Permukaan gelap "lapangan malam" untuk hero, header, dan panel.
                pitch: {
                    700: '#0F4A31',
                    800: '#0A3523',
                    900: '#062619',
                    950: '#03140D',
                },
                // Aksen neon untuk ajakan utama di atas permukaan gelap.
                accent: '#A3E635',
            },
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
                display: ['"Barlow Condensed"', ...defaultTheme.fontFamily.sans],
            },
            boxShadow: {
                glow: '0 10px 40px -10px rgba(163, 230, 53, 0.55)',
            },
        },
    },

    plugins: [forms],
};
