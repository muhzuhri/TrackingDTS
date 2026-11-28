@extends('layouts.dashboard')

@section('title', 'Overview Eksekutif - General Manager DTS')
@section('page_title', 'Ringkasan Eksekutif & Kinerja Logistik')
@section('page_subtitle', 'Pantauan performa operasional, pendapatan, keandalan armada, dan jalur kepabeanan Batam')

@section('content')
<div class="space-y-6">

    <!-- Alert Notifikasi -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 flex items-start gap-3 shadow-2xs">
            <i data-lucide="check-circle-2" class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5"></i>
            <div>
                <p class="text-xs font-bold text-emerald-900">Operasi Berhasil</p>
                <p class="text-xs text-emerald-700 mt-0.5">{{ session('success') }}</p>
            </div>
        </div>
    @endif

    <!-- Header Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-slate-900">Halo, {{ Auth::user()->name ?? 'Ir. Hendra Gunawan' }} 📊</h2>
            <p class="text-xs text-slate-500 mt-0.5">Pusat kendali eksekutif operasional logistik multimoda PT Dinamik Transindo Solusi.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('dashboard.manager.reports.exportCsv') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-2xs transition-colors">
                <i data-lucide="download" class="w-3.5 h-3.5 text-slate-500"></i>
                Ekspor Laporan CSV
            </a>
            <a href="{{ route('dashboard.manager.reports') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-2xs transition-colors">
                <i data-lucide="clipboard-list" class="w-3.5 h-3.5"></i>
                Lihat Seluruh Laporan
            </a>
        </div>
    </div>

    <!-- 4 KPI Cards Eksekutif Putih Berborder Tipis -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- 1. Total Pengiriman -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Pengiriman</span>
                <div class="w-9 h-9 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <i data-lucide="boxes" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ number_format($stats['total_shipments'], 0, ',', '.') }}</span>
                <span class="text-xs font-semibold {{ $stats['growth_rate'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                    {{ $stats['growth_rate'] >= 0 ? '+' : '' }}{{ $stats['growth_rate'] }}%
                </span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">{{ $stats['this_month_shipments'] }} pengiriman bulan berjalan</p>
        </div>

        <!-- 2. Tingkat Keberhasilan (Success Rate) -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Tingkat Keberhasilan</span>
                <div class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i data-lucide="check-check" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $stats['success_rate'] }}%</span>
                <span class="text-xs font-semibold text-emerald-600">On-Target</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Rasio kargo terkirim dengan BAST lengkap</p>
        </div>

        <!-- 3. Pendapatan Terbayar (Paid) -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Pendapatan Lunas</span>
                <div class="w-9 h-9 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center">
                    <i data-lucide="receipt" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-xl font-extrabold text-slate-900 tabular-nums">Rp {{ number_format($stats['total_revenue_paid'], 0, ',', '.') }}</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Piutang Unpaid: <span class="font-semibold text-rose-600">Rp {{ number_format($stats['total_revenue_unpaid'], 0, ',', '.') }}</span></p>
        </div>

        <!-- 4. Armada Aktif & Tersedia -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Kesiapan Armada</span>
                <div class="w-9 h-9 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i data-lucide="truck" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $stats['available_fleets'] }} / {{ $stats['total_fleets'] }}</span>
                <span class="text-xs font-semibold text-amber-600">Siap Operasi</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Truk Ro-Ro, Kapal Kargo & Pesawat Udara</p>
        </div>
    </div>

    <!-- 2 Grafik Analitik Chart.js Bersih -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Grafik Tren Bulanan (2 Kolom) -->
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Tren Volume Pengiriman Bulanan</h3>
                    <p class="text-xs text-slate-500">Pergerakan total pengiriman logistik dalam 6 bulan terakhir.</p>
                </div>
                <span class="px-2 py-1 rounded text-[10px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                    Data Riil Database
                </span>
            </div>
            <div class="h-64 w-full">
                <canvas id="trendChart"></canvas>
            </div>
        </div>

        <!-- Grafik Donat Distribusi Status (1 Kolom) -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Distribusi Status Kargo</h3>
                    <p class="text-xs text-slate-500">Persentase tahap operasional saat ini.</p>
                </div>
            </div>
            <div class="h-64 flex items-center justify-center">
                <canvas id="statusChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Tabel 10 Pengiriman Terbaru -->
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-2xs">
        <div class="p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-slate-900">10 Transaksi Pengiriman Logistik Terbaru</h3>
                <p class="text-xs text-slate-500">Pemantauan transaksi terkini dari shipper korporat FTZ Batam.</p>
            </div>
            <a href="{{ route('dashboard.manager.reports') }}" class="text-xs font-semibold text-emerald-600 hover:text-emerald-700 hover:underline">
                Buka Laporan Lengkap &rarr;
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th scope="col" class="py-3 px-4">No. Resi</th>
                        <th scope="col" class="py-3 px-4">Shipper & Konsinyee</th>
                        <th scope="col" class="py-3 px-4">Rute & Moda</th>
                        <th scope="col" class="py-3 px-4">Tarif (Rp)</th>
                        <th scope="col" class="py-3 px-4">Status Operasional</th>
                        <th scope="col" class="py-3 px-4">Pembayaran</th>
                        <th scope="col" class="py-3 px-4 text-center">Aksi Cepat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse($recentShipments as $s)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="font-bold text-slate-900 tabular-nums">{{ $s->no_resi }}</span>
                                <span class="block text-[10px] text-slate-400">{{ optional($s->tanggal_rencana)->format('d M Y') ?? $s->created_at->format('d M Y') }}</span>
                            </td>

                            <td class="py-3.5 px-4">
                                <p class="font-bold text-slate-800 truncate max-w-[180px]">{{ $s->pengirim_nama }}</p>
                                <p class="text-[11px] text-slate-500 truncate max-w-[180px]">&rarr; {{ $s->penerima_nama }}</p>
                            </td>

                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <p class="font-semibold text-slate-800">{{ $s->kota_asal }} &rarr; {{ $s->kota_tujuan }}</p>
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-700 mt-0.5">
                                    {{ $s->moda_layanan }}
                                </span>
                            </td>

                            <td class="py-3.5 px-4 whitespace-nowrap font-mono font-bold text-slate-900">
                                Rp {{ number_format($s->total_tarif, 0, ',', '.') }}
                            </td>

                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold
                                    {{ in_array($s->status, ['Delivered', 'Selesai Diterima']) ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' :
                                       (in_array($s->status, ['In Transit', 'Berthing', 'Dalam Perjalanan']) ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-slate-100 text-slate-700 border border-slate-200') }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ in_array($s->status, ['Delivered', 'Selesai Diterima']) ? 'bg-emerald-500' : 'bg-indigo-500' }}"></span>
                                    {{ $s->status }}
                                </span>
                            </td>

                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if(optional($s->payment)->status_pembayaran === 'Paid')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i data-lucide="check" class="w-3 h-3"></i> Paid
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        <i data-lucide="alert-circle" class="w-3 h-3"></i> Unpaid
                                    </span>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('print.resi', $s->id) }}" target="_blank" class="px-2 py-1 rounded text-xs font-semibold bg-slate-50 text-slate-700 hover:bg-slate-100 border border-slate-200" title="Cetak Surat Jalan">
                                        Resi
                                    </a>
                                    <a href="{{ route('print.invoice', $s->id) }}" target="_blank" class="px-2 py-1 rounded text-xs font-semibold bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border border-indigo-200" title="Cetak Tagihan">
                                        Invoice
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400">
                                Belum ada transaksi pengiriman yang tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Inisialisasi Chart.js -->
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // 1. Line Chart: Tren Bulanan
        const trendCtx = document.getElementById('trendChart');
        if (trendCtx) {
            new Chart(trendCtx, {
                type: 'line',
                data: {
                    labels: {!! json_encode($monthlyLabels) !!},
                    datasets: [{
                        label: 'Total Pengiriman',
                        data: {!! json_encode($monthlyCounts) !!},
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
                    labels: {!! json_encode(array_keys($statusDistribution)) !!},
                    datasets: [{
                        data: {!! json_encode(array_values($statusDistribution)) !!},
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
    });
</script>
@endsection
