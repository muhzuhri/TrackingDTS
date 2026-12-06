    <!-- Modal Detail Draft & Detail Booking (Read-only View) -->
    <div x-show="detailModalOpen"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
        <div class="bg-white rounded-2xl max-w-5xl w-full max-h-[90vh] flex flex-col overflow-hidden shadow-2xl border border-slate-200"
             @click.outside="detailModalOpen = false">
            <!-- Header -->
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 bg-slate-50/80 shrink-0">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-indigo-50 border border-indigo-200 flex items-center justify-center text-indigo-600">
                        <i data-lucide="file-text" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Rincian Tiket Pengajuan &amp; Detail Booking</h3>
                        <p class="text-[11px] text-slate-500">Ringkasan pesan CS, verifikasi admin, keputusan manager, dan data booking</p>
                    </div>
                </div>
                <button type="button" @click="detailModalOpen = false" class="text-slate-400 hover:text-slate-600 hover:bg-slate-200/70 p-1.5 rounded-lg transition-colors">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <!-- Scrollable Body -->
            <div class="flex-1 overflow-y-auto p-6 space-y-5 text-xs">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                    <div class="flex flex-col p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <span class="text-slate-400 block text-[10px] font-bold uppercase tracking-wider mb-1">Pesan Asli CS</span>
                        <p class="text-slate-800 font-medium italic leading-relaxed" x-text="selectedItem ? selectedItem.cs_message : '-'"></p>
                    </div>
                    <div class="flex flex-col p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <span class="text-slate-400 block text-[10px] font-bold uppercase tracking-wider mb-1">Catatan Verifikasi Admin</span>
                        <p class="text-slate-800 leading-relaxed" x-text="selectedItem && selectedItem.admin_notes ? selectedItem.admin_notes : 'Belum ada catatan admin.'"></p>
                    </div>
                    <div class="flex flex-col p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <span class="text-slate-400 block text-[10px] font-bold uppercase tracking-wider mb-1">Keputusan Manager</span>
                        <p class="text-slate-800 leading-relaxed" x-text="selectedItem && selectedItem.manager_notes ? selectedItem.manager_notes : 'Menunggu keputusan Manager.'"></p>
                    </div>
                </div>

                <!-- Tabel Perubahan Data (changed_fields) jika ada -->
                <template x-if="selectedItem && Array.isArray(getChangedFields(selectedItem)) && getChangedFields(selectedItem).length > 0">
                    <div class="space-y-2">
                        <h4 class="text-[11px] font-bold uppercase tracking-wider text-slate-700 flex items-center gap-1.5">
                            <i data-lucide="list" class="w-3.5 h-3.5 text-indigo-600"></i>
                            Rincian Parameter Yang Diusulkan / Diubah
                        </h4>
                        <div class="border border-slate-200 rounded-xl overflow-hidden bg-white">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-50 text-slate-700 border-b border-slate-200 uppercase text-[10px]">
                                    <tr>
                                        <th class="py-2.5 px-3.5">Parameter</th>
                                        <th class="py-2.5 px-3.5 text-rose-700">Data Sebelumnya</th>
                                        <th class="py-2.5 px-3.5 text-emerald-700">Data Baru / Usulan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <template x-for="(df, idx) in getChangedFields(selectedItem)" :key="idx">
                                        <tr class="hover:bg-slate-50/60">
                                            <td class="py-2.5 px-3.5 font-semibold text-slate-800" x-text="df.label || df.field || '-'"></td>
                                            <td class="py-2.5 px-3.5 text-rose-700 font-mono" x-text="df.old ?? '-'"></td>
                                            <td class="py-2.5 px-3.5 text-emerald-700 font-bold font-mono" x-text="df.new ?? '-'"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </template>

                @include('partials.detail-booking', ['var' => 'activeBookingDetail'])
            </div>

            <!-- Footer -->
            <div class="flex justify-end px-6 py-3.5 border-t border-slate-200 bg-slate-50/80 shrink-0">
                <button type="button" @click="detailModalOpen = false" class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-100 rounded-xl transition-colors">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    @include('partials.modal-pengiriman')

