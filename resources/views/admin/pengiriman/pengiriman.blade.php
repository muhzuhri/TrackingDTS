@extends('layouts.dashboard')

@section('title', 'Semua Pengiriman - Admin DTS')
@section('page_title', 'Master Pengiriman & Pengendalian Operasional')
@section('page_subtitle', 'Pembaruan 8 status operasional, kepatuhan pabean FTZ-03, riwayat checkpoint & upload POD')

@section('content')
<div class="space-y-6"
     @open-dts-modal.window="
        if ($event.detail.type === 'detail') openDetailModal($event.detail.shipment);
        if ($event.detail.type === 'revisions') openRevisionsModal($event.detail.shipment);
        if ($event.detail.type === 'log') openLogModal($event.detail.shipment);
     "
     x-data="{
    updateModalOpen: false,
    historyModalOpen: false,
    detailModalOpen: false,
    revisionsModalOpen: false,
    logModalOpen: false,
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
    },
    openDetailModal(shipment) {
        this.selectedShipment = shipment;
        this.detailModalOpen = true;
    },
    openRevisionsModal(shipment) {
        this.selectedShipment = shipment;
        this.revisionsModalOpen = true;
    },
    openLogModal(shipment) {
        this.selectedShipment = shipment;
        this.logModalOpen = true;
    }
}">

    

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
            </div>
            
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th scope="col" class="py-3 px-4">No. Resi </th>
                        <th scope="col" class="py-3 px-4">Shipper & Konsinyee</th>
                        <th scope="col" class="py-3 px-4">Rute Pengiriman</th>
                        <th scope="col" class="py-3 px-4">Status Operasional</th>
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

                            <!-- Status Operasional (Dinamis) -->
                            @php
                                $totalSteps = ($shipment->legs && $shipment->legs->count() > 0) ? ($shipment->legs->count() * 2 + 2) : 8;
                                $currentStep = $shipment->current_step ?? $stageNum;
                                $stepPercent = min(100, max(5, round(($currentStep / max(1, $totalSteps)) * 100)));
                                $rawLoc = optional($shipment->trackingHistory->first() ?? $shipment->history->first())->lokasi ?? ($shipment->kota_asal ?? 'Hub Logistik Batam');
                                $shortLoc = implode(', ', array_slice(array_filter(array_map('trim', explode(',', (string) $rawLoc))), 0, 2)) ?: $rawLoc;
                            @endphp
                            <td class="py-3.5 px-4">
                                <div class="space-y-1.5 min-w-[180px] max-w-xs">
                                    <div class="flex items-center justify-between gap-2 text-[11px]">
                                        <span class="font-semibold text-slate-800 whitespace-nowrap max-w-[200px] truncate" title="{{ $shipment->current_step_label ?? $shipment->status }}">{{ $shipment->current_step_label ?? $shipment->status }}</span>
                                        <span class="text-slate-500 font-bold tabular-nums shrink-0 bg-slate-100 px-1.5 py-0.5 rounded">Tahap {{ $currentStep }}/{{ $totalSteps }}</span>
                                    </div>
                                    <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden border border-slate-200">
                                        <div class="h-full bg-indigo-600 rounded-full" style="width: {{ $stepPercent }}%"></div>
                                    </div>
                                    
                                </div>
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
                            <td colspan="6" class="py-12 text-center text-slate-400">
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

    @include('admin.pengiriman.partials.modals')
</div>
@endsection
