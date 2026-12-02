@extends('layouts.dashboard')

@section('title', 'Pengajuan Pengiriman dari Pelanggan')

@section('content')
<div class="space-y-6" x-data="{
    showRevisionModal: false,
    revisionOrderId: null,
    revisionPoNumber: '',
    revisionNotes: '',
    showDetailModal: false,
    detailOrder: null,
    openRevisionModal(id, po) {
        this.revisionOrderId = id;
        this.revisionPoNumber = po;
        this.revisionNotes = '';
        this.showRevisionModal = true;
    },
    openDetailModal(orderData) {
        this.detailOrder = orderData;
        this.showDetailModal = true;
    }
}">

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
                                <div class="space-y-1">
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-[10px] font-bold px-1.5 py-0.2 rounded bg-blue-50 text-blue-700 border border-blue-200">PO</span>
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
                                <p class="font-bold text-slate-900">{{ $order->user->name ?? 'Mitra DTS' }}</p>
                                <p class="text-[11px] text-slate-500">{{ $order->user->email ?? '-' }}</p>
                            </td>

                            <td class="py-3.5 px-4">
                                <p class="font-bold text-slate-800">{{ $order->penerima_nama }}</p>
                                <p class="text-[11px] text-slate-500">{{ $order->penerima_kota }}, {{ $order->penerima_provinsi }}</p>
                            </td>

                            <td class="py-3.5 px-4 text-slate-600">
                                <p class="font-medium">{{ $order->created_at->format('d M Y') }}</p>
                            </td>

                            <td class="py-3.5 px-4 text-center">
                                @if($order->status === 'menunggu_cs')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                        Menunggu CS
                                    </span>
                                @elseif($order->status === 'revision_needed')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200" title="{{ $order->cs_notes }}">
                                        <i data-lucide="alert-triangle" class="w-3 h-3 text-rose-600"></i>
                                        Perlu Revisi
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
                                @php
                                    $orderJson = [
                                        'id' => $order->id,
                                        'nomor_po' => $order->nomor_po,
                                        'nomor_penawaran' => $order->nomor_penawaran,
                                        'status' => $order->status,
                                        'cs_notes' => $order->cs_notes,
                                        'user_name' => $order->user->name ?? 'Mitra DTS',
                                        'user_email' => $order->user->email ?? '-',
                                        'penerima_nama' => $order->penerima_nama,
                                        'penerima_pic' => $order->penerima_pic,
                                        'penerima_telepon' => $order->penerima_telepon,
                                        'penerima_alamat' => $order->penerima_alamat,
                                        'penerima_provinsi' => $order->penerima_provinsi,
                                        'penerima_kota' => $order->penerima_kota,
                                        'penerima_kecamatan' => $order->penerima_kecamatan,
                                        'penerima_kelurahan' => $order->penerima_kelurahan,
                                        'penerima_kode_pos' => $order->penerima_kode_pos,
                                        'penerima_lat' => $order->penerima_lat,
                                        'penerima_lng' => $order->penerima_lng,
                                        'catatan' => $order->catatan,
                                        'created_at' => $order->created_at->format('d M Y, H:i') . ' WIB',
                                        'file_po' => $order->file_po ? asset('storage/' . $order->file_po) : null,
                                        'file_penawaran' => $order->file_penawaran ? asset('storage/' . $order->file_penawaran) : null,
                                        'resi' => $order->shipment?->no_resi,
                                        'shipment_status' => $order->shipment?->status,
                                    ];
                                @endphp

                                <div class="flex items-center justify-center gap-1.5 flex-wrap">
                                    <!-- Tombol Lihat Informasi Detail -->
                                    <button type="button" @click='openDetailModal(@json($orderJson))'
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-800 font-semibold rounded-lg text-xs transition-colors cursor-pointer" title="Lihat Informasi Detail Pengajuan">
                                        <i data-lucide="eye" class="w-3.5 h-3.5 text-slate-600"></i>
                                        <span>Detail</span>
                                    </button>

                                    @if(in_array($order->status, ['menunggu_cs', 'revision_needed']))
                                        <a href="{{ route('dashboard.cs.booking.create', ['from_order' => $order->id]) }}"
                                           class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg text-xs shadow-2xs transition-colors cursor-pointer" title="Proses ke Booking">
                                            <i data-lucide="plus-circle" class="w-3.5 h-3.5"></i>
                                            <span>Proses Booking</span>
                                        </a>
                                        <button type="button" @click="openRevisionModal({{ $order->id }}, '{{ addslashes($order->nomor_po) }}')"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 font-semibold rounded-lg text-xs transition-colors cursor-pointer" title="Minta Revisi Dokumen/Data ke Pelanggan">
                                            <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                            <span>Minta Revisi</span>
                                        </button>
                                    @elseif($order->shipment)
                                        <a href="{{ route('public.tracking', ['resi' => $order->shipment->no_resi]) }}" target="_blank"
                                           class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 font-semibold rounded-lg text-xs transition-colors">
                                            <i data-lucide="external-link" class="w-3 h-3"></i>
                                            <span>Lihat Resi</span>
                                        </a>
                                    @endif
                                </div>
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

    <!-- Modal Minta Revisi Dokumen/Data ke Pelanggan -->
    <div x-show="showRevisionModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.outside="showRevisionModal = false"
             class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div class="flex items-center gap-2 text-rose-600">
                    <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                    <h3 class="text-sm font-bold text-slate-900">Minta Revisi Pengajuan Pelanggan</h3>
                </div>
                <button type="button" @click="showRevisionModal = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <p class="text-xs text-slate-600">
                Kirim catatan instruksi perbaikan kepada pelanggan untuk pesanan PO <strong class="text-slate-900" x-text="revisionPoNumber"></strong>. Status pengajuan akan berubah menjadi <span class="font-bold text-rose-600">Perlu Revisi</span> dan pelanggan dapat langsung mengedit formulirnya.
            </p>

            <form :action="'{{ url('dashboard/cs/customer-orders') }}/' + revisionOrderId + '/request-revision'" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="cs_notes" class="block text-xs font-bold text-slate-700 mb-1">
                        Catatan & Alasan Revisi untuk Pelanggan <span class="text-rose-500">*</span>
                    </label>
                    <textarea id="cs_notes" name="cs_notes" rows="3" required x-model="revisionNotes"
                              placeholder="Contoh: Berkas Dokumen PO buram, mohon upload ulang file PDF resmi yang bertanda tangan dan stempel..."
                              class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-rose-500"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="showRevisionModal = false"
                            class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition-colors">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-4 py-2 bg-rose-600 hover:bg-rose-700 active:bg-rose-800 text-white text-xs font-bold rounded-lg shadow-xs transition-colors flex items-center gap-1.5">
                        <i data-lucide="send" class="w-4 h-4"></i>
                        <span>Kirim Permintaan Revisi</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Informasi Detail Pengajuan Pelanggan -->
    <div x-show="showDetailModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.outside="showDetailModal = false"
             class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl border border-slate-200 space-y-5 max-h-[90vh] overflow-y-auto">
            
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center">
                        <i data-lucide="file-text" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Detail Informasi Pengajuan Pelanggan</h3>
                        <p class="text-[11px] text-slate-500">Nomor PO: <strong class="text-slate-800" x-text="detailOrder?.nomor_po"></strong> | Diajukan pada: <span x-text="detailOrder?.created_at"></span></p>
                    </div>
                </div>
                <button type="button" @click="showDetailModal = false" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <!-- Catatan Revisi jika ada -->
            <template x-if="detailOrder?.cs_notes">
                <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs space-y-1">
                    <span class="font-bold flex items-center gap-1.5 text-amber-800">
                        <i data-lucide="alert-triangle" class="w-4 h-4"></i> Catatan Revisi CS untuk Pelanggan:
                    </span>
                    <p class="pl-5 text-amber-950 font-medium" x-text="detailOrder.cs_notes"></p>
                </div>
            </template>

            <!-- 1. Referensi Dokumen & Perusahaan Pemohon -->
            <div class="space-y-2">
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400">1. Data Pemohon &amp; Referensi Dokumen</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs bg-slate-50 p-4 rounded-xl border border-slate-200">
                    <div>
                        <span class="text-slate-400 block text-[11px]">Nama Perusahaan Pelanggan:</span>
                        <strong class="text-slate-800 font-bold" x-text="detailOrder?.user_name"></strong>
                        <span class="text-[11px] text-slate-500 block" x-text="detailOrder?.user_email"></span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Nomor Penawaran DTS:</span>
                        <strong class="text-slate-800 font-mono" x-text="detailOrder?.nomor_penawaran"></strong>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Berkas Dokumen PO:</span>
                        <template x-if="detailOrder?.file_po">
                            <a :href="detailOrder.file_po" target="_blank" class="inline-flex items-center gap-1 text-emerald-700 font-bold underline hover:text-emerald-800 pt-0.5">
                                <i data-lucide="paperclip" class="w-3.5 h-3.5"></i> Buka File PO (PDF/Foto)
                            </a>
                        </template>
                        <template x-if="!detailOrder?.file_po">
                            <span class="text-slate-400 italic">Tidak dilampirkan</span>
                        </template>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Berkas Dokumen Penawaran:</span>
                        <template x-if="detailOrder?.file_penawaran">
                            <a :href="detailOrder.file_penawaran" target="_blank" class="inline-flex items-center gap-1 text-blue-700 font-bold underline hover:text-blue-800 pt-0.5">
                                <i data-lucide="file-text" class="w-3.5 h-3.5"></i> Buka File Penawaran
                            </a>
                        </template>
                        <template x-if="!detailOrder?.file_penawaran">
                            <span class="text-slate-400 italic">Tidak dilampirkan</span>
                        </template>
                    </div>
                </div>
            </div>

            <!-- 2. Data Konsinyee / Penerima & Lokasi Tujuan -->
            <div class="space-y-2">
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400">2. Konsinyee &amp; Alamat Pengiriman Tujuan</h4>
                <div class="space-y-3 text-xs bg-slate-50 p-4 rounded-xl border border-slate-200">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <span class="text-slate-400 block text-[11px]">Nama Konsinyee:</span>
                            <strong class="text-slate-800 font-bold" x-text="detailOrder?.penerima_nama"></strong>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[11px]">PIC &amp; Kontak Telepon:</span>
                            <span class="text-slate-800 font-semibold" x-text="(detailOrder?.penerima_pic ? detailOrder?.penerima_pic + ' - ' : '') + detailOrder?.penerima_telepon"></span>
                        </div>
                    </div>

                    <div>
                        <span class="text-slate-400 block text-[11px]">Alamat Lengkap Tujuan:</span>
                        <p class="text-slate-800 leading-relaxed font-medium" x-text="detailOrder?.penerima_alamat"></p>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 pt-2 border-t border-slate-200">
                        <div>
                            <span class="text-slate-400 block text-[10px]">Provinsi:</span>
                            <span class="text-slate-700 font-bold" x-text="detailOrder?.penerima_provinsi"></span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[10px]">Kota / Kabupaten:</span>
                            <span class="text-slate-700 font-bold" x-text="detailOrder?.penerima_kota"></span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[10px]">Kecamatan:</span>
                            <span class="text-slate-700 font-semibold" x-text="detailOrder?.penerima_kecamatan"></span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[10px]">Kelurahan:</span>
                            <span class="text-slate-700" x-text="detailOrder?.penerima_kelurahan || '-'"></span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[10px]">Kode Pos:</span>
                            <span class="text-slate-700 font-mono" x-text="detailOrder?.penerima_kode_pos || '-'"></span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[10px]">Koordinat Peta:</span>
                            <span class="text-emerald-700 font-mono font-bold" x-text="detailOrder?.penerima_lat ? Number(detailOrder.penerima_lat).toFixed(4) + ', ' + Number(detailOrder.penerima_lng).toFixed(4) : '-'"></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Catatan Khusus -->
            <template x-if="detailOrder?.catatan">
                <div class="space-y-1">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400">3. Catatan Khusus Pengiriman</h4>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700 leading-relaxed" x-text="detailOrder?.catatan"></div>
                </div>
            </template>

            <!-- Aksi Bawah Modal -->
            <div class="flex items-center justify-between pt-3 border-t border-slate-100">
                <span class="text-xs text-slate-500">
                    Status: <strong class="text-slate-800" x-text="detailOrder?.status"></strong>
                </span>

                <div class="flex items-center gap-2">
                    <button type="button" @click="showDetailModal = false"
                            class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition-colors">
                        Tutup
                    </button>

                    <template x-if="detailOrder && (detailOrder.status === 'menunggu_cs' || detailOrder.status === 'revision_needed')">
                        <a :href="'{{ route('dashboard.cs.booking.create') }}?from_order=' + detailOrder.id"
                           class="px-4 py-2 bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white text-xs font-bold rounded-lg shadow-xs transition-colors flex items-center gap-1.5">
                            <i data-lucide="plus-circle" class="w-4 h-4"></i>
                            <span>Proses Booking Sekarang</span>
                        </a>
                    </template>
                </div>
            </div>

        </div>
    </div>

</div>
@endsection
