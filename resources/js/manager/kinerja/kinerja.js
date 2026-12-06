const configEl = document.getElementById('manager-kinerja-config');
const config = configEl ? JSON.parse(configEl.textContent) : {};

const initManagerKinerjaCharts = async function () {
    const Chart = window.Chart || (window.loadChartJs ? await window.loadChartJs() : null);
    if (!Chart) return;
    const modaCtx = document.getElementById('modaPerformanceChart');
    if (modaCtx && config.modaMonthlySeries) {
        const palette = {
            'Laut FCL': '#4f46e5',
            'Laut LCL': '#0ea5e9',
            'Darat': '#f59e0b',
            'Udara': '#8b5cf6',
            'Kombinasi': '#10b981',
        };
        const datasets = Object.entries(config.modaMonthlySeries).map(([name, data]) => ({
            label: name,
            data,
            borderColor: palette[name] || '#64748b',
            backgroundColor: palette[name] || '#64748b',
            borderWidth: 2.5,
            tension: 0.35,
            pointRadius: 4,
            pointHoverRadius: 6,
            fill: false,
        }));

        new Chart(modaCtx, {
            type: 'line',
            data: {
                labels: config.modaMonthlyLabels || [],
                datasets,
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            font: { family: 'Plus Jakarta Sans', size: 11, weight: '600' },
                            color: '#334155',
                        }
                    },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        padding: 10,
                        cornerRadius: 8,
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { font: { family: 'Plus Jakarta Sans', size: 11 }, color: '#64748b' }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: '#f1f5f9' },
                        ticks: { precision: 0, font: { family: 'Plus Jakarta Sans', size: 11 }, color: '#64748b' }
                    }
                }
            }
        });
    }
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        initManagerKinerjaCharts();
    });
} else {
    initManagerKinerjaCharts();
}
