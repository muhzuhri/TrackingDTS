import Alpine from 'alpinejs';
import { createIcons, icons } from 'lucide';

window.Alpine = Alpine;

// Bungkus createIcons agar pemanggilan lucide.createIcons() tanpa argumen tetap membawa seluruh icons
window.lucide = {
    createIcons: (options = {}) => createIcons({ icons, ...options }),
    icons,
};

// Helper lazy-load Leaflet & Chart.js hanya di halaman yang membutuhkan
window.loadLeaflet = async () => {
    if (!window.L) {
        const mod = await import('leaflet');
        window.L = mod.default || mod;
    }
    return window.L;
};

window.loadChartJs = async () => {
    if (!window.Chart) {
        const mod = await import('chart.js/auto');
        window.Chart = mod.default || mod;
    }
    return window.Chart;
};

// Jalankan Alpine setelah semua module JS halaman selesai teregistrasi sebelum DOMContentLoaded
window.addEventListener('DOMContentLoaded', async () => {
    const needsLeaflet = Boolean(document.querySelector('#tracking-map, #cs-route-map, #public-tracking-map, #input-booking-map, [id*="map"]'));
    const needsChart = Boolean(document.querySelector('canvas'));

    if (needsLeaflet) {
        await window.loadLeaflet();
    }
    if (needsChart) {
        await window.loadChartJs();
    }

    if (!window.__dtsAlpineStarted) {
        window.__dtsAlpineStarted = true;
        Alpine.start();
    }
    window.lucide.createIcons();
});
