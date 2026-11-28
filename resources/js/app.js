import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import L from 'leaflet';
import { createIcons, icons } from 'lucide';

window.Alpine = Alpine;
window.Chart = Chart;
window.L = L;

// Bungkus createIcons agar pemanggilan lucide.createIcons() tanpa argumen tetap membawa seluruh icons
window.lucide = {
    createIcons: (options = {}) => createIcons({ icons, ...options }),
    icons,
};

// Jalankan Alpine setelah semua module JS halaman selesai teregistrasi sebelum DOMContentLoaded
window.addEventListener('DOMContentLoaded', () => {
    if (!window.__dtsAlpineStarted) {
        window.__dtsAlpineStarted = true;
        Alpine.start();
    }
    window.lucide.createIcons();
});
