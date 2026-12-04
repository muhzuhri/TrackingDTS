import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/cs/lacak-resi/lacak-resi.css',
                'resources/js/cs/input-booking/input-booking.js',
                'resources/js/cs/lacak-resi/lacak-resi.js',
                'resources/js/cs/pengiriman/pengiriman.js',
                'resources/js/cs/pengajuan-perubahan/pengajuan-perubahan.js',
                'resources/js/cs/ubah-booking/ubah-booking.js',
                'resources/js/manager/dashboard/dashboard.js',
                'resources/js/manager/kinerja/kinerja.js',
                'resources/js/partials/modal-pengiriman.js',
                'resources/js/print/print.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
