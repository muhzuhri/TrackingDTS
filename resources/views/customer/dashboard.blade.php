@extends('layouts.dashboard')

@section('title', 'Dashboard Pelanggan')

@section('content')
<div class="space-y-6">

    <!-- Header & Action -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                <span>Pelanggan B2B</span>
                <span>/</span>
                <span class="text-slate-800 font-medium">Dashboard Pesanan</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Portal Pengiriman Mitra DTS</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Pantau proses pembuatan booking CS, status pergerakan kargo, serta lacak nomor resi pengiriman Anda secara real-time.
            </p>
        </div>

        <a href="{{ route('dashboard.customer.orders.create') }}"
           class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white text-xs sm:text-sm font-semibold rounded-xl shadow-xs transition-colors cursor-pointer">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span>Buat Pengajuan Pengiriman Baru</span>
        </a>
    </div>

    <!-- Alert Notifikasi -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm flex items-start gap-2.5 shadow-2xs">
            <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5"></i>
            <div>
                <p class="font-semibold text-emerald-900">Pengajuan Berhasil</p>
                <p class="text-emerald-700 mt-0.5">{{ session('success') }}</p>
            </div>
        </div>
    @endif

    <!-- KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Menunggu CS -->
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-slate-500">Menunggu Diproses CS</p>
                    <p class="text-2xl font-bold text-amber-600 mt-1 tabular-nums">{{ $pendingCount }}</p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i data-lucide="clock" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="text-[11px] text-slate-400 mt-2">Sedang ditinjau oleh Customer Service</p>
        </div>

        <!-- Perlu Revisi Pelanggan -->
        <div class="bg-white p-4 rounded-xl border {{ $revisionCount > 0 ? 'border-rose-300 bg-rose-50/30' : 'border-slate-200' }} shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-slate-500">Perlu Revisi Dokumen</p>
                    <p class="text-2xl font-bold {{ $revisionCount > 0 ? 'text-rose-600' : 'text-slate-700' }} mt-1 tabular-nums">{{ $revisionCount }}</p>
                </div>
                <div class="w-10 h-10 rounded-lg {{ $revisionCount > 0 ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-500' }} flex items-center justify-center">
                    <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="text-[11px] {{ $revisionCount > 0 ? 'text-rose-600 font-semibold' : 'text-slate-400' }} mt-2">
                {{ $revisionCount > 0 ? 'Catatan CS menunggu perbaikan' : 'Tidak ada revisi aktif' }}
            </p>
        </div>

        <!-- Diproses / Booking Dibuat -->
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-slate-500">Booking Dibuat / Resi Terbit</p>
                    <p class="text-2xl font-bold text-blue-600 mt-1 tabular-nums">{{ $processedCount }}</p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                    <i data-lucide="file-check" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="text-[11px] text-slate-400 mt-2">Nomor resi telah terbit & siap kirim</p>
        </div>

        <!-- Selesai / Terkirim -->
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-slate-500">Selesai / Terkirim</p>
                    <p class="text-2xl font-bold text-emerald-600 mt-1 tabular-nums">{{ $completedCount }}</p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i data-lucide="check-check" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="text-[11px] text-slate-400 mt-2">Kargo telah tiba di penerima</p>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <!-- Tabs Status -->
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 md:pb-0">
            <a href="{{ route('dashboard.customer', ['status' => 'all', 'search' => $search]) }}"
               class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors {{ $status === 'all' ? 'bg-blue-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Semua ({{ $totalCount }})
            </a>
            <a href="{{ route('dashboard.customer', ['status' => 'menunggu_cs', 'search' => $search]) }}"
               class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors flex items-center gap-1.5 {{ $status === 'menunggu_cs' ? 'bg-amber-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                <span>Menunggu CS</span>
                @if($pendingCount > 0)
                    <span class="px-1.5 py-0.2 text-[10px] rounded-full {{ $status === 'menunggu_cs' ? 'bg-white text-amber-700' : 'bg-amber-100 text-amber-800' }}">
                        {{ $pendingCount }}
                    </span>
                @endif
            </a>
            <a href="{{ route('dashboard.customer', ['status' => 'revision_needed', 'search' => $search]) }}"
               class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors flex items-center gap-1.5 {{ $status === 'revision_needed' ? 'bg-rose-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                <span>Perlu Revisi</span>
                @if($revisionCount > 0)
                    <span class="px-1.5 py-0.2 text-[10px] rounded-full {{ $status === 'revision_needed' ? 'bg-white text-rose-700' : 'bg-rose-100 text-rose-800' }}">
                        {{ $revisionCount }}
                    </span>
                @endif
            </a>
            <a href="{{ route('dashboard.customer', ['status' => 'diproses', 'search' => $search]) }}"
               class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors {{ $status === 'diproses' ? 'bg-blue-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Diproses CS ({{ $processedCount }})
            </a>
            <a href="{{ route('dashboard.customer', ['status' => 'selesai', 'search' => $search]) }}"
               class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors {{ $status === 'selesai' ? 'bg-emerald-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Selesai ({{ $completedCount }})
            </a>
        </div>

        <!-- Search Bar -->
        <form action="{{ route('dashboard.customer') }}" method="GET" class="flex items-center gap-2">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="relative w-full md:w-64">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </span>
                <input type="text" name="search" value="{{ $search }}"
                       placeholder="Cari No. PO / Resi / Penerima..."
                       class="w-full pl-9 pr-3.5 py-1.5 text-xs bg-slate-50 border border-slate-300 rounded-lg text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent">
            </div>
            <button type="submit" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-lg cursor-pointer">
                Cari
            </button>
            @if($search)
                <a href="{{ route('dashboard.customer', ['status' => $status]) }}" class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-medium rounded-lg">
                    Reset
                </a>
            @endif
        </form>
    </div>

    <!-- Tabel Daftar Pengajuan Pengiriman Pelanggan -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold uppercase tracking-wider text-[11px]">
                        <th class="py-3 px-4">Referensi Kesepakatan</th>
                        <th class="py-3 px-4">Tujuan / Penerima (Consignee)</th>
                        <th class="py-3 px-4">Tanggal Pengajuan</th>
                        <th class="py-3 px-4 text-center">Status CS & Booking</th>
                        <th class="py-3 px-4 text-center">Nomor Resi & Lacak</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($orders as $order)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200">PO</span>
                                        <span class="font-bold text-slate-900">{{ $order->nomor_po }}</span>
                                    </div>
                                    <p class="text-[11px] text-slate-500">Penawaran: <span class="font-medium text-slate-700">{{ $order->nomor_penawaran }}</span></p>
                                    @if($order->file_po || $order->file_penawaran)
                                        <div class="flex items-center gap-1.5 pt-0.5">
                                            @if($order->file_po)
                                                <a href="{{ asset('storage/' . $order->file_po) }}" target="_blank"
                                                   class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 transition-colors" title="Buka Berkas PO">
                                                    <i data-lucide="paperclip" class="w-3 h-3"></i> PO File
                                                </a>
                                            @endif
                                            @if($order->file_penawaran)
                                                <a href="{{ asset('storage/' . $order->file_penawaran) }}" target="_blank"
                                                   class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 transition-colors" title="Buka Berkas Penawaran">
                                                    <i data-lucide="file-text" class="w-3 h-3"></i> SPH File
                                                </a>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </td>

                            <td class="py-3.5 px-4">
                                <p class="font-bold text-slate-900">{{ $order->penerima_nama }}</p>
                                <p class="text-[11px] text-slate-500 mt-0.5">{{ $order->penerima_kota }}, {{ $order->penerima_provinsi }}</p>
                                <p class="text-[10px] text-slate-400 mt-0.5">PIC: {{ $order->penerima_pic ?? '-' }} ({{ $order->penerima_telepon }})</p>
                            </td>

                            <td class="py-3.5 px-4 text-slate-600">
                                <p class="font-medium">{{ $order->created_at->format('d M Y') }}</p>
                                <p class="text-[11px] text-slate-400">{{ $order->created_at->format('H:i') }} WIB</p>
                            </td>

                            <td class="py-3.5 px-4 text-center">
                                @if($order->status === 'menunggu_cs')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                        Menunggu CS
                                    </span>
                                @elseif($order->status === 'revision_needed')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200" title="{{ $order->cs_notes }}">
                                        <i data-lucide="alert-triangle" class="w-3.5 h-3.5 text-rose-600"></i>
                                        Perlu Revisi
                                    </span>
                                @elseif($order->shipment)
                                    @php
                                        $opStatus = $order->shipment->status;
                                        $badgeColor = match($opStatus) {
                                            'Booking' => 'bg-sky-50 text-sky-700 border-sky-200',
                                            'Muat di Asal' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                            'Dalam Perjalanan' => 'bg-blue-50 text-blue-700 border-blue-200',
                                            'Tiba di Tujuan' => 'bg-teal-50 text-teal-700 border-teal-200',
                                            'Selesai', 'Terkirim', 'Selesai / Terkirim' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                            default => 'bg-slate-50 text-slate-700 border-slate-200',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold border {{ $badgeColor }}">
                                        {{ $opStatus }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                        Sedang Diproses CS
                                    </span>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 text-center">
                                @if($order->shipment)
                                    <div class="space-y-1">
                                        <span class="font-mono font-bold text-slate-900 block text-xs">
                                            {{ $order->shipment->no_resi }}
                                        </span>
                                        <a href="{{ route('public.tracking', ['resi' => $order->shipment->no_resi]) }}" target="_blank"
                                           class="inline-flex items-center gap-1 text-[11px] text-blue-600 hover:text-blue-800 font-semibold hover:underline">
                                            <i data-lucide="map-pin" class="w-3 h-3"></i>
                                            <span>Lacak di Peta</span>
                                        </a>
                                    </div>
                                @else
                                    <span class="text-[11px] text-slate-400 italic">Belum terbit (Menunggu CS)</span>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 text-center">
                                <a href="{{ route('dashboard.customer.orders.show', $order->id) }}"
                                   class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-lg text-xs transition-colors">
                                    <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                    <span>Detail</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                <i data-lucide="inbox" class="w-8 h-8 mx-auto mb-2 text-slate-300"></i>
                                <p class="font-medium text-slate-600">Belum ada pengajuan pengiriman</p>
                                <p class="text-xs text-slate-400 mt-1">Gunakan tombol "Buat Pengajuan Pengiriman Baru" di atas untuk memulai.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($orders->hasPages())
            <div class="p-4 border-t border-slate-200">
                {{ $orders->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
