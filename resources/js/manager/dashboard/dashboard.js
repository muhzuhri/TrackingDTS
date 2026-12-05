const configEl = document.getElementById('manager-dashboard-config');
const config = configEl ? JSON.parse(configEl.textContent) : {};
    const initManagerDashboardCharts = async function () {
        const Chart = window.Chart || (window.loadChartJs ? await window.loadChartJs() : null);
        if (!Chart) return;
        // 1. Line Chart: Tren Bulanan
        const trendCtx = document.getElementById('trendChart');
        if (trendCtx) {
            new Chart(trendCtx, {
                type: 'line',
                data: {
                    labels: config.monthlyLabels,
                    datasets: [{
                        label: 'Total Pengiriman',
                        data: config.monthlyCounts,
                        borderColor: '#059669', // Emerald 600
                        backgroundColor: 'rgba(5, 150, 105, 0.08)',
                        borderWidth: 2,
                        tension: 0.35,
                        fill: true,
                        pointBackgroundColor: '#059669',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            titleFont: { family: 'Plus Jakarta Sans', size: 11 },
                            bodyFont: { family: 'Plus Jakarta Sans', size: 12, weight: 'bold' },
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

        // 2. Doughnut Chart: Distribusi Status
        const statusCtx = document.getElementById('statusChart');
        if (statusCtx) {
            new Chart(statusCtx, {
                type: 'doughnut',
                data: {
                    labels: config.statusLabels,
                    datasets: [{
                        data: config.statusData,
                        backgroundColor: [
                            '#38bdf8', // Sky 400
                            '#f59e0b', // Amber 500
                            '#6366f1', // Indigo 500
                            '#8b5cf6', // Violet 500
                            '#10b981', // Emerald 500
                        ],
                        borderWidth: 2,
                        borderColor: '#ffffff',
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                boxWidth: 10,
                                font: { family: 'Plus Jakarta Sans', size: 10 },
                                color: '#475569',
                                padding: 8
                            }
                        }
                    },
                    cutout: '68%'
                }
            });
        }

        // 3. Bar Chart: Pendapatan Bulanan (Juta Rp)
        const monthlyRevCtx = document.getElementById('monthlyRevenueChart');
        if (monthlyRevCtx) {
            const rawMonthlyRev = config.monthlyRevenue;
            const monthlyRevMillions = rawMonthlyRev.map(v => Math.round(v / 1000000));

            new Chart(monthlyRevCtx, {
                type: 'bar',
                data: {
                    labels: config.monthlyLabels,
                    datasets: [{
                        label: 'Pendapatan Lunas (Juta Rp)',
                        data: monthlyRevMillions,
                        backgroundColor: '#0ea5e9',
                        borderRadius: 6,
                        barPercentage: 0.55,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            padding: 10,
                            cornerRadius: 8,
                            callbacks: {
                                label: function (ctx) {
                                    return 'Rp ' + ctx.parsed.y.toLocaleString('id-ID') + ' Juta';
                                }
                            }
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
                            ticks: { font: { family: 'Plus Jakarta Sans', size: 11 }, color: '#64748b' }
                        }
                    }
                }
            });
        }

        // 4. Dual-Axis Bar Chart: Pengiriman & Pendapatan Tahunan
        const yearlyCtx = document.getElementById('yearlyChart');
        if (yearlyCtx) {
            const rawYearlyRev = config.yearlyRevenue;
            const yearlyRevMillions = rawYearlyRev.map(v => Math.round(v / 1000000));

            new Chart(yearlyCtx, {
                type: 'bar',
                data: {
                    labels: config.yearlyLabels,
                    datasets: [
                        {
                            label: 'Total Pengiriman (Order)',
                            data: config.yearlyCounts,
                            backgroundColor: '#6366f1',
                            borderRadius: 6,
                            barPercentage: 0.6,
                            categoryPercentage: 0.7,
                            yAxisID: 'yVolume',
                        },
                        {
                            label: 'Pendapatan Lunas (Juta Rp)',
                            data: yearlyRevMillions,
                            backgroundColor: '#10b981',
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
                            title: { display: true, text: 'Pengiriman', font: { size: 10 }, color: '#6366f1' }
                        },
                        yRevenue: {
                            type: 'linear',
                            position: 'right',
                            beginAtZero: true,
                            grid: { display: false },
                            ticks: { font: { family: 'Plus Jakarta Sans', size: 10 }, color: '#10b981' },
                            title: { display: true, text: 'Juta Rp', font: { size: 10 }, color: '#10b981' }
                        }
                    }
                }
            });
        }
        // 5. Bar Chart: Perbandingan Nilai Transaksi vs Tagihan Invoice (Juta Rp)
        const txInvCtx = document.getElementById('transactionVsInvoiceChart');
        if (txInvCtx) {
            const txInvValues = [
                config.totalTransactionMillion,
                config.totalInvoiceBilledMillion,
                config.totalRevenuePaidMillion,
                config.totalRevenueUnpaidMillion,
            ];

            new Chart(txInvCtx, {
                type: 'bar',
                data: {
                    labels: ['Nilai Transaksi (Tarif)', 'Total Tagihan Invoice', 'Tagihan Lunas (Paid)', 'Belum Lunas (Unpaid)'],
                    datasets: [{
                        label: 'Nominal (Juta Rp)',
                        data: txInvValues,
                        backgroundColor: ['#6366f1', '#0ea5e9', '#10b981', '#f43f5e'],
                        borderRadius: 6,
                        barPercentage: 0.5,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            padding: 10,
                            cornerRadius: 8,
                            callbacks: {
                                label: function (ctx) {
                                    return 'Rp ' + ctx.parsed.y.toLocaleString('id-ID') + ' Juta';
                                }
                            }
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
                            ticks: { font: { family: 'Plus Jakarta Sans', size: 11 }, color: '#64748b' },
                            title: { display: true, text: 'Juta Rp', font: { size: 10 }, color: '#64748b' }
                        }
                    }
                }
            });
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initManagerDashboardCharts);
    } else {
        initManagerDashboardCharts();
    }
