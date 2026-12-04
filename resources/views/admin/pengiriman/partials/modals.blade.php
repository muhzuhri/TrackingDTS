    <!-- Modal Update Status Operasional & Bea Cukai (Alpine.js) -->
    <div x-show="updateModalOpen"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="updateModalOpen = false"
             class="bg-white rounded-xl border border-slate-200 shadow-xl max-w-2xl w-full max-h-[90vh] flex flex-col overflow-hidden">

            <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4 shrink-0 bg-white">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Update Status Operasional &amp; Dokumen</h3>
                    <p class="text-xs text-slate-500" x-text="'No. Resi: ' + (selectedShipment ? selectedShipment.no_resi : '')"></p>
                </div>
                <button type="button" @click="updateModalOpen = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form :action="'{{ url('dashboard/admin/shipments') }}/' + (selectedShipment ? selectedShipment.id : '') + '/status'"
                  method="POST"
                  enctype="multipart/form-data"
                  class="p-6 space-y-4 overflow-y-auto flex-1">
                @csrf
                @method('PUT')

                <!-- Status Operasional (Dinamis sesuai Rute & Titik Transit / Legs) -->
                <div x-data="{
                        openStatus: false,
                        selectedStepIdx: null,
                        formatShortLocation(str) {
                            if (!str) return '-';
                            const clean = String(str).trim();
                            const parts = clean.split(',').map(p => p.trim()).filter(Boolean);
                            if (parts.length <= 2) return parts.join(', ');
                            return parts.slice(0, 2).join(', ');
                        },
                        get statusOptions() {
                            if (selectedShipment && Array.isArray(selectedShipment.legs) && selectedShipment.legs.length > 0) {
                                const asalUtama = selectedShipment.kota_asal || 'Asal';
                                const tujuanUtama = selectedShipment.kota_tujuan || 'Tujuan';
                                const shortAsalUtama = this.formatShortLocation(asalUtama);
                                const opts = [
                                    { value: 'Booking', legId: null, legStatus: null, location: asalUtama, origin: asalUtama, destination: asalUtama, moda: 'Gudang Asal', label: '1. Booking / Dikemas di ' + shortAsalUtama },
                                    { value: 'Pick Up', legId: null, legStatus: null, location: asalUtama, origin: asalUtama, destination: asalUtama, moda: 'Armada Pick Up', label: '2. Pick Up Kurir di ' + shortAsalUtama }
                                ];
                                selectedShipment.legs.forEach((leg, idx, arr) => {
                                    const asal = idx === 0 ? asalUtama : (leg.origin_name || asalUtama);
                                    const tujuan = idx === arr.length - 1 ? tujuanUtama : (leg.destination_name || tujuanUtama);
                                    const shortAsal = this.formatShortLocation(asal);
                                    const shortTujuan = this.formatShortLocation(tujuan);
                                    const moda = leg.moda || leg.transport_mode || selectedShipment.service_mode || '-';
                                    opts.push({
                                        value: 'In Transit',
                                        legId: leg.id,
                                        legStatus: 'in_transit',
                                        location: tujuan,
                                        origin: asal,
                                        destination: tujuan,
                                        moda: moda,
                                        label: (idx * 2 + 3) + '. Dikirim: ' + shortAsal + ' → ' + shortTujuan + (moda && moda !== '-' ? ' (' + moda + ')' : '')
                                    });
                                    opts.push({
                                        value: idx === arr.length - 1 ? 'Delivered' : 'Berthing',
                                        legId: leg.id,
                                        legStatus: 'completed',
                                        location: tujuan,
                                        origin: asal,
                                        destination: tujuan,
                                        moda: moda,
                                        label: (idx * 2 + 4) + '. ' + (idx === arr.length - 1 ? ('Selesai Diterima di ' + shortTujuan + ' (BAST)') : ('Sampai di Transit ' + shortTujuan))
                                    });
                                });
                                return opts;
                            }
                            return [
                                { value: 'Booking', legId: null, legStatus: null, location: '', label: 'Tahap 1: Booking (Booking & Pemuatan Gudang)' },
                                { value: 'Pick Up', legId: null, legStatus: null, location: '', label: 'Tahap 2: Pick Up (Pengambilan Kargo / Pick Up)' },
                                { value: 'On Process', legId: null, legStatus: null, location: '', label: 'Tahap 3: On Process (Konsolidasi & Timbang Ukur)' },
                                { value: 'Customs Clearance', legId: null, legStatus: null, location: '', label: 'Tahap 4: Customs Clearance (Pemeriksaan Pabean BC Batam)' },
                                { value: 'In Transit', legId: null, legStatus: null, location: '', label: 'Tahap 5: In Transit (Pelayaran Laut / Penerbangan)' },
                                { value: 'Berthing', legId: null, legStatus: null, location: '', label: 'Tahap 6: Berthing (Sandar Pelabuhan / Bongkar Muat)' },
                                { value: 'Delivery', legId: null, legStatus: null, location: '', label: 'Tahap 7: Delivery (Pengiriman Last-Mile ke Alamat)' },
                                { value: 'Delivered', legId: null, legStatus: null, location: '', label: 'Tahap 8: Delivered (Selesai Diterima / BAST)' }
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
                        },
                        get currentStepNumber() {
                            if (this.selectedStepIdx !== null) return this.selectedStepIdx + 1;
                            const idx = this.statusOptions.findIndex(o => o.value === status);
                            return idx >= 0 ? idx + 1 : 1;
                        }
                    }" x-init="$watch('selectedShipment', (val) => {
                        if (val && val.current_step && val.current_step >= 1) {
                            selectedStepIdx = val.current_step - 1;
                        } else {
                            selectedStepIdx = null;
                        }
                    })" class="relative">
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-semibold text-slate-700"
                               x-text="(selectedShipment && Array.isArray(selectedShipment.legs) && selectedShipment.legs.length > 0) ? 'Status Operasional (Sesuai Rute & Titik Transit)' : 'Status Operasional (8 Tahap Standar)'"></label>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200"
                              x-text="'Tahap ' + currentStepNumber + '/' + statusOptions.length"></span>
                    </div>
                    <input type="hidden" name="status" :value="status" required>
                    <input type="hidden" name="active_leg_id" :value="selectedOption && selectedOption.legId ? selectedOption.legId : ''">
                    <input type="hidden" name="active_leg_status" :value="selectedOption && selectedOption.legStatus ? selectedOption.legStatus : ''">
                    <input type="hidden" name="current_step" :value="currentStepNumber">
                    <input type="hidden" name="current_step_label" :value="selectedLabel">
                    <button type="button" @click="openStatus = !openStatus" @click.away="openStatus = false"
                            class="w-full flex items-center justify-between gap-2 px-3 py-2.5 text-xs text-left bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">
                        <span class="whitespace-normal break-words leading-relaxed" x-text="selectedLabel"></span>
                        <svg class="w-4 h-4 shrink-0 text-slate-400 transition-transform" :class="openStatus ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div x-show="openStatus" x-cloak
                         class="absolute z-50 mt-1 w-full max-h-60 overflow-y-auto bg-white border border-slate-200 rounded-lg shadow-lg py-1">
                        <template x-for="(opt, idx) in statusOptions" :key="idx">
                            <button type="button"
                                    @click="status = opt.value; selectedStepIdx = idx; if (opt.location) { lokasi = opt.location; } openStatus = false"
                                    class="w-full text-left px-3 py-2 text-xs text-slate-700 whitespace-normal break-words leading-relaxed hover:bg-slate-100 transition-colors flex items-start justify-between gap-2"
                                    :class="selectedStepIdx === idx ? 'font-semibold text-slate-900 bg-slate-50' : ''">
                                <span x-text="opt.label"></span>
                                <span x-show="selectedStepIdx === idx" class="text-[10px] font-bold text-indigo-600 shrink-0">Aktif</span>
                            </button>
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

    <!-- Modal Detail Informasi Lengkap -->
    <div x-show="detailModalOpen"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="detailModalOpen = false"
             class="bg-white rounded-xl border border-slate-200 shadow-xl max-w-xl w-full max-h-[90vh] flex flex-col overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4 shrink-0">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Detail Informasi Pengiriman</h3>
                    <p class="text-xs text-slate-500" x-text="'No. Resi: ' + (selectedShipment ? selectedShipment.no_resi : '')"></p>
                </div>
                <button type="button" @click="detailModalOpen = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="p-6 space-y-3 overflow-y-auto text-xs">
                <div class="grid grid-cols-2 gap-3 p-3 rounded-lg bg-slate-50 border border-slate-200">
                    <div>
                        <span class="text-[10px] font-semibold text-slate-400 uppercase block">Pengirim (Shipper)</span>
                        <span class="font-bold text-slate-800" x-text="selectedShipment ? (selectedShipment.pengirim_nama || '-') : '-'"></span>
                        <p class="text-[11px] text-slate-500 mt-0.5" x-text="selectedShipment ? (selectedShipment.kota_asal || '-') : '-'"></p>
                    </div>
                    <div>
                        <span class="text-[10px] font-semibold text-slate-400 uppercase block">Penerima (Consignee)</span>
                        <span class="font-bold text-slate-800" x-text="selectedShipment ? (selectedShipment.penerima_nama || '-') : '-'"></span>
                        <p class="text-[11px] text-slate-500 mt-0.5" x-text="selectedShipment ? (selectedShipment.kota_tujuan || '-') : '-'"></p>
                    </div>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100">
                        <span class="text-[10px] font-semibold text-slate-400 uppercase block">Moda Layanan</span>
                        <span class="font-semibold text-slate-800" x-text="selectedShipment ? (selectedShipment.moda_layanan || '-') : '-'"></span>
                    </div>
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100">
                        <span class="text-[10px] font-semibold text-slate-400 uppercase block">Armada / Kapal</span>
                        <span class="font-semibold text-slate-800" x-text="selectedShipment ? (selectedShipment.nama_kapal || '-') : '-'"></span>
                    </div>
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100">
                        <span class="text-[10px] font-semibold text-slate-400 uppercase block">Status Terkini</span>
                        <span class="font-semibold text-indigo-700" x-text="selectedShipment ? (selectedShipment.current_step_label || selectedShipment.status || '-') : '-'"></span>
                    </div>
                </div>
            </div>
            <div class="px-6 py-3 border-t border-slate-200 flex justify-end shrink-0">
                <button type="button" @click="detailModalOpen = false" class="px-4 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900 border border-slate-200 rounded-lg">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Riwayat Revisi -->
    <div x-show="revisionsModalOpen"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="revisionsModalOpen = false"
             class="bg-white rounded-xl border border-slate-200 shadow-xl max-w-lg w-full max-h-[90vh] flex flex-col overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4 shrink-0">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Riwayat Revisi &amp; Perubahan</h3>
                    <p class="text-xs text-slate-500" x-text="'No. Resi: ' + (selectedShipment ? selectedShipment.no_resi : '')"></p>
                </div>
                <button type="button" @click="revisionsModalOpen = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="p-6 overflow-y-auto space-y-3 text-xs">
                <template x-if="selectedShipment && selectedShipment.change_requests && selectedShipment.change_requests.length > 0">
                    <div class="space-y-2.5">
                        <template x-for="(rev, idx) in selectedShipment.change_requests" :key="rev.id || idx">
                            <div class="p-3 rounded-lg bg-purple-50/60 border border-purple-200">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-purple-900" x-text="rev.reason || 'Pengajuan Perubahan Data'"></span>
                                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded bg-purple-100 text-purple-700" x-text="rev.status || 'approved'"></span>
                                </div>
                                <p class="text-[11px] text-slate-600 mt-1" x-text="rev.created_at ? new Date(rev.created_at).toLocaleString('id-ID') : ''"></p>
                            </div>
                        </template>
                    </div>
                </template>
                <template x-if="!selectedShipment || !selectedShipment.change_requests || selectedShipment.change_requests.length === 0">
                    <p class="text-slate-400 text-center py-4">Belum ada riwayat revisi tercatat.</p>
                </template>
            </div>
            <div class="px-6 py-3 border-t border-slate-200 flex justify-end shrink-0">
                <button type="button" @click="revisionsModalOpen = false" class="px-4 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900 border border-slate-200 rounded-lg">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Riwayat Log Audit -->
    <div x-show="logModalOpen"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="logModalOpen = false"
             class="bg-white rounded-xl border border-slate-200 shadow-xl max-w-lg w-full max-h-[90vh] flex flex-col overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4 shrink-0">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Riwayat Log Audit</h3>
                    <p class="text-xs text-slate-500" x-text="'No. Resi: ' + (selectedShipment ? selectedShipment.no_resi : '')"></p>
                </div>
                <button type="button" @click="logModalOpen = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="p-6 overflow-y-auto space-y-3 text-xs">
                <template x-if="selectedShipment && selectedShipment.history && selectedShipment.history.length > 0">
                    <div class="space-y-2.5">
                        <template x-for="(item, idx) in selectedShipment.history" :key="item.id || idx">
                            <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-slate-900" x-text="item.status"></span>
                                    <span class="text-[10px] text-slate-400 font-mono" x-text="item.created_at ? new Date(item.created_at).toLocaleString('id-ID') : ''"></span>
                                </div>
                                <p class="text-indigo-600 font-semibold mt-0.5" x-text="item.lokasi || '-'"></p>
                                <p class="text-slate-600 mt-0.5" x-text="item.keterangan || '-'"></p>
                                <p class="text-[10px] text-slate-400 mt-1" x-text="'Oleh: ' + (item.updated_by || item.petugas || 'Admin DTS')"></p>
                            </div>
                        </template>
                    </div>
                </template>
                <template x-if="!selectedShipment || !selectedShipment.history || selectedShipment.history.length === 0">
                    <p class="text-slate-400 text-center py-4">Belum ada log audit tercatat.</p>
                </template>
            </div>
            <div class="px-6 py-3 border-t border-slate-200 flex justify-end shrink-0">
                <button type="button" @click="logModalOpen = false" class="px-4 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900 border border-slate-200 rounded-lg">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <script>
        window.openDtsModal = function(type, shipment) {
            window.dispatchEvent(new CustomEvent('open-dts-modal', {
                detail: { type: type, shipment: shipment }
            }));
        };
    </script>

