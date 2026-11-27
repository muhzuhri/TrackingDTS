@extends('layouts.dashboard')

@section('title', 'Kinerja Layanan - General Manager DTS')
@section('page_title', 'Analitik Kinerja Layanan & Rute Logistik')
@section('page_subtitle', 'Evaluasi produktivitas per moda multimoda, rute jalur utama Batam, dan rasio kepatuhan pabean FTZ-03')

@section('content')
<div class="space-y-6">

    <!-- Top Summary Banner -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h3 class="text-base font-bold text-slate-900">Evaluasi Efisiensi Multimoda Batam</h3>
            <p class="text-xs text-slate-500 mt-0.5">Analisis kontribusi pendapatan dan volume kargo lintas moda laut, udara, dan darat.</p>
        </div>
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-semibold">
                <i data-lucide="shield-check" class="w-4 h-4 text-emerald-600"></i>
                Kepatuhan Pabean: {{ $totalBC > 0 ? round(($bcCleared / $totalBC) * 100, 1) : 100 }}%
            </span>
        </div>
    </div>

    <!-- Grafik Perbandingan Performa per Moda (Chart.js Bar Chart) -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
        <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Perbandingan Volume & Pendapatan per Moda Layanan</h3>
                <p class="text-xs text-slate-500">Perbandingan jumlah pengiriman (unit kargo) dan akumulasi omzet (Juta Rp).</p>
            </div>
            <div class="flex items-center gap-4 text-xs font-semibold">
                <span class="flex items-center gap-1.5 text-indigo-600">
                    <span class="w-2.5 h-2.5 rounded-full bg-indigo-500"></span> Volume Kargo
                </span>
                <span class="flex items-center gap-1.5 text-emerald-600">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Omzet (Juta Rp)
                </span>
            </div>
        </div>

        <div class="h-72 w-full">
            <canvas id="modaPerformanceChart"></canvas>
        </div>
    </div>

    <!-- 2 Kolom: Rute Terpopuler & Kepatuhan Kepabeanan -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Rute Terpopuler (2 Kolom) -->
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 overflow-hidden shadow-2xs">
            <div class="p-5 border-b border-slate-200">
                <h3 class="text-sm font-bold text-slate-900">Rute Pengiriman Terpopuler</h3>
                <p class="text-xs text-slate-500">Peringkat rute logistik dengan frekuensi kargo dan omzet tertinggi.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold uppercase tracking-wider text-[11px]">
                        <tr>
                            <th scope="col" class="py-3 px-4">Peringkat & Koridor Rute</th>
                            <th scope="col" class="py-3 px-4 text-center">Volume Kargo</th>
                            <th scope="col" class="py-3 px-4 text-right">Total Nilai Transaksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse($topRoutes as $index => $route)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <div class="flex items-center gap-2.5">
                                        <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold
                                            {{ $index === 0 ? 'bg-amber-100 text-amber-800' : ($index === 1 ? 'bg-slate-200 text-slate-700' : 'bg-slate-100 text-slate-600') }}">
                                            {{ $index + 1 }}
                                        </span>
                                        <div>
                                            <p class="font-bold text-slate-800">{{ $route->kota_asal }} &rarr; {{ $route->kota_tujuan }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap font-bold text-slate-900 tabular-nums">
                                    {{ $route->total_volume }} Pengiriman
                                </td>
                                <td class="py-3 px-4 text-right whitespace-nowrap font-mono font-bold text-slate-900">
                                    Rp {{ number_format($route->total_omzet, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-6 text-center text-slate-400">
                                    Belum ada data rute yang tercatat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Rasio Kepatuhan Kepabeanan (1 Kolom) -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-4">
            <div class="border-b border-slate-100 pb-3">
                <h3 class="text-sm font-bold text-slate-900">Kepatuhan Bea Cukai FTZ-03</h3>
                <p class="text-xs text-slate-500">Status persetujuan pengeluaran barang CEISA 4.0 Batam.</p>
            </div>

            <!-- Progress Bars -->
            <div class="space-y-4">
                <!-- Cleared / Approved -->
                <div>
                    <div class="flex items-center justify-between text-xs mb-1">
                        <span class="font-semibold text-slate-700 flex items-center gap-1.5">
                            <i data-lucide="shield-check" class="w-3.5 h-3.5 text-emerald-600"></i>
                            Cleared / NPE Terbit (Hijau)
                        </span>
                        <span class="font-bold text-emerald-600">{{ $bcCleared }} ({{ $totalBC > 0 ? round(($bcCleared / $totalBC) * 100, 1) : 0 }}%)</span>
                    </div>
                    <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full bg-emerald-500 rounded-full" style="width: {{ $totalBC > 0 ? ($bcCleared / $totalBC) * 100 : 0 }}%"></div>
                    </div>
                </div>

                <!-- Pending / Verification -->
                <div>
                    <div class="flex items-center justify-between text-xs mb-1">
                        <span class="font-semibold text-slate-700 flex items-center gap-1.5">
                            <i data-lucide="clock" class="w-3.5 h-3.5 text-amber-600"></i>
                            Pemeriksaan Dokumen / Pending
                        </span>
                        <span class="font-bold text-amber-600">{{ $bcPending }} ({{ $totalBC > 0 ? round(($bcPending / $totalBC) * 100, 1) : 0 }}%)</span>
                    </div>
                    <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full bg-amber-500 rounded-full" style="width: {{ $totalBC > 0 ? ($bcPending / $totalBC) * 100 : 0 }}%"></div>
                    </div>
                </div>

                <!-- Rejected / Red Line -->
                <div>
                    <div class="flex items-center justify-between text-xs mb-1">
                        <span class="font-semibold text-slate-700 flex items-center gap-1.5">
                            <i data-lucide="alert-octagon" class="w-3.5 h-3.5 text-rose-600"></i>
                            Jalur Merah / Perbaikan Dokumen
                        </span>
                        <span class="font-bold text-rose-600">{{ $bcRejected }} ({{ $totalBC > 0 ? round(($bcRejected / $totalBC) * 100, 1) : 0 }}%)</span>
                    </div>
                    <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full bg-rose-500 rounded-full" style="width: {{ $totalBC > 0 ? ($bcRejected / $totalBC) * 100 : 0 }}%"></div>
                    </div>
                </div>
            </div>

            <!-- Notes -->
            <div class="p-3 bg-slate-50 rounded-lg border border-slate-200 text-[11px] text-slate-500 leading-relaxed">
                <p class="font-semibold text-slate-700 mb-1">Catatan Regulasi Kawasan Bebas Batam:</p>
                Kargo FTZ menuju Daerah Pabean Lain (TLDDP) wajib memenuhi kelengkapan dokumen PPFTZ-03 dan verifikasi NPE sebelum dimuat ke kapal/pesawat.
            </div>
        </div>
    </div>

</div>

<!-- Inisialisasi Chart.js -->
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modaCtx = document.getElementById('modaPerformanceChart');
        if (modaCtx) {
            const rawRevenue = {!! json_encode($modaRevenue) !!};
            // Ubah rupiah ke satuan Juta agar skala grafik seimbang
            const revenueInMillions = rawRevenue.map(v => Math.round(v / 1000000));

            new Chart(modaCtx, {
                type: 'bar',
                data: {
                    labels: {!! json_encode($modaLabels) !!},
                    datasets: [
                        {
                            label: 'Volume Pengiriman (Order)',
                            data: {!! json_encode($modaVolume) !!},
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
    });
</script>
@endsection
