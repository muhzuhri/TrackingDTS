@extends('layouts.dashboard')

@section('title', 'Dashboard CS - Customer Service')
@section('page_title', 'Ringkasan Layanan CS')
@section('page_subtitle', 'Pantauan booking kargo, status armada & pelacakan kargo harian')

@section('content')
<div class="space-y-6">
    
    <!-- Top Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-slate-900">Halo, {{ session('auth_user.name', 'Sarah Amanda') }} 👋</h2>
            <p class="text-xs text-slate-500 mt-0.5">Operasional loket Customer Service Hub Pelabuhan Batu Ampar Batam.</p>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="{{ route('dashboard.cs.booking.create') }}" 
               class="inline-flex items-center gap-2 px-4 py-2.5 text-xs sm:text-sm font-bold text-white bg-blue-600 hover:bg-blue-700 active:bg-blue-800 rounded-xl shadow-sm border border-blue-700 transition-colors">
                <i data-lucide="plus-circle" class="w-4 h-4"></i>
                <span>Input Booking Baru</span>
            </a>
        </div>
    </div>

    <!-- 4 KPI Cards Dinamis dari Database MySQL -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- 1. Total Pengiriman -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Pengiriman</span>
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <i data-lucide="package" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold text-slate-900 tabular-nums">{{ number_format($stats['total_shipments'], 0, ',', '.') }}</span>
                <span class="text-xs font-bold text-emerald-600">Database Live</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Akumulasi seluruh order terdaftar</p>
        </div>

        <!-- 2. Dalam Proses -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Dalam Proses</span>
                <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold text-slate-900 tabular-nums">{{ $stats['in_progress'] }}</span>
                <span class="text-xs font-bold text-slate-500">Resi Aktif</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Diproses gudang & dalam perjalanan</p>
        </div>

        <!-- 3. Terkirim (Delivered) -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Terkirim (Delivered)</span>
                <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold text-slate-900 tabular-nums">{{ number_format($stats['delivered'], 0, ',', '.') }}</span>
                <span class="text-xs font-bold text-emerald-600">POD Lengkap</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Selesai diterima konsinyee</p>
        </div>

        <!-- 4. Booking Baru -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Booking Baru</span>
                <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <i data-lucide="calendar-plus" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold text-slate-900 tabular-nums">{{ $stats['new_booking'] }}</span>
                <span class="text-xs font-bold text-indigo-600">Perlu Penjemputan</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Menunggu stuffing armada</p>
        </div>
    </div>

    <!-- Tabel 10 Pengiriman Terbaru dari MySQL -->
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
        <div class="p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-slate-900">10 Pengiriman Terbaru</h3>
                <p class="text-xs text-slate-500">Order kargo terdaftar di sistem logistik PT DTS Batam.</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('dashboard.cs.shipments') }}" class="text-xs font-bold text-blue-600 hover:text-blue-700 hover:underline flex items-center gap-1">
                    <span>Buka Arsip Semua Data Pengiriman</span>
                    <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                </a>
            </div>
        </div>

        <!-- Table Responsive -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-800 font-bold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th scope="col" class="py-3.5 px-4">No. Resi</th>
                        <th scope="col" class="py-3.5 px-4">Pengirim & Konsinyee</th>
                        <th scope="col" class="py-3.5 px-4">Rute Asal &rarr; Tujuan</th>
                        <th scope="col" class="py-3.5 px-4">Moda Layanan</th>
                        <th scope="col" class="py-3.5 px-4">Total Berat</th>
                        <th scope="col" class="py-3.5 px-4">Status Kargo</th>
                        <th scope="col" class="py-3.5 px-4 text-right">Aksi Cepat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse($recentShipments as $item)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <!-- No Resi -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <a href="{{ route('dashboard.cs.tracking', ['resi' => $item->no_resi]) }}" class="font-extrabold text-blue-700 hover:underline tabular-nums">
                                    {{ $item->no_resi }}
                                </a>
                                <span class="block text-[10px] text-slate-400 mt-0.5">
                                    {{ $item->created_at ? $item->created_at->format('d M Y, H:i') : '-' }} WIB
                                </span>
                            </td>

                            <!-- Pengirim & Penerima -->
                            <td class="py-3.5 px-4 max-w-xs">
                                <p class="font-bold text-slate-800 truncate">{{ $item->pengirim_nama }}</p>
                                <p class="text-[11px] text-slate-500 truncate flex items-center gap-1">
                                    <i data-lucide="arrow-right" class="w-2.5 h-2.5 text-slate-400"></i>
                                    <span>{{ $item->penerima_nama }}</span>
                                </p>
                            </td>

                            <!-- Rute -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="font-semibold text-slate-800">{{ $item->kota_asal }}</span>
                                <span class="text-slate-400 mx-1">&rarr;</span>
                                <span class="font-bold text-blue-700">{{ $item->kota_tujuan }}</span>
                            </td>

                            <!-- Moda -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="font-semibold text-slate-700">{{ $item->moda_layanan }}</span>
                                @if($item->no_kontainer)
                                    <span class="block text-[10px] text-slate-400 truncate max-w-[130px]">{{ $item->no_kontainer }}</span>
                                @endif
                            </td>

                            <!-- Berat -->
                            <td class="py-3.5 px-4 whitespace-nowrap font-bold text-slate-800 tabular-nums">
                                {{ number_format($item->total_berat, 2, ',', '.') }} Kg
                                <span class="block text-[10px] text-slate-400 font-normal">{{ $item->total_pcs }} Pcs</span>
                            </td>

                            <!-- Status Badge Pastel -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($item->status === 'Terkirim')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i data-lucide="check-circle" class="w-3 h-3"></i>
                                        Terkirim
                                    </span>
                                @elseif($item->status === 'Dalam Perjalanan')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-sky-50 text-sky-700 border border-sky-200">
                                        <i data-lucide="truck" class="w-3 h-3"></i>
                                        Dalam Perjalanan
                                    </span>
                                @elseif($item->status === 'Diproses')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        <i data-lucide="refresh-cw" class="w-3 h-3"></i>
                                        Diproses
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        <i data-lucide="sparkles" class="w-3 h-3"></i>
                                        Booking Baru
                                    </span>
                                @endif
                            </td>

                            <!-- Aksi Cepat -->
                            <td class="py-3.5 px-4 whitespace-nowrap text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <!-- Cetak Resi -->
                                    <a href="{{ route('print.resi', $item->id) }}" 
                                       target="_blank"
                                       title="Cetak Surat Jalan / Resi"
                                       class="p-1.5 rounded-lg text-slate-600 hover:text-blue-600 hover:bg-slate-100 border border-slate-200 transition-colors">
                                        <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                                    </a>

                                    <!-- Cetak Invoice (Pending / Approved) -->
                                    <a href="{{ route('print.invoice', $item->id) }}" 
                                       target="_blank"
                                       title="{{ ($item->invoice_status ?? 'approved') === 'approved' ? 'Cetak Invoice Tagihan' : 'Invoice Pending: Menunggu Persetujuan Admin & Manager' }}"
                                       class="relative p-1.5 rounded-lg border transition-colors {{ ($item->invoice_status ?? 'approved') === 'approved' ? 'text-slate-600 hover:text-emerald-600 hover:bg-slate-100 border-slate-200' : 'text-amber-700 bg-amber-50 hover:bg-amber-100 border-amber-300' }}">
                                        <i data-lucide="{{ ($item->invoice_status ?? 'approved') === 'approved' ? 'file-text' : 'clock' }}" class="w-3.5 h-3.5"></i>
                                        @if(($item->invoice_status ?? 'approved') !== 'approved')
                                            <span class="absolute -top-1 -right-1 w-2 h-2 rounded-full bg-amber-500 ring-2 ring-white"></span>
                                        @endif
                                    </a>

                                    <!-- Detail Tracking Resi -->
                                    <a href="{{ route('dashboard.cs.tracking', ['resi' => $item->no_resi]) }}" 
                                       title="Lacak Rincian Kargo"
                                       class="p-1.5 rounded-lg text-slate-600 hover:text-indigo-600 hover:bg-slate-100 border border-slate-200 transition-colors">
                                        <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 text-center text-slate-400">
                                <i data-lucide="package-open" class="w-8 h-8 mx-auto text-slate-300 mb-2"></i>
                                <p class="font-medium">Belum ada data pengiriman kargo di database.</p>
                                <a href="{{ route('dashboard.cs.booking.create') }}" class="mt-2 inline-block text-xs font-bold text-blue-600 hover:underline">
                                    + Input Booking Baru Pertama
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
