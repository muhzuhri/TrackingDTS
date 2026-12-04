window.addEventListener('beforeprint', () => {
    const timeEl = document.getElementById('currentPrintTime');
    if (timeEl) {
        const now = new Date();
        const pad = (n) => String(n).padStart(2, '0');
        timeEl.textContent = `${pad(now.getDate())}/${pad(now.getMonth() + 1)}/${now.getFullYear()}, ${pad(now.getHours())}:${pad(now.getMinutes())} WIB`;
    }
});
