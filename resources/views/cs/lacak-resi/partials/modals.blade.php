@if($shipment)
    <!-- MODAL POPUP: TAMBAH CHECKPOINT / UPDATE STATUS CS -->
    <div x-show="showCheckpointModal"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto"
         @keydown.escape.window="showCheckpointModal = false">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-lg p-6 sm:p-7 space-y-5 my-8"
             @click.outside="showCheckpointModal = false">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-blue-50 border border-blue-200 flex items-center justify-center text-blue-600">
                        <i data-lucide="git-commit" class="w-4 h-4"></i>
                    </div>
                </div>
                <button type="button" @click="showCheckpointModal = false" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form action="{{ route('dashboard.cs.tracking.checkpoint', $shipment['id']) }}"
                  method="POST"
                  enctype="multipart/form-data"
                  class="space-y-4 text-xs">
                @csrf

                <!-- Macro Status Dropdown -->
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Status Utama (Macro Status) *</label>
                    <select name="macro_status"
                            x-model="selectedMacroStatus"
                            required
                            class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-bold focus:outline-none focus:ring-2 focus:ring-blue-600">
                        <option value="Booking Diterima">1. Booking Diterima &amp; Terdaftar</option>
                        <option value="Pick Up / Penjemputan">2. Pick Up / Penjemputan Barang (Wajib Foto Awal)</option>
                        <option value="Dalam Perjalanan &amp; Transit">3. Dalam Perjalanan &amp; Transit Pelabuhan/Hub</option>
                        <option value="Proses Pengantaran Akhir">4. Proses Pengantaran Akhir ke Penerima</option>
                        <option value="Selesai (POD)">5. Selesai / Diterima Konsinyee (Wajib Foto POD)</option>
                    </select>
                </div>

                <!-- Segmen Aktif (Jika Multimodal) -->
                @if(!empty($shipment['legs']) && count($shipment['legs']) > 1)
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Pilih Segmen Perjalanan yang Sedang Aktif</label>
                    <select name="active_leg_id" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                        @foreach($shipment['legs'] as $l)
                            <option value="{{ $l['id'] }}" {{ $l['status'] === 'in_transit' ? 'selected' : '' }}>
                                Segmen {{ $l['leg_order'] }}: {{ $l['origin_name'] }} &rarr; {{ $l['destination_name'] }} ({{ $l['moda_label'] ?? $l['moda'] }})
                            </option>
                        @endforeach
                    </select>
                </div>
                @endif

                <!-- Judul Checkpoint & Lokasi -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block font-bold text-slate-700 mb-1">Judul Aktivitas Checkpoint *</label>
                        <input type="text"
                               name="title"
                               required
                               placeholder="Contoh: Truk Tiba di Pelabuhan Tanjung Perak"
                               class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Lokasi Kejadian Aktual *</label>
                        <input type="text"
                               name="location_name"
                               required
                               placeholder="Contoh: Dermaga Jamrud Utara, Surabaya"
                               class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Waktu Kejadian (Opsional)</label>
                        <input type="datetime-local"
                               name="happened_at"
                               value="{{ now()->format('Y-m-d\TH:i') }}"
                               class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono focus:outline-none focus:ring-2 focus:ring-blue-600">
                    </div>
                </div>

                <!-- Field Khusus: Foto Penjemputan Awal (Hanya untuk Pick Up) -->
                <div x-show="selectedMacroStatus === 'Pick Up / Penjemputan' || selectedMacroStatus === 'Pick Up'"
                     x-cloak
                     class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-300 space-y-2">
                    <label class="block font-bold text-emerald-900 flex items-center gap-1.5">
                        <i data-lucide="camera" class="w-4 h-4 text-emerald-600"></i>
                        <span>Upload Foto Bukti Pengambilan Awal (Pick Up) *</span>
                    </label>
                    <input type="file"
                           name="pickup_photo"
                           accept="image/*"
                           class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-emerald-600 file:text-white hover:file:bg-emerald-700 cursor-pointer">
                    <p class="text-[10px] text-emerald-700">Wajibkan foto kargo saat dimuat ke armada awal di gudang pengirim sebagai bukti awal kondisi kargo.</p>
                </div>

                <!-- Field Khusus: Foto POD & Nama Penerima (Hanya untuk Selesai / POD) -->
                <div x-show="selectedMacroStatus === 'Selesai (POD)' || selectedMacroStatus === 'Terkirim'"
                     x-cloak
                     class="p-3.5 rounded-xl bg-blue-50 border border-blue-300 space-y-3">
                    <label class="block font-bold text-blue-900 flex items-center gap-1.5">
                        <i data-lucide="check-check" class="w-4 h-4 text-blue-600"></i>
                        <span>Upload Foto Bukti Serah Terima Akhir (POD) *</span>
                    </label>
                    <input type="file"
                           name="pod_photo"
                           accept="image/*"
                           class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-blue-600 file:text-white hover:file:bg-blue-700 cursor-pointer">

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Nama Penerima / PIC Sah (Konsinyee)</label>
                        <input type="text"
                               name="pod_penerima"
                               placeholder="Nama staf gudang / PIC penerima"
                               class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    </div>
                </div>

                <!-- Catatan Info untuk Status Transit (Tidak butuh foto) -->
                <div x-show="selectedMacroStatus !== 'Pick Up / Penjemputan' && selectedMacroStatus !== 'Pick Up' && selectedMacroStatus !== 'Selesai (POD)' && selectedMacroStatus !== 'Terkirim'"
                     class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 text-[11px] text-slate-500 flex items-center gap-2">
                    <i data-lucide="info" class="w-4 h-4 text-slate-400 shrink-0"></i>
                    <span>Status transit perjalanan tidak mewajibkan upload foto (cukup log lokasi dan waktu aktivitas).</span>
                </div>

                <!-- Keterangan Tambahan -->
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Keterangan / Catatan Tambahan</label>
                    <textarea name="description"
                              rows="2"
                              placeholder="Keterangan singkat kondisi kargo, nomor kontainer, atau nama kapal..."
                              class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button"
                            @click="showCheckpointModal = false"
                            class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-lg transition-colors">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-lg shadow-sm transition-colors flex items-center gap-1.5">
                        <i data-lucide="save" class="w-4 h-4"></i>
                        <span>Simpan Checkpoint</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL POPUP: LIGHTBOX PRATINJAU FOTO BUKTI -->
    <div x-show="showPhotoModal"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/80 backdrop-blur-sm"
         @keydown.escape.window="showPhotoModal = false">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-2xl w-full p-5 space-y-4 overflow-hidden"
             @click.outside="showPhotoModal = false">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2" x-text="photoModalTitle"></h3>
                <button type="button" @click="showPhotoModal = false" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <div class="rounded-xl overflow-hidden bg-slate-100 border border-slate-200 max-h-[70vh] flex items-center justify-center">
                <img :src="photoModalUrl" alt="Foto Bukti" class="max-w-full max-h-[70vh] object-contain">
            </div>
            <div class="flex justify-between items-center pt-1 text-xs">
                <a :href="photoModalUrl" target="_blank" class="text-blue-600 hover:underline font-semibold flex items-center gap-1">
                    <i data-lucide="external-link" class="w-3.5 h-3.5"></i> Buka Foto Ukuran Asli
                </a>
                <button type="button" @click="showPhotoModal = false" class="px-4 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-lg">
                    Tutup
                </button>
            </div>
        </div>
    </div>
@endif

<!-- Modal Detail Tahapan Perjalanan -->
<div x-show="showStageDetailModal"
     x-cloak
     class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div @click.away="showStageDetailModal = false"
         class="bg-white rounded-2xl border border-slate-200 shadow-xl max-w-md w-full p-5 space-y-4">
        <div class="flex items-start justify-between border-b border-slate-200 pb-3">
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-blue-600"
                      x-text="'Tahap ' + (selectedStageDetail ? selectedStageDetail.step : '')"></span>
                <h3 class="text-sm font-bold text-slate-900 mt-0.5"
                    x-text="selectedStageDetail ? selectedStageDetail.name : ''"></h3>
            </div>
            <button type="button" @click="showStageDetailModal = false" class="text-slate-400 hover:text-slate-600 p-1">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <div class="space-y-2.5 text-xs">
            <div class="grid grid-cols-2 gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200">
                <div>
                    <span class="text-[10px] font-semibold text-slate-400 uppercase block">Titik Asal</span>
                    <span class="font-semibold text-slate-800" x-text="selectedStageDetail ? selectedStageDetail.origin : '-'"></span>
                </div>
                <div>
                    <span class="text-[10px] font-semibold text-slate-400 uppercase block">Titik Tujuan</span>
                    <span class="font-semibold text-slate-800" x-text="selectedStageDetail ? selectedStageDetail.destination : '-'"></span>
                </div>
            </div>

            <div class="grid grid-cols-3 gap-2.5">
                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100">
                    <span class="text-[10px] font-semibold text-slate-400 uppercase block">Moda Transportasi</span>
                    <span class="font-semibold text-slate-800" x-text="selectedStageDetail ? selectedStageDetail.mode : '-'"></span>
                </div>
                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100">
                    <span class="text-[10px] font-semibold text-slate-400 uppercase block">Nama Armada</span>
                    <span class="font-semibold text-slate-800" x-text="selectedStageDetail ? selectedStageDetail.fleet : '-'"></span>
                </div>
                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100">
                    <span class="text-[10px] font-semibold text-slate-400 uppercase block">Estimasi Durasi</span>
                    <span class="font-semibold text-slate-800" x-text="selectedStageDetail ? (selectedStageDetail.duration || '-') : '-'"></span>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2.5">
                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100">
                    <span class="text-[10px] font-semibold text-slate-400 uppercase block">Waktu Checkpoint</span>
                    <span class="font-semibold text-slate-800" x-text="selectedStageDetail ? selectedStageDetail.timestamp : '-'"></span>
                </div>
                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100">
                    <span class="text-[10px] font-semibold text-slate-400 uppercase block">Petugas / PIC</span>
                    <span class="font-semibold text-slate-800" x-text="selectedStageDetail ? selectedStageDetail.officer : '-'"></span>
                </div>
            </div>

            <div class="p-3 rounded-xl bg-blue-50/60 border border-blue-100">
                <span class="text-[10px] font-semibold text-blue-600 uppercase block mb-1">Catatan Operasional</span>
                <p class="text-slate-700 leading-relaxed" x-text="selectedStageDetail ? selectedStageDetail.notes : '-'"></p>
            </div>
        </div>

        <div class="pt-2 border-t border-slate-100 flex justify-end">
            <button type="button" @click="showStageDetailModal = false"
                    class="px-4 py-1.5 text-xs font-semibold text-white bg-slate-800 hover:bg-slate-900 rounded-lg">
                Tutup
            </button>
        </div>
    </div>
</div>
