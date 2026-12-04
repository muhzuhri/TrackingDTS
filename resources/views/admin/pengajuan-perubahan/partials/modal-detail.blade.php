    <!-- Modal Detail Draft & Detail Booking (Read-only View) -->
    <div x-show="detailModalOpen"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs">
        <div class="bg-white rounded-2xl max-w-4xl w-full p-6 space-y-4 shadow-xl border border-slate-200 my-8"
             @click.outside="detailModalOpen = false">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-sm font-bold text-slate-900">Rincian Tiket Pengajuan & Detail Booking</h3>
                <button type="button" @click="detailModalOpen = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <div class="max-h-[75vh] overflow-y-auto pr-1 space-y-4 text-xs">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <span class="text-slate-400 block text-[10px] font-bold uppercase">Pesan Asli CS:</span>
                        <p class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 font-medium italic mt-0.5" x-text="selectedItem ? selectedItem.cs_message : ''"></p>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[10px] font-bold uppercase">Catatan Verifikasi Admin:</span>
                        <p class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 mt-0.5" x-text="selectedItem && selectedItem.admin_notes ? selectedItem.admin_notes : 'Belum ada catatan admin.'"></p>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[10px] font-bold uppercase">Keputusan Manager:</span>
                        <p class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 mt-0.5" x-text="selectedItem && selectedItem.manager_notes ? selectedItem.manager_notes : 'Menunggu keputusan Manager.'"></p>
                    </div>
                </div>

                <!-- Tabel Perubahan Data (changed_fields) jika ada -->
                <template x-if="selectedItem && Array.isArray(getChangedFields(selectedItem)) && getChangedFields(selectedItem).length > 0">
                    <div class="space-y-1.5 pt-2">
                        <h4 class="text-[11px] font-bold uppercase tracking-wider text-slate-700 flex items-center gap-1.5">
                            <i data-lucide="list" class="w-3.5 h-3.5 text-indigo-600"></i>
                            Rincian Parameter Yang Diusulkan / Diubah:
                        </h4>
                        <div class="border border-slate-200 rounded-xl overflow-hidden bg-white">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-50 text-slate-700 border-b border-slate-200 uppercase text-[10px]">
                                    <tr>
                                        <th class="py-2 px-3">Parameter</th>
                                        <th class="py-2 px-3 text-rose-700">Data Sebelumnya</th>
                                        <th class="py-2 px-3 text-emerald-700">Data Baru / Usulan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <template x-for="(df, idx) in getChangedFields(selectedItem)" :key="idx">
                                        <tr>
                                            <td class="py-2 px-3 font-semibold text-slate-800" x-text="df.label || df.field || '-'"></td>
                                            <td class="py-2 px-3 text-rose-700 font-mono" x-text="df.old ?? '-'"></td>
                                            <td class="py-2 px-3 text-emerald-700 font-bold font-mono" x-text="df.new ?? '-'"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </template>

                @include('partials.detail-booking', ['var' => 'activeBookingDetail'])
            </div>

            <div class="flex justify-end pt-2 border-t border-slate-100">
                <button type="button" @click="detailModalOpen = false" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 rounded-xl">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    @include('partials.modal-pengiriman')

