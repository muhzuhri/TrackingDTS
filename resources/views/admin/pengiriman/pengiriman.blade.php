@extends('layouts.dashboard')

@section('title', 'Semua Pengiriman - Admin DTS')
@section('page_title', 'Master Pengiriman & Pengendalian Operasional')
@section('page_subtitle', 'Pembaruan 8 status operasional, kepatuhan pabean FTZ-03, riwayat checkpoint & upload POD')

@section('content')
<div class="space-y-6" x-data="{
    updateModalOpen: false,
    historyModalOpen: false,
    selectedShipment: null,
    status: 'In Transit',
    statusBeaCukai: 'Cleared / Approved',
    noSipdec: '',
    noIjinDishub: '',
    noSppb: '',
    statusPembayaran: 'Unpaid',
    lokasi: 'Pelabuhan Batu Ampar Batam',
    keterangan: '',
    podPenerima: '',
    openUpdateModal(shipment) {
        this.selectedShipment = shipment;
        this.status = shipment.status || 'In Transit';
        this.statusBeaCukai = shipment.status_bea_cukai || 'Pending';
        this.noSipdec = shipment.no_sipdec || '';
        this.noIjinDishub = shipment.no_ijin_dishub || '';
        this.noSppb = shipment.no_sppb || '';
        this.statusPembayaran = (shipment.payment && shipment.payment.status_pembayaran) ? shipment.payment.status_pembayaran : 'Unpaid';
        this.lokasi = shipment.kota_asal || 'Hub Batu Ampar Batam';
        this.keterangan = '';
        this.podPenerima = shipment.pod_penerima || '';
        this.updateModalOpen = true;
    },
    openHistoryModal(shipment) {
        this.selectedShipment = shipment;
        this.historyModalOpen = true;
    }
}">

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

    @if(session('warning'))
        <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 flex items-start gap-3 shadow-2xs">
            <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-600 shrink-0 mt-0.5"></i>
            <div>
                <p class="text-xs font-bold text-amber-900">Peringatan Operasional</p>
                <p class="text-xs text-amber-700 mt-0.5">{{ session('warning') }}</p>
            </div>
        </div>
    @endif

    <!-- Search & Filter Card -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
        <form method="GET" action="{{ route('dashboard.admin.shipments') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <!-- Search Keyword -->
            <div class="lg:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Cari Kargo / Kontainer</label>
                <div class="relative">
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="No. Resi, Kontainer, Pengirim, Penerima..."
                           class="w-full pl-8 pr-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-2.5 top-2.5"></i>
                </div>
            </div>

            <!-- Filter Status Operasional -->
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Status Operasional</label>
                <select name="status" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">
                    <option value="">Semua Status Operasional</option>
                    <option value="Booking" {{ request('status') == 'Booking' ? 'selected' : '' }}>Tahap 1: Booking</option>
                    <option value="Pick Up" {{ request('status') == 'Pick Up' ? 'selected' : '' }}>Tahap 2: Pick Up</option>
                    <option value="On Process" {{ request('status') == 'On Process' ? 'selected' : '' }}>Tahap 3: On Process</option>
                    <option value="Customs Clearance" {{ request('status') == 'Customs Clearance' ? 'selected' : '' }}>Tahap 4: Customs Clearance</option>
                    <option value="In Transit" {{ request('status') == 'In Transit' ? 'selected' : '' }}>Tahap 5: In Transit</option>
                    <option value="Berthing" {{ request('status') == 'Berthing' ? 'selected' : '' }}>Tahap 6: Berthing</option>
                    <option value="Delivery" {{ request('status') == 'Delivery' ? 'selected' : '' }}>Tahap 7: Delivery</option>
                    <option value="Delivered" {{ request('status') == 'Delivered' ? 'selected' : '' }}>Tahap 8: Delivered</option>
                </select>
            </div>

            <!-- Filter Status Bea Cukai -->
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Status Bea Cukai</label>
                <select name="status_bea_cukai" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">
                    <option value="">Semua Status Bea Cukai</option>
                    <option value="Pending" {{ request('status_bea_cukai') == 'Pending' ? 'selected' : '' }}>Pending</option>
                    <option value="In Inspection" {{ request('status_bea_cukai') == 'In Inspection' ? 'selected' : '' }}>In Inspection</option>
                    <option value="Cleared / Approved" {{ request('status_bea_cukai') == 'Cleared / Approved' ? 'selected' : '' }}>Cleared / Approved</option>
                    <option value="Rejected" {{ request('status_bea_cukai') == 'Rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 px-4 py-2 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-2xs flex items-center justify-center gap-1.5 transition-colors">
                    <i data-lucide="filter" class="w-3.5 h-3.5"></i>
                    Filter
                </button>
                <a href="{{ route('dashboard.admin.shipments') }}" class="px-3 py-2 text-xs font-semibold text-slate-600 hover:text-slate-900 border border-slate-200 rounded-lg transition-colors">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Master Table -->
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-2xs">
        <div class="p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-slate-900">Daftar Seluruh Pengiriman Kargo</h3>
                <p class="text-xs text-slate-500">Total {{ $shipments->total() }} kargo terdaftar dalam database operasional.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('dashboard.admin.documents') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-semibold transition-colors">
                    <i data-lucide="file-text" class="w-3.5 h-3.5 text-slate-500"></i>
                    Buka Dokumen & B/L
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th scope="col" class="py-3 px-4">No. Resi </th>
                        <th scope="col" class="py-3 px-4">Shipper & Konsinyee</th>
                        <th scope="col" class="py-3 px-4">Rute, Moda & Armada</th>
                        <th scope="col" class="py-3 px-4">Status Operasional</th>
                        <th scope="col" class="py-3 px-4">Bea Cukai FTZ</th>
                        <th scope="col" class="py-3 px-4">POD & BAST</th>
                        <th scope="col" class="py-3 px-4 text-center">Aksi Manajemen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse($shipments as $shipment)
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
                            <!-- No. Resi & Kargo -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="font-bold text-slate-900 tabular-nums">{{ $shipment->no_resi }}</span>
                                    
                                </div>
                                
                            </td>

                            <!-- Shipper & Konsinyee -->
                            <td class="py-3.5 px-4">
                                <p class="font-bold text-slate-800 truncate max-w-[170px]" title="{{ $shipment->pengirim_nama }}">
                                    {{ $shipment->pengirim_nama }}
                                </p>
                                <p class="text-[11px] text-slate-500 truncate max-w-[170px]" title="{{ $shipment->penerima_nama }}">
                                    &rarr; {{ $shipment->penerima_nama }}
                                </p>
                            </td>

                            <!-- Rute, Moda & Armada -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <p class="font-semibold text-slate-800">{{ $shipment->kota_asal }} &rarr; {{ $shipment->kota_tujuan }}</p>
                                
                                @if($shipment->etd || $shipment->eta)
                                    <p class="text-[10px] text-slate-500 font-mono mt-0.5">
                                        @if($shipment->etd) ETD: {{ \Carbon\Carbon::parse($shipment->etd)->format('d/m') }} @endif
                                        @if($shipment->eta) | ETA: {{ \Carbon\Carbon::parse($shipment->eta)->format('d/m') }} @endif
                                    </p>
                                @endif
                                
                            </td>

                            <!-- Status Operasional (8 Tahap) -->
                            <td class="py-3.5 px-4">
                                <div class="space-y-1.5 min-w-[170px] max-w-xs">
                                    <div class="flex items-center justify-between text-[11px]">
                                        <span class="font-semibold text-slate-800">{{ $shipment->status }}</span>
                                        <span class="text-slate-400 font-bold tabular-nums">Tahap {{ $stageNum }}/8</span>
                                    </div>
                                    <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden border border-slate-200">
                                        <div class="h-full bg-indigo-600 rounded-full" style="width: {{ $stagePercent }}%"></div>
                                    </div>
                                    <span class="text-[10px] text-slate-400 block truncate">
                                        {{ optional($shipment->trackingHistory->first() ?? $shipment->history->first())->lokasi ?? 'Hub Logistik Batam' }}
                                    </span>
                                </div>
                            </td>

                            <!-- Bea Cukai FTZ -->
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

                            <!-- POD & BAST -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($shipment->pod_foto)
                                    <a href="{{ asset('storage/' . $shipment->pod_foto) }}" target="_blank" class="inline-flex items-center gap-1 px-2 py-1 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 text-[10px] font-semibold">
                                        <i data-lucide="image" class="w-3 h-3"></i>
                                        Lihat BAST
                                    </a>
                                    <span class="block text-[10px] text-slate-400 mt-0.5">{{ $shipment->pod_penerima ?? 'Diterima' }}</span>
                                @elseif($shipment->status === 'Delivered')
                                    <span class="text-[10px] text-emerald-600 font-semibold flex items-center gap-1">
                                        <i data-lucide="check" class="w-3 h-3"></i> Selesai
                                    </span>
                                @else
                                    <span class="text-[10px] text-slate-400">Belum Sampai</span>
                                @endif
                            </td>

                            <!-- Aksi Manajemen (Ikon Responsif) -->
                            <td class="py-3.5 px-3 text-right whitespace-nowrap">
                                <script>window.dtsShipments = window.dtsShipments || {}; window.dtsShipments[{{ $shipment->id }}] = @json($shipment);</script>
                                <div class="inline-flex items-center justify-end gap-1 flex-wrap sm:flex-nowrap">
                                    <!-- Detail Informasi -->
                                    <button type="button"
                                            onclick="window.openDtsModal('detail', window.dtsShipments[{{ $shipment->id }}])"
                                            class="w-8 h-8 inline-flex items-center justify-center rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 border border-blue-200 transition-colors"
                                            title="Detail Informasi Lengkap"
                                            aria-label="Detail Informasi Lengkap">
                                        <i data-lucide="info" class="w-3.5 h-3.5"></i>
                                    </button>

                                    @if($shipment->changeRequests && $shipment->changeRequests->where('status', 'approved')->count() > 0)
                                        <!-- Riwayat Revisi -->
                                        <button type="button"
                                                onclick="window.openDtsModal('revisions', window.dtsShipments[{{ $shipment->id }}])"
                                                class="w-8 h-8 inline-flex items-center justify-center rounded-lg bg-purple-50 text-purple-700 hover:bg-purple-100 border border-purple-200 transition-colors"
                                                title="Riwayat Revisi & Arsip Dokumen"
                                                aria-label="Riwayat Revisi">
                                            <i data-lucide="files" class="w-3.5 h-3.5"></i>
                                        </button>
                                    @endif

                                    <!-- Riwayat Log Audit -->
                                    <button type="button"
                                            onclick="window.openDtsModal('log', window.dtsShipments[{{ $shipment->id }}])"
                                            class="w-8 h-8 inline-flex items-center justify-center rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 border border-slate-200 transition-colors"
                                            title="Riwayat Log Audit"
                                            aria-label="Riwayat Log Audit">
                                        <i data-lucide="clipboard-list" class="w-3.5 h-3.5"></i>
                                    </button>

                                    <!-- Tombol Update Status -->
                                    <button type="button"
                                            @click="openUpdateModal(window.dtsShipments[{{ $shipment->id }}])"
                                            class="w-8 h-8 inline-flex items-center justify-center rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border border-indigo-200 transition-colors shadow-2xs"
                                            title="Update Status Operasional & Bea Cukai"
                                            aria-label="Update Status Operasional">
                                        <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                    </button>

                                    <!-- Tombol Riwayat Tracking -->
                                    <button type="button"
                                            @click="openHistoryModal(window.dtsShipments[{{ $shipment->id }}])"
                                            class="w-8 h-8 inline-flex items-center justify-center rounded-lg bg-slate-50 text-slate-700 hover:bg-slate-100 border border-slate-200 transition-colors shadow-2xs"
                                            title="Riwayat Checkpoint Operasional"
                                            aria-label="Riwayat Checkpoint">
                                        <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                                    </button>

                                    <!-- Tombol Rollback Status -->
                                    @if($shipment->trackingHistory->count() > 1)
                                        <form action="{{ route('dashboard.admin.shipments.rollback', $shipment->id) }}"
                                              method="POST"
                                              onsubmit="return confirm('Apakah Anda yakin ingin me-rollback status resi {{ $shipment->no_resi }} ke tahap sebelumnya?');"
                                              class="inline">
                                            @csrf
                                            <button type="submit"
                                                    class="w-8 h-8 inline-flex items-center justify-center rounded-lg bg-amber-50 text-amber-700 hover:bg-amber-100 border border-amber-200 transition-colors shadow-2xs"
                                                    title="Rollback ke Status Sebelumnya"
                                                    aria-label="Rollback Status">
                                                <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400">
                                <i data-lucide="inbox" class="w-10 h-10 mx-auto mb-2 text-slate-300"></i>
                                Tidak ditemukan data pengiriman yang cocok dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($shipments->hasPages())
            <div class="p-4 border-t border-slate-200">
                {{ $shipments->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Update Status Operasional & Bea Cukai (Alpine.js) -->
    <div x-show="updateModalOpen"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="updateModalOpen = false"
             class="bg-white rounded-xl border border-slate-200 shadow-xl max-w-lg w-full p-6 space-y-4">

            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Update Status Operasional & Bea Cukai</h3>
                    <p class="text-xs text-slate-500" x-text="'No. Resi: ' + (selectedShipment ? selectedShipment.no_resi : '')"></p>
                </div>
                <button type="button" @click="updateModalOpen = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form :action="'{{ url('dashboard/admin/shipments') }}/' + (selectedShipment ? selectedShipment.id : '') + '/status'"
                  method="POST"
                  enctype="multipart/form-data"
                  class="space-y-4">
                @csrf
                @method('PUT')

                <!-- Status Operasional (Dinamis sesuai Rute & Titik Transit / Legs) -->
                <div x-data="{
                        openStatus: false,
                        selectedStepIdx: null,
                        get statusOptions() {
                            if (selectedShipment && Array.isArray(selectedShipment.legs) && selectedShipment.legs.length > 0) {
                                const asalUtama = selectedShipment.kota_asal || 'Asal';
                                const tujuanUtama = selectedShipment.kota_tujuan || 'Tujuan';
                                const opts = [
                                    { value: 'Booking', legId: null, legStatus: null, label: '1. Paket sedang di-booking / dikemas di ' + asalUtama },
                                    { value: 'Pick Up', legId: null, legStatus: null, label: '2. Paket sedang di-pick up (menunggu diambil kurir) di ' + asalUtama }
                                ];
                                selectedShipment.legs.forEach((leg, idx, arr) => {
                                    const asal = idx === 0 ? asalUtama : (leg.origin_name || asalUtama);
                                    const tujuan = idx === arr.length - 1 ? tujuanUtama : (leg.destination_name || tujuanUtama);
                                    opts.push({
                                        value: 'In Transit',
                                        legId: leg.id,
                                        legStatus: 'in_transit',
                                        label: (idx * 2 + 3) + '. Paket sedang dikirimkan dari ' + asal + ' ke ' + tujuan + (leg.moda ? ' (' + leg.moda + ')' : '')
                                    });
                                    opts.push({
                                        value: idx === arr.length - 1 ? 'Delivered' : 'Berthing',
                                        legId: leg.id,
                                        legStatus: 'completed',
                                        label: (idx * 2 + 4) + '. ' + (idx === arr.length - 1 ? ('Paket sudah sampai & selesai diterima di ' + tujuan + ' (BAST)') : ('Paket sudah sampai di ' + tujuan + ' dan sedang diproses'))
                                    });
                                });
                                return opts;
                            }
                            return [
                                { value: 'Booking', legId: null, legStatus: null, label: 'Tahap 1: Booking (Booking & Pemuatan Gudang)' },
                                { value: 'Pick Up', legId: null, legStatus: null, label: 'Tahap 2: Pick Up (Pengambilan Kargo / Pick Up)' },
                                { value: 'On Process', legId: null, legStatus: null, label: 'Tahap 3: On Process (Konsolidasi & Timbang Ukur)' },
                                { value: 'Customs Clearance', legId: null, legStatus: null, label: 'Tahap 4: Customs Clearance (Pemeriksaan Pabean BC Batam)' },
                                { value: 'In Transit', legId: null, legStatus: null, label: 'Tahap 5: In Transit (Pelayaran Laut / Penerbangan)' },
                                { value: 'Berthing', legId: null, legStatus: null, label: 'Tahap 6: Berthing (Sandar Pelabuhan / Bongkar Muat)' },
                                { value: 'Delivery', legId: null, legStatus: null, label: 'Tahap 7: Delivery (Pengiriman Last-Mile ke Alamat)' },
                                { value: 'Delivered', legId: null, legStatus: null, label: 'Tahap 8: Delivered (Selesai Diterima / BAST)' }
                            ];
                        },
                        get selectedOption() {
                            if (this.selectedStepIdx !== null && this.statusOptions[this.selectedStepIdx]) {
                                return this.statusOptions[this.selectedStepIdx];
                            }
                            return this.statusOptions.find(o => o.value === status) || null;
                        },
                        get selectedLabel() {
                            return this.selectedOption ? this.selectedOption.label : (status || 'Pilih Status Operasional');
                        }
                    }" x-init="$watch('selectedShipment', () => { selectedStepIdx = null; })" class="relative">
                    <label class="block text-xs font-semibold text-slate-700 mb-1"
                           x-text="(selectedShipment && Array.isArray(selectedShipment.legs) && selectedShipment.legs.length > 0) ? 'Status Operasional (Sesuai Rute & Titik Transit)' : 'Status Operasional (8 Tahap Standar)'"></label>
                    <input type="hidden" name="status" :value="status" required>
                    <input type="hidden" name="active_leg_id" :value="selectedOption && selectedOption.legId ? selectedOption.legId : ''">
                    <input type="hidden" name="active_leg_status" :value="selectedOption && selectedOption.legStatus ? selectedOption.legStatus : ''">
                    <button type="button" @click="openStatus = !openStatus" @click.away="openStatus = false"
                            class="w-full flex items-center justify-between gap-2 px-3 py-2 text-xs text-left bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">
                        <span class="whitespace-normal break-words leading-relaxed" x-text="selectedLabel"></span>
                        <svg class="w-4 h-4 shrink-0 text-slate-400 transition-transform" :class="openStatus ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div x-show="openStatus" x-cloak
                         class="absolute z-50 mt-1 w-full max-h-60 overflow-y-auto bg-white border border-slate-200 rounded-lg shadow-lg py-1">
                        <template x-for="(opt, idx) in statusOptions" :key="idx">
                            <button type="button"
                                    @click="status = opt.value; selectedStepIdx = idx; openStatus = false"
                                    class="w-full text-left px-3 py-2 text-xs text-slate-700 whitespace-normal break-words leading-relaxed hover:bg-slate-100 transition-colors"
                                    :class="selectedStepIdx === idx ? 'font-semibold text-slate-900 bg-slate-50' : ''"
                                    x-text="opt.label"></button>
                        </template>
                    </div>
                </div>

                <!-- Status Bea Cukai -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status Kepabeanan (PPFTZ-03 Batam)</label>
                    <select name="status_bea_cukai" x-model="statusBeaCukai" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">
                        <option value="Pending">Pending (Draft Pengajuan)</option>
                        <option value="In Inspection">In Inspection (Pemeriksaan Dokumen / Fisik)</option>
                        <option value="Cleared / Approved">Cleared / Approved (Jalur Hijau / NPE Terbit)</option>
                        <option value="Rejected">Rejected (Perbaikan Dokumen / Hold)</option>
                    </select>
                </div>

                <!-- Nomor Dokumen Kepabeanan & Perizinan -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">No. Ship Deck</label>
                        <input type="text" name="no_sipdec" x-model="noSipdec" placeholder="Input No. Ship Deck..." class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">No. Ijin Surat Dishub</label>
                        <input type="text" name="no_ijin_dishub" x-model="noIjinDishub" placeholder="Input No. Ijin Dishub..." class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">No. SPPB</label>
                        <input type="text" name="no_sppb" x-model="noSppb" placeholder="Input No. SPPB..." class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">
                    </div>
                </div>

                <!-- Status Pembayaran -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status Pembayaran</label>
                    <select name="status_pembayaran" x-model="statusPembayaran" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">
                        <option value="Unpaid">Unpaid (Belum Lunas)</option>
                        <option value="Partial">Partial (DP / Cicilan)</option>
                        <option value="Paid">Paid (Lunas)</option>
                    </select>
                </div>

                <!-- Lokasi Checkpoint -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Lokasi Checkpoint Saat Ini</label>
                    <input type="text" name="lokasi" x-model="lokasi" required placeholder="Contoh: Pelabuhan Batu Ampar Batam / Bandara CGK" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">
                </div>

                <!-- Catatan Riwayat Operasional -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan / Keterangan Operasional</label>
                    <textarea name="keterangan" x-model="keterangan" rows="2" placeholder="Catatan kapal, nomor manifest, atau instruksi bongkar muat..." class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600"></textarea>
                </div>

                <!-- Kondisional Delivered: Nama Penerima & Foto POD -->
                <div x-show="status === 'Delivered'" x-cloak class="p-3 bg-slate-50 border border-slate-200 rounded-lg space-y-3">
                    <p class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                        <i data-lucide="camera" class="w-4 h-4 text-indigo-600"></i>
                        Bukti Serah Terima Kargo (POD)
                    </p>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Nama Penerima / Konsinyee</label>
                        <input type="text" name="pod_penerima" x-model="podPenerima" placeholder="Nama lengkap penerima..." class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-md">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Upload Foto Surat Jalan Tanda Tangan / BAST</label>
                        <input type="file" name="pod_foto" accept="image/*" class="w-full text-xs text-slate-500 file:mr-2 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="updateModalOpen = false" class="px-3.5 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-800 border border-slate-200 rounded-lg">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-1.5 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-2xs">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Riwayat Checkpoint / History Timeline (Alpine.js) -->
    <div x-show="historyModalOpen"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="historyModalOpen = false"
             class="bg-white rounded-xl border border-slate-200 shadow-xl max-w-lg w-full p-6 space-y-4">

            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Riwayat Checkpoint Pengiriman</h3>
                    <p class="text-xs text-slate-500" x-text="'No. Resi: ' + (selectedShipment ? selectedShipment.no_resi : '')"></p>
                </div>
                <button type="button" @click="historyModalOpen = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <!-- Timeline List -->
            <div class="max-h-96 overflow-y-auto pr-2 space-y-3">
                <template x-if="selectedShipment && selectedShipment.history && selectedShipment.history.length > 0">
                    <div class="relative pl-6 space-y-4 before:absolute before:left-2 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200">
                        <template x-for="(item, index) in selectedShipment.history" :key="item.id || index">
                            <div class="relative">
                                <div class="absolute -left-6 top-1 w-3.5 h-3.5 rounded-full border-2 border-white"
                                     :class="index === 0 ? 'bg-indigo-600 ring-2 ring-indigo-200' : 'bg-slate-300'"></div>
                                <div>
                                    <div class="flex items-center justify-between">
                                        <p class="text-xs font-bold text-slate-900" x-text="item.status"></p>
                                        <span class="text-[10px] text-slate-400 font-mono" x-text="new Date(item.created_at).toLocaleString('id-ID')"></span>
                                    </div>
                                    <p class="text-xs text-indigo-600 font-semibold mt-0.5" x-text="item.lokasi"></p>
                                    <p class="text-xs text-slate-600 mt-1" x-text="item.keterangan"></p>
                                    <p class="text-[10px] text-slate-400 mt-1" x-text="'Petugas: ' + (item.petugas || 'Admin DTS')"></p>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>
                <template x-if="!selectedShipment || !selectedShipment.history || selectedShipment.history.length === 0">
                    <p class="text-xs text-slate-400 text-center py-4">Belum ada riwayat checkpoint tercatat.</p>
                </template>
            </div>

            <div class="pt-3 border-t border-slate-200 flex justify-end">
                <button type="button" @click="historyModalOpen = false" class="px-4 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900 border border-slate-200 rounded-lg">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    @include('partials.modal-pengiriman')

</div>
@endsection
