@extends('layouts.dashboard')

@section('title', 'Dashboard Admin - Operasional & Bea Cukai DTS')
@section('page_title', 'Monitoring Operasional & Bea Cukai')
@section('page_subtitle', 'Pengawasan armada pelabuhan/bandara, jalur pabean PPFTZ-03, dan status kontainer Batam')

@section('content')
<div class="space-y-6">

    

    @if(session('warning'))
        <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 flex items-start gap-3 shadow-2xs">
            <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-600 shrink-0 mt-0.5"></i>
            <div>
                <p class="text-xs font-bold text-amber-900">Peringatan Operasional</p>
                <p class="text-xs text-amber-700 mt-0.5">{{ session('warning') }}</p>
            </div>
        </div>
    @endif

    <!-- Top Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-slate-900">Halo, {{ Auth::user()->name ?? 'Bambang Triyono' }} 🚢</h2>
            <p class="text-xs text-slate-500 mt-0.5">Pengendalian operasional logistik pelabuhan Batu Ampar, Sekupang & Bandara Hang Nadim.</p>
        </div>
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-semibold">
                <i data-lucide="shield-check" class="w-4 h-4 text-emerald-600"></i>
                CEISA 4.0 PPFTZ: Terhubung
            </span>
            <a href="{{ route('dashboard.admin.shipments') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-2xs transition-colors">
                <i data-lucide="boxes" class="w-4 h-4"></i>
                Kelola Semua Resi
            </a>
        </div>
    </div>

    <!-- 4 Operational KPI Cards Putih Berborder Tipis -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- 1. Perlu Pick Up -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Perlu Pick Up</span>
                <div class="w-9 h-9 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center">
                    <i data-lucide="truck" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $stats['need_pickup'] }}</span>
                <span class="text-xs font-semibold text-sky-600">Armada Siaga</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Order booking siap dijemput dari shipper</p>
        </div>

        <!-- 2. Proses Bea Cukai -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Proses Bea Cukai</span>
                <div class="w-9 h-9 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i data-lucide="stamp" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $stats['customs_process'] }}</span>
                <span class="text-xs font-semibold text-amber-600">Pabean FTZ</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">PPFTZ-03 & pemeriksaan fisik KPU BC Batam</p>
        </div>

        <!-- 3. Dalam Transit -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Dalam Transit</span>
                <div class="w-9 h-9 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <i data-lucide="navigation" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $stats['in_transit'] }}</span>
                <span class="text-xs font-semibold text-indigo-600">Laut & Udara</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Pelayaran Batu Ampar, Ro-Ro & Udara</p>
        </div>

        <!-- 4. Tagihan Unpaid -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Tagihan Unpaid</span>
                <div class="w-9 h-9 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center">
                    <i data-lucide="alert-circle" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $stats['unpaid_count'] }}</span>
                <span class="text-xs font-semibold text-rose-600">Rp {{ number_format($stats['unpaid_sum'], 0, ',', '.') }}</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Hold rilis sebelum pembayaran valid</p>
        </div>
    </div>

    <!-- Tabel Monitoring Operasional & Bea Cukai -->
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-2xs">
        <div class="p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-slate-900">Monitoring Operasional Armada & Bea Cukai Batam</h3>
                <p class="text-xs text-slate-500">Status aktual 8 tahap pergerakan kargo dan kepatuhan pabean FTZ-03 Batam.</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('dashboard.admin.documents') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700 flex items-center gap-1 hover:underline">
                    <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                    Dokumen & B/L &rarr;
                </a>
                <a href="{{ route('dashboard.admin.fleet') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900 flex items-center gap-1 hover:underline">
                    <i data-lucide="truck" class="w-3.5 h-3.5"></i>
                    Manajemen Armada &rarr;
                </a>
            </div>
        </div>

        <!-- Table Responsive -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th scope="col" class="py-3 px-4">No. Resi & Tanggal</th>
                        <th scope="col" class="py-3 px-4">Pengirim & Penerima</th>
                        <th scope="col" class="py-3 px-4">Rute & Moda</th>
                        <th scope="col" class="py-3 px-4">Status Operasional (8 Tahap)</th>
                        <th scope="col" class="py-3 px-4">Bea Cukai FTZ</th>
                        <th scope="col" class="py-3 px-4">Status Bayar</th>
                        <th scope="col" class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse($recentShipments as $shipment)
                        @php
                            $stageMap = [
                                'Booking' => 1, 'Booking Diterima' => 1,
                                'Pick Up' => 2, 'Penjemputan' => 2,
                                'On Process' => 3, 'Konsolidasi' => 3,
                                'Customs Clearance' => 4, 'Pemeriksaan Bea Cukai' => 4,
                                'In Transit' => 5, 'Dalam Perjalanan' => 5,
                                'Berthing' => 6, 'Sandar Pelabuhan' => 6,
                                'Delivery' => 7, 'Pengantaran' => 7,
                                'Delivered' => 8, 'Selesai Diterima' => 8, 'Tiba di Tujuan' => 8,
                            ];
                            $stageNum = $stageMap[$shipment->status] ?? 3;
                            $stagePercent = ($stageNum / 8) * 100;
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <!-- No Resi & Tanggal -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="font-bold text-slate-900 tabular-nums">{{ $shipment->no_resi }}</span>
                                <span class="block text-[10px] text-slate-400">{{ optional($shipment->tanggal_rencana)->format('d M Y') ?? $shipment->created_at->format('d M Y') }}</span>
                            </td>

                            <!-- Pengirim & Penerima -->
                            <td class="py-3.5 px-4">
                                <p class="font-bold text-slate-800 truncate max-w-[180px]">{{ $shipment->pengirim_nama }}</p>
                                <p class="text-[11px] text-slate-500 truncate max-w-[180px]">&rarr; {{ $shipment->penerima_nama }}</p>
                            </td>

                            <!-- Rute & Moda -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <p class="font-semibold text-slate-800">{{ $shipment->kota_asal }} &rarr; {{ $shipment->kota_tujuan }}</p>
                                <div class="text-[11px] text-slate-500 flex items-center gap-1 mt-0.5">
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-700">
                                        {{ $shipment->moda_layanan }}
                                    </span>
                                    @if($shipment->nama_kapal)
                                        <span class="truncate max-w-[120px]">{{ $shipment->nama_kapal }}</span>
                                    @endif
                                </div>
                            </td>

                            <!-- 8-Stage Progress -->
                            <td class="py-3.5 px-4">
                                <div class="space-y-1.5 min-w-[180px] max-w-xs">
                                    <div class="flex items-center justify-between text-[11px]">
                                        <span class="font-semibold text-slate-800">{{ $shipment->status }}</span>
                                        <span class="text-slate-400 font-bold tabular-nums">Tahap {{ $stageNum }}/8</span>
                                    </div>
                                    <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden border border-slate-200">
                                        <div class="h-full bg-indigo-600 rounded-full transition-all duration-300" style="width: {{ $stagePercent }}%"></div>
                                    </div>
                                    <span class="text-[10px] text-slate-400 block truncate">
                                        {{ optional($shipment->trackingHistory->first() ?? $shipment->history->first())->lokasi ?? 'Hub Logistik Batam' }}
                                    </span>
                                </div>
                            </td>

                            <!-- Status Bea Cukai -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @php
                                    $bc = $shipment->status_bea_cukai ?? 'Pending';
                                @endphp
                                @if(str_contains(strtolower($bc), 'selesai') || str_contains(strtolower($bc), 'cleared') || str_contains(strtolower($bc), 'approved') || str_contains(strtolower($bc), 'hijau'))
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i data-lucide="shield-check" class="w-3 h-3"></i>
                                        {{ $bc }}
                                    </span>
                                @elseif(str_contains(strtolower($bc), 'merah') || str_contains(strtolower($bc), 'rejected') || str_contains(strtolower($bc), 'tolak'))
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        <i data-lucide="alert-octagon" class="w-3 h-3"></i>
                                        {{ $bc }}
                                    </span>
                                @elseif(str_contains(strtolower($bc), 'fisik') || str_contains(strtolower($bc), 'inspection') || str_contains(strtolower($bc), 'verifikasi'))
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        <i data-lucide="search" class="w-3 h-3"></i>
                                        {{ $bc }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                        <i data-lucide="clock" class="w-3 h-3"></i>
                                        {{ $bc }}
                                    </span>
                                @endif
                            </td>

                            <!-- Status Pembayaran -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if(optional($shipment->payment)->status_pembayaran === 'Paid')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i data-lucide="check" class="w-3 h-3"></i>
                                        Paid
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        <i data-lucide="alert-circle" class="w-3 h-3"></i>
                                        Unpaid
                                    </span>
                                @endif
                            </td>

                            <!-- Aksi -->
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <a href="{{ route('dashboard.admin.shipments', ['search' => $shipment->no_resi]) }}"
                                   class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border border-indigo-200 text-[11px] font-semibold transition-colors shadow-2xs">
                                    <span>Kelola di Semua Pengiriman</span>
                                    <i data-lucide="arrow-right" class="w-3 h-3"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400">
                                <i data-lucide="inbox" class="w-8 h-8 mx-auto mb-2 text-slate-300"></i>
                                Belum ada data pengiriman aktif di sistem.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
