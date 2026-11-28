/**
 * Baca data JSON konfigurasi atau registry yang disematkan pada elemen <script type="application/json">.
 */
export function readJsonScript(elementId, fallback = {}) {
    const el = document.getElementById(elementId);
    if (!el || !el.textContent) return fallback;
    try {
        return JSON.parse(el.textContent);
    } catch {
        return fallback;
    }
}

/**
 * Render ulang ikon Lucide setelah perubahan DOM reaktif Alpine.js.
 */
export function refreshIcons(context) {
    if (context && typeof context.$nextTick === 'function') {
        context.$nextTick(() => {
            if (window.lucide) window.lucide.createIcons();
        });
        return;
    }
    if (window.lucide) window.lucide.createIcons();
}
