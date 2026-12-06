@extends('layouts.dashboard')

@section('title', 'Overview Eksekutif - General Manager DTS')
@section('page_title', 'Ringkasan Eksekutif & Kinerja Logistik')
@section('page_subtitle', 'Pantauan performa operasional, pendapatan, keandalan armada, dan jalur kepabeanan Batam')

@section('content')
<div class="space-y-6">

   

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

    <!-- Grafik 1: Tren Volume Pengiriman -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 mb-4 pb-3 border-b border-slate-100">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Tren Volume Pengiriman ({{ $selectedYear }})</h3>
                <p class="text-xs text-slate-500">Pergerakan volume pengiriman logistik berdasarkan periode dan moda layanan.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                <select id="trendPeriodFilter" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-slate-800 font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500/20">
                    <option value="monthly">Bulanan</option>
                    <option value="yearly">Tahunan</option>
                </select>

                <form method="GET" action="{{ route('dashboard.manager') }}" class="inline-flex items-center gap-1.5">
                    <label for="trendYearFilter" class="text-slate-500">Tahun:</label>
                    <select id="trendYearFilter" name="year" onchange="this.form.submit()" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-slate-800 font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500/20">
                        @foreach($availableYears as $yr)
                            <option value="{{ $yr }}" {{ (int) $selectedYear === (int) $yr ? 'selected' : '' }}>{{ $yr }}</option>
                        @endforeach
                    </select>
                </form>

                <select id="trendModaFilter" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-slate-800 font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500/20">
                    <option value="total">Total Pengiriman</option>
                    <option value="all_moda">Semua Moda (Multi-Garis)</option>
                    <option value="Laut FCL">Laut FCL</option>
                    <option value="Laut LCL">Laut LCL</option>
                    <option value="Darat">Darat</option>
                    <option value="Udara">Udara</option>
                    <option value="Kombinasi">Kombinasi</option>
                </select>
            </div>
        </div>
        <div class="h-72 w-full">
            <canvas id="trendChart"></canvas>
        </div>
    </div>

    <!-- Grafik 3: Tren Pendapatan Bulanan (12 Bulan / Tahunan + Filter Tahun & Status) -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 mb-4 pb-3 border-b border-slate-100">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Tren Pendapatan Bulanan ({{ $selectedYear }})</h3>
                <p class="text-xs text-slate-500">Akumulasi tagihan Lunas &amp; Belum Lunas selama 12 bulan (nominal Rupiah penuh).</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                <select id="revenuePeriodFilter" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-slate-800 font-semibold focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                    <option value="monthly">Bulanan</option>
                    <option value="yearly">Tahunan</option>
                </select>

                <form method="GET" action="{{ route('dashboard.manager') }}" class="inline-flex items-center gap-1.5">
                    <label for="yearFilter" class="text-slate-500">Tahun:</label>
                    <select id="yearFilter" name="year" onchange="this.form.submit()" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-slate-800 font-semibold focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                        @foreach($availableYears as $yr)
                            <option value="{{ $yr }}" {{ (int) $selectedYear === (int) $yr ? 'selected' : '' }}>{{ $yr }}</option>
                        @endforeach
                    </select>
                </form>

                <select id="revenueStatusFilter" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-slate-800 font-semibold focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                    <option value="all">Semua</option>
                    <option value="paid">Lunas</option>
                    <option value="unpaid">Belum Lunas</option>
                </select>
            </div>
        </div>
        <div class="h-72 w-full">
            <canvas id="monthlyRevenueChart"></canvas>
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
@php
    $managerDashboardConfig = [
        'revenue12Labels' => $revenue12Labels,
        'revenue12Paid' => $revenue12Paid,
        'revenue12Unpaid' => $revenue12Unpaid,
        'yearlyLabels' => $yearlyLabels,
        'yearlyRevenuePaid' => $yearlyRevenuePaid,
        'yearlyRevenueUnpaid' => $yearlyRevenueUnpaid,
        'yearlyCounts' => $yearlyCounts,
        'shipment12Total' => $shipment12Total,
        'shipment12ByModa' => $shipment12ByModa,
        'shipmentYearlyByModa' => $shipmentYearlyByModa,
    ];
@endphp
<script type="application/json" id="manager-dashboard-config">
@json($managerDashboardConfig)
</script>
@vite(['resources/js/manager/dashboard/dashboard.js'])
@endsection
