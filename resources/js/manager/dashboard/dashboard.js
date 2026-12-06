const configEl = document.getElementById('manager-dashboard-config');
const config = configEl ? JSON.parse(configEl.textContent) : {};
    const initManagerDashboardCharts = async function () {
        const Chart = window.Chart || (window.loadChartJs ? await window.loadChartJs() : null);
        if (!Chart) return;
        // 1. Line Chart: Tren Volume Pengiriman (Bulanan 12 Bulan / Tahunan + 7 Opsi Moda)
        const trendCtx = document.getElementById('trendChart');
        if (trendCtx) {
            const modaPalette = {
                'Laut FCL': '#4f46e5',
                'Laut LCL': '#0ea5e9',
                'Darat': '#f59e0b',
                'Udara': '#8b5cf6',
                'Kombinasi': '#10b981',
            };

            const buildTrendDatasets = (period, modaFilter) => {
                const isYearly = period === 'yearly';
                const totalData = isYearly ? (config.yearlyCounts || []) : (config.shipment12Total || []);
                const byModa = isYearly ? (config.shipmentYearlyByModa || {}) : (config.shipment12ByModa || {});

                if (modaFilter === 'all_moda') {
                    return Object.entries(byModa).map(([name, data]) => ({
                        label: name,
                        data,
                        borderColor: modaPalette[name] || '#64748b',
                        backgroundColor: modaPalette[name] || '#64748b',
                        borderWidth: 2.5,
                        tension: 0.35,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        fill: false,
                    }));
                }

                if (modaFilter !== 'total' && byModa[modaFilter]) {
                    const color = modaPalette[modaFilter] || '#059669';
                    return [{
                        label: modaFilter,
                        data: byModa[modaFilter],
                        borderColor: color,
                        backgroundColor: 'rgba(15, 23, 42, 0.04)',
                        borderWidth: 2.5,
                        tension: 0.35,
                        fill: true,
                        pointBackgroundColor: color,
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                    }];
                }

                return [{
                    label: 'Total Pengiriman',
                    data: totalData,
                    borderColor: '#059669',
                    backgroundColor: 'rgba(5, 150, 105, 0.08)',
                    borderWidth: 2.5,
                    tension: 0.35,
                    fill: true,
                    pointBackgroundColor: '#059669',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                }];
            };

            const trendChart = new Chart(trendCtx, {
                type: 'line',
                data: {
                    labels: config.revenue12Labels || [],
                    datasets: buildTrendDatasets('monthly', 'total'),
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: {
                            display: false,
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

            const trendPeriodFilter = document.getElementById('trendPeriodFilter');
            const trendModaFilter = document.getElementById('trendModaFilter');

            const updateTrendChart = () => {
                const period = trendPeriodFilter ? trendPeriodFilter.value : 'monthly';
                const moda = trendModaFilter ? trendModaFilter.value : 'total';
                trendChart.data.labels = period === 'yearly' ? (config.yearlyLabels || []) : (config.revenue12Labels || []);
                trendChart.data.datasets = buildTrendDatasets(period, moda);
                trendChart.options.plugins.legend.display = (moda === 'all_moda');
                trendChart.update();
            };

            if (trendPeriodFilter) {
                trendPeriodFilter.addEventListener('change', updateTrendChart);
            }
            if (trendModaFilter) {
                trendModaFilter.addEventListener('change', updateTrendChart);
            }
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

        // 2. Multi-Line Chart: Perbandingan Volume per Moda Layanan
        const modaLineCtx = document.getElementById('modaLineChart');
        if (modaLineCtx && config.modaMonthlySeries) {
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

            new Chart(modaLineCtx, {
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

        // 3. Bar Chart: Pendapatan Bulanan 12 Bulan / Tahunan (Lunas & Belum Lunas, nominal Rupiah penuh)
        const monthlyRevCtx = document.getElementById('monthlyRevenueChart');
        if (monthlyRevCtx) {
            const paidDataset = {
                label: 'Lunas (Paid)',
                data: config.revenue12Paid || [],
                backgroundColor: '#10b981',
                borderRadius: 6,
                barPercentage: 0.65,
            };
            const unpaidDataset = {
                label: 'Belum Lunas (Unpaid)',
                data: config.revenue12Unpaid || [],
                backgroundColor: '#f43f5e',
                borderRadius: 6,
                barPercentage: 0.65,
            };

            const revenueChart = new Chart(monthlyRevCtx, {
                type: 'bar',
                data: {
                    labels: config.revenue12Labels || [],
                    datasets: [paidDataset, unpaidDataset]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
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
                            callbacks: {
                                label: function (ctx) {
                                    return ctx.dataset.label + ': Rp ' + Number(ctx.parsed.y || 0).toLocaleString('id-ID');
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
                            ticks: {
                                font: { family: 'Plus Jakarta Sans', size: 11 },
                                color: '#64748b',
                                callback: function (value) {
                                    return 'Rp ' + Number(value).toLocaleString('id-ID');
                                }
                            }
                        }
                    }
                }
            });

            const periodFilter = document.getElementById('revenuePeriodFilter');
            const statusFilter = document.getElementById('revenueStatusFilter');

            const updateRevenueChart = () => {
                const period = periodFilter ? periodFilter.value : 'monthly';
                const status = statusFilter ? statusFilter.value : 'all';

                const isYearly = period === 'yearly';
                revenueChart.data.labels = isYearly ? (config.yearlyLabels || []) : (config.revenue12Labels || []);
                paidDataset.data = isYearly ? (config.yearlyRevenuePaid || []) : (config.revenue12Paid || []);
                unpaidDataset.data = isYearly ? (config.yearlyRevenueUnpaid || []) : (config.revenue12Unpaid || []);

                if (status === 'paid') {
                    revenueChart.data.datasets = [paidDataset];
                } else if (status === 'unpaid') {
                    revenueChart.data.datasets = [unpaidDataset];
                } else {
                    revenueChart.data.datasets = [paidDataset, unpaidDataset];
                }
                revenueChart.update();
            };

            if (periodFilter) {
                periodFilter.addEventListener('change', updateRevenueChart);
            }
            if (statusFilter) {
                statusFilter.addEventListener('change', updateRevenueChart);
            }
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
