@extends('layouts.dashboard')

@section('title', 'Data Semua Pengiriman - CS DTS')
@section('page_title', 'Data Pengiriman Logistik')
@section('page_subtitle', 'Arsip lengkap pengiriman, status pembayaran, cetak dokumen & manajemen kargo')

@section('content')
<div class="space-y-6" x-data="csPengirimanPage()">

    <!-- Top Action Bar & Filter -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Filter & Arsip Data Kargo</h2>
                <p class="text-xs text-slate-500">Semua data kargo yang telah disimpan terkunci demi integritas kepabeanan & logistik.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('dashboard.cs.change-requests') }}" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-slate-700 bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-xl transition-colors">
                    <i data-lucide="git-pull-request" class="w-3.5 h-3.5 text-amber-600"></i>
                    <span>Status Pengajuan Saya</span>
                </a>
                <a href="{{ route('dashboard.cs.booking.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-sm transition-colors">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Booking Baru</span>
                </a>
            </div>
        </div>

        <!-- Filter Form -->
        <form action="{{ route('dashboard.cs.shipments') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
            <!-- Search Text -->
            <div class="sm:col-span-7 relative">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </span>
                <input type="text" 
                       name="q" 
                       value="{{ request('q') }}" 
                       placeholder="Cari No. Resi, Pengirim, Penerima, Tujuan, atau No. Kontainer..." 
                       class="w-full pl-9 pr-3.5 py-2 text-xs bg-slate-50 border border-slate-300 rounded-xl text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-600">
            </div>

            <!-- Status Dropdown -->
            <div class="sm:col-span-3">
                <select name="status" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-300 rounded-xl text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                    <option value="All" {{ request('status') === 'All' ? 'selected' : '' }}>Semua Status Kargo</option>
                    <option value="Booking" {{ request('status') === 'Booking' ? 'selected' : '' }}>Booking Baru</option>
                    <option value="Diproses" {{ request('status') === 'Diproses' ? 'selected' : '' }}>Diproses Gudang</option>
                    <option value="Dalam Perjalanan" {{ request('status') === 'Dalam Perjalanan' ? 'selected' : '' }}>Dalam Perjalanan</option>
                    <option value="Terkirim" {{ request('status') === 'Terkirim' ? 'selected' : '' }}>Terkirim (Delivered)</option>
                </select>
            </div>

            <!-- Submit Filter Button -->
            <div class="sm:col-span-2 flex items-center gap-2">
                <button type="submit" class="w-full py-2 px-3 text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-300 rounded-xl transition-colors">
                    Filter Data
                </button>
                @if(request('q') || request('status'))
                    <a href="{{ route('dashboard.cs.shipments') }}" title="Reset Filter" class="p-2 text-slate-400 hover:text-slate-600 bg-white border border-slate-200 rounded-xl">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Tabel Pengiriman Lengkap -->
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-800 font-bold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="py-3 px-3">No. Resi</th>
                        <th class="py-3 px-3">Pengirim & Penerima</th>
                        <th class="py-3 px-3">Rute & Moda</th>
                        <th class="py-3 px-3">Koli / Berat</th>
                        <th class="py-3 px-3">Biaya Tarif</th>
                        <th class="py-3 px-3">Status Pengiriman</th>
                        <th class="py-3 px-3">Bayar</th>
                        <th class="py-3 px-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse($shipments as $item)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <!-- No. Resi -->
                            <td class="py-3 px-3 whitespace-nowrap">
                                <a href="{{ route('dashboard.cs.tracking', ['resi' => $item->no_resi]) }}" class="font-extrabold text-blue-700 hover:underline tabular-nums">
                                    {{ $item->no_resi }}
                                </a>
                                <span class="block text-[10px] text-slate-400 mt-0.5">
                                    {{ $item->created_at->format('d M Y') }}
                                </span>
                            </td>

                            <!-- Pengirim & Penerima -->
                            <td class="py-3 px-3 max-w-[165px]">
                                <p class="font-bold text-slate-900 truncate" title="{{ $item->pengirim_nama }}">{{ $item->pengirim_nama }}</p>
                                <p class="text-[11px] text-slate-500 truncate flex items-center gap-1" title="{{ $item->penerima_nama }}">
                                    <i data-lucide="arrow-right" class="w-2.5 h-2.5 text-slate-400 shrink-0"></i>
                                    <span class="truncate">{{ $item->penerima_nama }}</span>
                                </p>
                            </td>

                            <!-- Rute & Moda -->
                            <td class="py-3 px-3 whitespace-nowrap">
                                <p class="font-semibold text-slate-800">{{ $item->kota_asal }} &rarr; <span class="font-bold text-blue-700">{{ $item->kota_tujuan }}</span></p>
                                <p class="text-[10px] text-slate-500 truncate max-w-[170px]" title="{{ $item->moda_layanan }}">{{ $item->moda_layanan }}</p>
                                
                            </td>

                            <!-- Koli & Berat -->
                            <td class="py-3 px-3 whitespace-nowrap font-bold text-slate-800 tabular-nums">
                                {{ rtrim(rtrim(number_format($item->total_berat, 2, ',', '.'), '0'), ',') }} Kg
                                <span class="block text-[10px] text-slate-400 font-normal">{{ $item->total_pcs }} Pcs ({{ $item->total_volume }} m³)</span>
                            </td>

                            <!-- Tarif -->
                            <td class="py-3 px-3 whitespace-nowrap font-extrabold text-slate-900 tabular-nums">
                                Rp {{ number_format($item->total_tarif, 0, ',', '.') }}
                            </td>

                            <!-- Status Pengiriman -->
                            <td class="py-3 px-3 whitespace-nowrap">
                                @php
                                    $stepLabel = $item->current_step_label ?? $item->status;
                                @endphp
                                @if(in_array($item->status, ['Terkirim', 'Delivered', 'Selesai Diterima'], true))
                                    <span title="{{ $stepLabel }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 max-w-[200px] whitespace-nowrap">
                                        <i data-lucide="check-circle" class="w-3 h-3 shrink-0"></i>
                                        <span class="truncate">{{ $stepLabel }}</span>
                                    </span>
                                @elseif(in_array($item->status, ['Dalam Perjalanan', 'In Transit', 'Berthing', 'Delivery'], true))
                                    <span title="{{ $stepLabel }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-sky-50 text-sky-700 border border-sky-200 max-w-[200px] whitespace-nowrap">
                                        <i data-lucide="truck" class="w-3 h-3 shrink-0"></i>
                                        <span class="truncate">{{ $stepLabel }}</span>
                                    </span>
                                @elseif(in_array($item->status, ['Diproses', 'On Process', 'Customs Clearance'], true))
                                    <span title="{{ $stepLabel }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 max-w-[200px] whitespace-nowrap">
                                        <i data-lucide="refresh-cw" class="w-3 h-3 shrink-0"></i>
                                        <span class="truncate">{{ $stepLabel }}</span>
                                    </span>
                                @else
                                    <span title="{{ $stepLabel }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 max-w-[200px] whitespace-nowrap">
                                        <i data-lucide="sparkles" class="w-3 h-3 shrink-0"></i>
                                        <span class="truncate">{{ $stepLabel }}</span>
                                    </span>
                                @endif
                            </td>

                            <!-- Bayar -->
                            <td class="py-3 px-3 whitespace-nowrap">
                                @if(optional($item->payment)->status_pembayaran === 'Paid')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Paid</span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Unpaid</span>
                                @endif
                            </td>

                            <!-- Tombol Aksi Ikon Responsif -->
                            <td class="py-3 px-3 whitespace-nowrap text-right">
                                <div class="inline-flex items-center justify-end gap-1 flex-wrap sm:flex-nowrap">
                                    <!-- Detail Informasi Lengkap -->
                                    <button type="button"
                                            @click="openDtsAction('detail', {{ $item->id }})"
                                            title="Detail Informasi Lengkap"
                                            aria-label="Detail Informasi Lengkap"
                                            class="w-8 h-8 inline-flex items-center justify-center rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 border border-blue-200 transition-colors">
                                        <i data-lucide="info" class="w-3.5 h-3.5"></i>
                                    </button>

                                    @if($item->changeRequests && $item->changeRequests->where('status', 'approved')->count() > 0)
                                        <!-- Riwayat Revisi (Dokumen Sebelumnya & Terbaru) -->
                                        <button type="button"
                                                @click="openDtsAction('revisions', {{ $item->id }})"
                                                title="Riwayat Revisi & Dokumen Sebelumnya"
                                                aria-label="Riwayat Revisi"
                                                class="w-8 h-8 inline-flex items-center justify-center rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border border-indigo-200 transition-colors">
                                            <i data-lucide="files" class="w-3.5 h-3.5"></i>
                                        </button>
                                    @endif

                                    <!-- Riwayat Log Audit Lengkap -->
                                    <button type="button"
                                            @click="openDtsAction('log', {{ $item->id }})"
                                            title="Riwayat Log Audit"
                                            aria-label="Riwayat Log Audit"
                                            class="w-8 h-8 inline-flex items-center justify-center rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 border border-slate-200 transition-colors">
                                        <i data-lucide="clipboard-list" class="w-3.5 h-3.5"></i>
                                    </button>

                                    <!-- Cetak Resi -->
                                    <a href="{{ route('print.resi', $item->id) }}" 
                                       target="_blank" 
                                       title="Cetak Surat Jalan / Resi"
                                       aria-label="Cetak Surat Jalan"
                                       class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-slate-600 hover:text-blue-600 hover:bg-slate-100 border border-slate-200 transition-colors">
                                        <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                                    </a>

                                    <!-- Cetak Invoice (Pending / Approved) -->
                                    @if($item->is_vendor)
                                        <a href="{{ route('print.invoice', $item->id) }}?bill_to={{ $item->invoice_bill_to === 'penerima' ? 'penerima' : 'pengirim' }}" 
                                           target="_blank" 
                                           title="Invoice Pengirim / Penerima"
                                           aria-label="Cetak Invoice Pengirim/Penerima"
                                           class="relative w-8 h-8 inline-flex items-center justify-center rounded-lg border transition-colors {{ ($item->invoice_status ?? 'approved') === 'approved' ? 'text-slate-600 hover:text-emerald-600 hover:bg-slate-100 border-slate-200' : 'text-amber-700 bg-amber-50 hover:bg-amber-100 border-amber-300' }}">
                                            <i data-lucide="{{ ($item->invoice_status ?? 'approved') === 'approved' ? 'file-text' : 'clock' }}" class="w-3.5 h-3.5"></i>
                                        </a>
                                        <a href="{{ route('print.invoice', $item->id) }}?bill_to=vendor" 
                                           target="_blank" 
                                           title="Invoice Khusus Vendor"
                                           aria-label="Cetak Invoice Vendor"
                                           class="relative w-8 h-8 inline-flex items-center justify-center rounded-lg border transition-colors {{ ($item->invoice_status ?? 'approved') === 'approved' ? 'text-indigo-600 bg-indigo-50 hover:bg-indigo-100 border-indigo-200' : 'text-amber-700 bg-amber-50 hover:bg-amber-100 border-amber-300' }}">
                                            <i data-lucide="building-2" class="w-3.5 h-3.5"></i>
                                        </a>
                                    @else
                                        <a href="{{ route('print.invoice', $item->id) }}" 
                                           target="_blank" 
                                           title="{{ ($item->invoice_status ?? 'approved') === 'approved' ? 'Cetak Commercial Invoice Resmi' : 'Invoice Pending: Menunggu Persetujuan Admin & Manager' }}"
                                           aria-label="Cetak Commercial Invoice"
                                           class="relative w-8 h-8 inline-flex items-center justify-center rounded-lg border transition-colors {{ ($item->invoice_status ?? 'approved') === 'approved' ? 'text-slate-600 hover:text-emerald-600 hover:bg-slate-100 border-slate-200' : 'text-amber-700 bg-amber-50 hover:bg-amber-100 border-amber-300' }}">
                                            <i data-lucide="{{ ($item->invoice_status ?? 'approved') === 'approved' ? 'file-text' : 'clock' }}" class="w-3.5 h-3.5"></i>
                                            @if(($item->invoice_status ?? 'approved') !== 'approved')
                                                <span class="absolute -top-1 -right-1 w-2 h-2 rounded-full bg-amber-500 ring-2 ring-white" title="Pending Approval"></span>
                                            @endif
                                        </a>
                                    @endif

                                    <!-- Cetak Lembar Kepabeanan BM, PPH, PPN (Hanya jika ada pajak kepabeanan) -->
                                    @if(($item->total_pajak ?? 0) > 0 || ($item->harga_bm ?? 0) > 0 || ($item->harga_pph ?? 0) > 0 || ($item->harga_ppn ?? 0) > 0)
                                        <a href="{{ route('print.customs', $item->id) }}" 
                                           target="_blank" 
                                           title="Cetak Lembar Kepabeanan (BM, PPH, PPN)"
                                           aria-label="Cetak Lembar Kepabeanan"
                                           class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-amber-700 hover:text-amber-900 bg-amber-50 hover:bg-amber-100 border border-amber-200 transition-colors">
                                            <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                                        </a>
                                    @endif

                                    <!-- Tombol Ajukan Perubahan (Workflow Berjenjang) -->
                                    <button type="button" 
                                            @click="openChangeModal({{ $item->id }})"
                                            title="Ajukan Perubahan Data / Pembatalan"
                                            aria-label="Ajukan Perubahan"
                                            class="w-8 h-8 inline-flex items-center justify-center rounded-lg bg-amber-50 text-amber-700 hover:bg-amber-100 border border-amber-200 transition-colors shadow-2xs">
                                        <i data-lucide="git-pull-request" class="w-3.5 h-3.5"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-slate-400">
                                <i data-lucide="inbox" class="w-8 h-8 mx-auto text-slate-300 mb-2"></i>
                                <p class="font-medium">Tidak ada data pengiriman yang cocok dengan filter Anda.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($shipments->hasPages())
            <div class="p-4 border-t border-slate-200 bg-slate-50/50">
                {{ $shipments->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Form Pengajuan Perubahan Data CS (Workflow 3-Level Approval) -->
    <div x-show="changeModalOpen" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 space-y-4 shadow-xl border border-slate-200"
             @click.outside="changeModalOpen = false">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                        <i data-lucide="git-pull-request" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Form Pengajuan Perubahan / Pembatalan</h3>
                        <p class="text-xs text-slate-500" x-text="'Resi: ' + (selectedShipment ? selectedShipment.no_resi : '')"></p>
                    </div>
                </div>
                <button type="button" @click="changeModalOpen = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <!-- Notice Informasi Kebijakan Integritas -->
            <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 space-y-1">
                <div class="flex items-center gap-1.5 font-bold">
                    <i data-lucide="lock" class="w-3.5 h-3.5 text-amber-700"></i>
                    <span>Sistem Kontrol Integritas Data (3-Level Workflow)</span>
                </div>
                <p class="text-[11px] text-amber-800 leading-relaxed">
                    Data kargo yang telah disimpan terkunci secara resmi. Pengajuan ini akan diteruskan ke <strong>Admin Operasional</strong> untuk penyusunan draft, kemudian diverifikasi dan dieksekusi setelah mendapat persetujuan final dari <strong>General Manager</strong>.
                </p>
            </div>

            <form :action="'{{ url('dashboard/cs/pengiriman') }}/' + (selectedShipment ? selectedShipment.id : '') + '/change-request'" 
                  method="POST" 
                  class="space-y-4">
                @csrf

                <!-- Jenis Pengajuan -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jenis Pengajuan *</label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="flex items-center gap-2.5 p-3 rounded-xl border cursor-pointer transition-all"
                               :class="requestType === 'update' ? 'bg-indigo-50/60 border-indigo-300 ring-2 ring-indigo-500/20' : 'bg-slate-50 border-slate-200 hover:bg-slate-100/50'">
                            <input type="radio" name="cs_request_type" value="update" x-model="requestType" class="text-indigo-600 focus:ring-indigo-500">
                            <div>
                                <span class="text-xs font-bold text-slate-900 block">Perubahan Data</span>
                                <span class="text-[10px] text-slate-500">Revisi berat, tarif, rute, dll</span>
                            </div>
                        </label>

                        <label class="flex items-center gap-2.5 p-3 rounded-xl border cursor-pointer transition-all"
                               :class="requestType === 'delete' ? 'bg-rose-50/60 border-rose-300 ring-2 ring-rose-500/20' : 'bg-slate-50 border-slate-200 hover:bg-slate-100/50'">
                            <input type="radio" name="cs_request_type" value="delete" x-model="requestType" class="text-rose-600 focus:ring-rose-500">
                            <div>
                                <span class="text-xs font-bold text-rose-900 block">Pembatalan Kargo</span>
                                <span class="text-[10px] text-rose-600">Batalkan / hapus booking</span>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Pesan / Rincian Perubahan -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Pesan Rincian Perubahan ke Admin *</label>
                    <textarea name="cs_message" 
                              rows="4" 
                              required 
                              x-model="csMessage"
                              placeholder="Tuliskan secara jelas data yang perlu diubah. Contoh: Mohon ubah berat barang dari 570 Kg menjadi 620 Kg dan revisi tarif menjadi Rp 15.000.000 sesuai PO pelanggan terbaru..." 
                              class="w-full px-3.5 py-2.5 text-xs bg-white border border-slate-300 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600 leading-relaxed"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="changeModalOpen = false" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-2xs flex items-center gap-1.5">
                        <i data-lucide="send" class="w-3.5 h-3.5"></i>
                        <span>Kirim ke Admin Operasional</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    @include('partials.modal-pengiriman')

</div>

@php
    $shipmentsRegistry = [];
    foreach ($shipments as $sh) {
        $shipmentsRegistry[$sh->id] = $sh;
    }
@endphp
<script type="application/json" id="cs-pengiriman-data">
    {!! json_encode($shipmentsRegistry, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!}
</script>
@endsection

@push('scripts')
    @vite('resources/js/cs/pengiriman/pengiriman.js')
@endpush
