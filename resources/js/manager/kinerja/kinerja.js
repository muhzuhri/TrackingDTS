const configEl = document.getElementById('manager-kinerja-config');
const config = configEl ? JSON.parse(configEl.textContent) : {};

const initManagerKinerjaCharts = async function () {
    const Chart = window.Chart || (window.loadChartJs ? await window.loadChartJs() : null);
    if (!Chart) return;
    const modaCtx = document.getElementById('modaPerformanceChart');
    if (modaCtx) {
        const rawRevenue = config.modaRevenue || [];
        // Ubah rupiah ke satuan Juta agar skala grafik seimbang
        const revenueInMillions = rawRevenue.map(v => Math.round(v / 1000000));

        new Chart(modaCtx, {
            type: 'bar',
            data: {
                labels: config.modaLabels || [],
                datasets: [
                    {
                        label: 'Volume Pengiriman (Order)',
                        data: config.modaVolume || [],
                        backgroundColor: '#6366f1', // Indigo 500
                        borderRadius: 6,
                        barPercentage: 0.6,
                        categoryPercentage: 0.7,
                        yAxisID: 'yVolume',
                    },
                    {
                        label: 'Pendapatan (Juta Rp)',
                        data: revenueInMillions,
                        backgroundColor: '#10b981', // Emerald 500
                        borderRadius: 6,
                        barPercentage: 0.6,
                        categoryPercentage: 0.7,
                        yAxisID: 'yRevenue',
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleFont: { family: 'Plus Jakarta Sans', size: 12 },
                        bodyFont: { family: 'Plus Jakarta Sans', size: 11 },
                        padding: 10,
                        cornerRadius: 8,
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { font: { family: 'Plus Jakarta Sans', size: 11 }, color: '#64748b' }
                    },
                    yVolume: {
                        type: 'linear',
                        position: 'left',
                        beginAtZero: true,
                        grid: { color: '#f1f5f9' },
                        ticks: { precision: 0, font: { family: 'Plus Jakarta Sans', size: 10 }, color: '#6366f1' },
                        title: { display: true, text: 'Volume (Unit)', font: { size: 10 }, color: '#6366f1' }
                    },
                    yRevenue: {
                        type: 'linear',
                        position: 'right',
                        beginAtZero: true,
                        grid: { display: false },
                        ticks: { font: { family: 'Plus Jakarta Sans', size: 10 }, color: '#10b981' },
                        title: { display: true, text: 'Omzet (Juta Rp)', font: { size: 10 }, color: '#10b981' }
                    }
                }
            }
        });
    }
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initManagerKinerjaCharts);
} else {
    initManagerKinerjaCharts();
}
