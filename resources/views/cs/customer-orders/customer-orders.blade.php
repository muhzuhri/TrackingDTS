@extends('layouts.dashboard')

@section('title', 'Pengajuan Pengiriman dari Pelanggan')

@section('content')
<div class="space-y-6">

    <!-- Header & Breadcrumb -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                <span>Customer Service</span>
                <span>/</span>
                <span class="text-slate-800 font-medium">Pengajuan Pelanggan</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Daftar Pengajuan Pengiriman dari Pelanggan</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Pesanan yang diajukan oleh mitra/pelanggan via portal pelanggan. Klik "Proses ke Booking" untuk otomatis mengisi form booking kargo.
            </p>
        </div>
    </div>

    <!-- Alert Notifikasi -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm flex items-start gap-2.5 shadow-2xs">
            <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5"></i>
            <div>
                <p class="font-semibold text-emerald-900">Operasi Berhasil</p>
                <p class="text-emerald-700 mt-0.5">{{ session('success') }}</p>
            </div>
        </div>
    @endif

    <!-- Toolbar & Filter -->
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <!-- Tabs Status -->
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 md:pb-0">
            <a href="{{ route('dashboard.cs.customer-orders', ['status' => 'all', 'search' => $search]) }}"
               class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors {{ $status === 'all' ? 'bg-blue-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Semua ({{ $totalCount }})
            </a>
            <a href="{{ route('dashboard.cs.customer-orders', ['status' => 'menunggu_cs', 'search' => $search]) }}"
               class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors flex items-center gap-1.5 {{ $status === 'menunggu_cs' ? 'bg-amber-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                <span>Menunggu Diproses</span>
                @if($pendingCount > 0)
                    <span class="px-1.5 py-0.2 text-[10px] rounded-full {{ $status === 'menunggu_cs' ? 'bg-white text-amber-700' : 'bg-amber-100 text-amber-800' }}">
                        {{ $pendingCount }}
                    </span>
                @endif
            </a>
            <a href="{{ route('dashboard.cs.customer-orders', ['status' => 'booking_dibuat', 'search' => $search]) }}"
               class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors {{ $status === 'booking_dibuat' ? 'bg-emerald-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Booking Telah Dibuat
            </a>
        </div>

        <!-- Search Bar -->
        <form action="{{ route('dashboard.cs.customer-orders') }}" method="GET" class="flex items-center gap-2">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="relative w-full md:w-64">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </span>
                <input type="text" name="search" value="{{ $search }}"
                       placeholder="Cari PO / Penawaran / Pelanggan..."
                       class="w-full pl-9 pr-3.5 py-1.5 text-xs bg-slate-50 border border-slate-300 rounded-lg text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent">
            </div>
            <button type="submit" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-lg cursor-pointer">
                Cari
            </button>
            @if($search)
                <a href="{{ route('dashboard.cs.customer-orders', ['status' => $status]) }}" class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-medium rounded-lg">
                    Reset
                </a>
            @endif
        </form>
    </div>

    <!-- Tabel Data Pengajuan Pelanggan -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold uppercase tracking-wider text-[11px]">
                        <th class="py-3 px-4">Referensi Penawaran & PO</th>
                        <th class="py-3 px-4">Nama Pelanggan (Pemohon)</th>
                        <th class="py-3 px-4">Tujuan / Penerima (Consignee)</th>
                        <th class="py-3 px-4">Waktu Pengajuan</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-center">Aksi / Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($orders as $order)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="space-y-0.5">
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-[10px] font-bold px-1.5 py-0.2 rounded bg-blue-50 text-blue-700 border border-blue-200">PO</span>
                                        <span class="font-bold text-slate-900">{{ $order->nomor_po }}</span>
                                    </div>
                                    <p class="text-[11px] text-slate-500">Penawaran: <span class="font-medium text-slate-700">{{ $order->nomor_penawaran }}</span></p>
                                </div>
                            </td>

                            <td class="py-3.5 px-4">
                                <p class="font-bold text-slate-900">{{ $order->user->name ?? 'Mitra DTS' }}</p>
                                <p class="text-[11px] text-slate-500">{{ $order->user->email ?? '-' }}</p>
                            </td>

                            <td class="py-3.5 px-4">
                                <p class="font-bold text-slate-800">{{ $order->penerima_nama }}</p>
                                <p class="text-[11px] text-slate-500">{{ $order->penerima_kota }}, {{ $order->penerima_provinsi }}</p>
                                <p class="text-[10px] text-slate-400">Telp: {{ $order->penerima_telepon }}</p>
                            </td>

                            <td class="py-3.5 px-4 text-slate-600">
                                <p class="font-medium">{{ $order->created_at->format('d M Y') }}</p>
                                <p class="text-[11px] text-slate-400">{{ $order->created_at->format('H:i') }} WIB</p>
                            </td>

                            <td class="py-3.5 px-4 text-center">
                                @if($order->status === 'menunggu_cs')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                        Menunggu CS
                                    </span>
                                @elseif($order->shipment)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i data-lucide="check" class="w-3.5 h-3.5 text-emerald-600"></i>
                                        Resi: {{ $order->shipment->no_resi }}
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-slate-100 text-slate-700">
                                        {{ ucfirst($order->status) }}
                                    </span>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 text-center">
                                @if($order->status === 'menunggu_cs')
                                    <a href="{{ route('dashboard.cs.booking.create', ['from_order' => $order->id]) }}"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg text-xs shadow-2xs transition-colors cursor-pointer">
                                        <i data-lucide="plus-circle" class="w-3.5 h-3.5"></i>
                                        <span>Proses ke Booking</span>
                                    </a>
                                @elseif($order->shipment)
                                    <a href="{{ route('public.tracking', ['resi' => $order->shipment->no_resi]) }}" target="_blank"
                                       class="inline-flex items-center gap-1 px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-lg text-xs transition-colors">
                                        <i data-lucide="external-link" class="w-3 h-3"></i>
                                        <span>Lihat Resi</span>
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                <i data-lucide="inbox" class="w-8 h-8 mx-auto mb-2 text-slate-300"></i>
                                <p class="font-medium text-slate-600">Tidak ada pengajuan pengiriman dari pelanggan</p>
                                <p class="text-xs text-slate-400 mt-1">Pengajuan baru yang dibuat oleh akun pelanggan akan muncul di sini.</p>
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
