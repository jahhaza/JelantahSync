import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './app/**/*.php',
        './lang/**/*.php',
    ],

    // Nama kelasnya disusun di <x-button>, jadi tidak ditemukan pemindai.
    safelist: ['btn-primary', 'btn-secondary', 'btn-danger'],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Barlow', ...defaultTheme.fontFamily.sans],
                display: ['"Barlow Semi Condensed"', 'Barlow', ...defaultTheme.fontFamily.sans],
            },
            // label, isi dan tombol, isi besar, judul panel, judul halaman, angka utama
            fontSize: {
                xs: ['14px', { lineHeight: '18px', fontWeight: '500' }],
                sm: ['15px', '22px'],
                // Tombol, tab, dan nama. Barlow 600 di bawah 16 px: titik huruf i menyatu dengan batangnya di layar skala 125%
                kuat: ['16px', { lineHeight: '22px', fontWeight: '600' }],
                base: ['16px', '24px'],
                lg: ['20px', '26px'],
                xl: ['28px', '32px'],
                '2xl': ['32px', '32px'],
            },
            // Satu durasi untuk semua gerak, sama dengan --gerak di app.css.
            transitionDuration: { DEFAULT: '250ms' },
            transitionTimingFunction: { DEFAULT: 'cubic-bezier(0, 0, 0.2, 1)' },
            boxShadow: { kartu: '0 1px 2px rgb(11 25 53 / 0.08), 0 2px 6px rgb(11 25 53 / 0.06)', panel: '0 1px 2px rgb(11 25 53 / 0.06), 0 6px 20px rgb(11 25 53 / 0.10)' },
            colors: {
                navy: {
                    50: '#EFF4FB', 100: '#DCE6F5', 200: '#B9CDEA', 300: '#8BABD9', 400: '#5B84C4', 500: '#3863AB',
                    600: '#274E93', 700: '#1E3F7A', 800: '#183262', 900: '#12264B', 950: '#0B1935',
                },
                // Kuning logo, hanya untuk aksen kecil: garis menu aktif, garis judul, garis tab aktif, ikon tambah. Bukan untuk teks, latar, atau status.
                aksen: '#E9B44C',
                // Hanya untuk status mesin/anomali, jangan dipakai sebagai warna hiasan.
                status: { green: '#15803D', yellow: '#B45309', red: '#B91C1C', offline: '#475569' },
            },
        },
    },

    plugins: [forms],
};
