@extends('layouts.dashboard')

@section('title', 'Daftar Pengajuan Pengiriman')

@section('content')
<div class="space-y-6">

    <!-- Header & Action -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                <span>Pelanggan B2B</span>
                <span>/</span>
                <span class="text-slate-800 font-medium">Daftar Pengajuan</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Daftar Pengajuan Pengiriman</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Pantau seluruh pengajuan pengiriman Anda, status verifikasi CS, serta nomor resi yang telah terbit.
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

    <!-- Filter & Search Bar -->
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs flex flex-col md:flex-row md:items-center md:justify-between gap-3">
        <!-- Filter Tabs -->
        <div class="flex flex-wrap items-center gap-1.5">
            <a href="{{ route('dashboard.customer.orders.index', ['status' => 'all', 'search' => $search]) }}"
               class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors {{ $status === 'all' ? 'bg-slate-900 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Semua ({{ $totalCount }})
            </a>
            <a href="{{ route('dashboard.customer.orders.index', ['status' => 'menunggu_cs', 'search' => $search]) }}"
               class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors flex items-center gap-1.5 {{ $status === 'menunggu_cs' ? 'bg-amber-500 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                <span>Menunggu CS</span>
                @if($pendingCount > 0)
                    <span class="px-1.5 py-0.2 text-[10px] rounded-full {{ $status === 'menunggu_cs' ? 'bg-white text-amber-700' : 'bg-amber-100 text-amber-800' }}">
                        {{ $pendingCount }}
                    </span>
                @endif
            </a>
            <a href="{{ route('dashboard.customer.orders.index', ['status' => 'revision_needed', 'search' => $search]) }}"
               class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors flex items-center gap-1.5 {{ $status === 'revision_needed' ? 'bg-rose-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                <span>Perlu Revisi</span>
                @if($revisionCount > 0)
                    <span class="px-1.5 py-0.2 text-[10px] rounded-full {{ $status === 'revision_needed' ? 'bg-white text-rose-700' : 'bg-rose-100 text-rose-800' }}">
                        {{ $revisionCount }}
                    </span>
                @endif
            </a>
            <a href="{{ route('dashboard.customer.orders.index', ['status' => 'diproses', 'search' => $search]) }}"
               class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors {{ $status === 'diproses' ? 'bg-blue-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Diproses CS ({{ $processedCount }})
            </a>
            <a href="{{ route('dashboard.customer.orders.index', ['status' => 'selesai', 'search' => $search]) }}"
               class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors {{ $status === 'selesai' ? 'bg-emerald-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Selesai ({{ $completedCount }})
            </a>
        </div>

        <!-- Search Bar -->
        <form action="{{ route('dashboard.customer.orders.index') }}" method="GET" class="flex items-center gap-2">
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
                <a href="{{ route('dashboard.customer.orders.index', ['status' => $status]) }}" class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-medium rounded-lg">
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
                                <div class="font-semibold text-slate-900">{{ $order->nomor_penawaran ?: '-' }}</div>
                                @if($order->nomor_po)
                                    <div class="text-[11px] text-slate-500 mt-0.5">PO: {{ $order->nomor_po }}</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-slate-800">{{ $order->penerima_nama }}</div>
                                <div class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">{{ $order->penerima_kota ?? $order->penerima_alamat }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-slate-600">
                                {{ $order->created_at?->format('d M Y, H:i') }}
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if($order->status === 'menunggu_cs')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800">
                                        Menunggu CS
                                    </span>
                                @elseif($order->status === 'revision_needed')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-100 text-rose-800">
                                        Perlu Revisi
                                    </span>
                                @elseif(in_array($order->status, ['diproses', 'booking_dibuat']))
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-blue-100 text-blue-800">
                                        Diproses CS
                                    </span>
                                @elseif($order->status === 'selesai')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800">
                                        Selesai
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700">
                                        {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if($order->shipment && $order->shipment->no_resi)
                                    <div class="flex flex-col items-center gap-1">
                                        <span class="font-mono font-semibold text-slate-800 bg-slate-100 px-2 py-0.5 rounded">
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
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    <a href="{{ route('dashboard.customer.orders.show', $order->id) }}"
                                       class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-lg text-xs transition-colors">
                                        <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                        <span>Detail</span>
                                    </a>
                                    @if($order->status === 'menunggu_cs')
                                        <a href="{{ route('dashboard.customer.orders.edit', $order->id) }}"
                                           class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 font-semibold rounded-lg text-xs transition-colors">
                                            <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                            <span>Edit</span>
                                        </a>
                                    @endif
                                </div>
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
