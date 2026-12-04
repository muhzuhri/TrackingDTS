    <!-- Modal Tinjau & Putuskan Persetujuan (Perbandingan Data Lama vs Usulan Baru) -->
    <div x-show="reviewModalOpen" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs">
        <div class="bg-white rounded-2xl max-w-5xl w-full p-6 sm:p-8 space-y-5 shadow-xl border border-slate-200 my-8"
             @click.outside="reviewModalOpen = false">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <i data-lucide="shield-check" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Tinjauan Persetujuan Eksekutif General Manager</h3>
                        <p class="text-xs text-slate-500" x-text="'Tiket #CR-' + (selectedApproval ? String(selectedApproval.id).padStart(4, '0') : '') + ' | Resi: ' + (selectedApproval && selectedApproval.shipment ? selectedApproval.shipment.no_resi : '')"></p>
                    </div>
                </div>
                <button type="button" @click="reviewModalOpen = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="max-h-[75vh] overflow-y-auto pr-1 space-y-4">
                <!-- Box Catatan CS & Admin Berdampingan -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <!-- CS Request -->
                    <div class="p-3.5 rounded-xl bg-amber-50/70 border border-amber-200 text-amber-950 space-y-1">
                        <span class="font-bold text-[10px] uppercase text-amber-800 block">Pesan Permohonan dari CS:</span>
                        <p class="italic leading-relaxed font-medium" x-text="'&ldquo;' + (selectedApproval ? selectedApproval.cs_message : '') + '&rdquo;'"></p>
                        <span class="text-[10px] text-amber-700 block pt-1" x-text="'Pemohon: ' + (selectedApproval && selectedApproval.requester ? selectedApproval.requester.name : 'CS') + ' • ' + (selectedApproval ? window.dtsFmtDateTime(selectedApproval.created_at) : '-')"></span>
                    </div>

                    <!-- Admin Notes -->
                    <div class="p-3.5 rounded-xl bg-indigo-50/70 border border-indigo-200 text-indigo-950 space-y-1">
                        <span class="font-bold text-[10px] uppercase text-indigo-800 block">Catatan Verifikasi & Pengubah (Admin):</span>
                        <p class="leading-relaxed font-medium" x-text="selectedApproval && selectedApproval.admin_notes ? selectedApproval.admin_notes : 'Belum ada catatan admin.'"></p>
                        <span class="text-[10px] text-indigo-700 block pt-1" x-text="'Pemeriksa: ' + (selectedApproval && selectedApproval.reviewer ? selectedApproval.reviewer.name : 'Admin') + (selectedApproval && selectedApproval.reviewed_at ? (' • ' + window.dtsFmtDateTime(selectedApproval.reviewed_at)) : '')"></span>
                    </div>
                </div>

                <!-- DETAIL INFORMASI LENGKAP BOOKING YANG AKAN DIUBAH -->
                <div class="border border-blue-200 rounded-xl overflow-hidden bg-blue-50/20">
                    <button type="button" @click="showBookingDetail = !showBookingDetail"
                            class="w-full px-4 py-2.5 bg-blue-50 border-b border-blue-200 flex items-center justify-between text-xs font-bold text-blue-900">
                        <span class="flex items-center gap-1.5">
                            <i data-lucide="info" class="w-4 h-4 text-blue-600"></i>
                            Detail Informasi Lengkap Booking Kargo Saat Ini
                        </span>
                        <span class="text-[11px] font-semibold" x-text="showBookingDetail ? 'Sembunyikan ▲' : 'Tampilkan ▼'"></span>
                    </button>
                    <div x-show="showBookingDetail" class="p-4">
                        @include('partials.detail-booking', ['var' => 'activeBookingDetail'])
                    </div>
                </div>

                <!-- Tabel Perbandingan Data Lama vs Usulan Baru (Khusus Tipe UPDATE) -->
                <template x-if="selectedApproval && selectedApproval.cs_request_type === 'update'">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold text-slate-800 uppercase tracking-wider">Tabel Perbandingan Rincian Perubahan (Data Lama vs Usulan Baru):</span>
                            <span class="text-slate-400 text-[11px]">Audit Berjenjang</span>
                        </div>

                        <template x-if="getChangedFields(selectedApproval).length > 0">
                            <div class="overflow-x-auto border border-emerald-200 rounded-xl">
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-emerald-50 border-b border-emerald-200 text-emerald-950 font-bold uppercase text-[10px]">
                                        <tr>
                                            <th class="py-2.5 px-3 w-1/3">Parameter yang Diubah</th>
                                            <th class="py-2.5 px-3 w-1/3">Data Sebelumnya</th>
                                            <th class="py-2.5 px-3 w-1/3 text-emerald-800">Usulan Perubahan Baru</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-200 bg-white">
                                        <template x-for="(df, dIdx) in getChangedFields(selectedApproval)" :key="dIdx">
                                            <tr>
                                                <td class="py-2 px-3 font-semibold text-slate-800" x-text="df.label || df.field || '-'"></td>
                                                <td class="py-2 px-3 text-rose-700 font-mono bg-rose-50/30" x-text="df.old ?? '-'"></td>
                                                <td class="py-2 px-3 font-bold text-emerald-700 font-mono bg-emerald-50/30" x-text="df.new ?? '-'"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </template>

                        <template x-if="getChangedFields(selectedApproval).length === 0">
                            <div class="p-3 rounded-xl border border-slate-200 bg-slate-50 text-xs text-slate-600">
                                Usulan perubahan telah direkam pada draft admin (Tarif: <strong x-text="selectedApproval.proposed_data && selectedApproval.proposed_data.total_tarif ? window.dtsFmtRp(selectedApproval.proposed_data.total_tarif) : '-'"></strong>).
                            </div>
                        </template>
                    </div>
                </template>

                <!-- Box Peringatan Khusus jika tipe DELETE -->
                <template x-if="selectedApproval && selectedApproval.cs_request_type === 'delete'">
                    <div class="p-4 rounded-xl bg-rose-50 border-2 border-rose-300 text-rose-950 space-y-2">
                        <div class="flex items-center gap-2">
                            <i data-lucide="alert-triangle" class="w-5 h-5 text-rose-600"></i>
                            <h4 class="font-bold text-sm text-rose-900">PERMOHONAN PEMBATALAN & PENGHAPUSAN KARGO PERMANEN</h4>
                        </div>
                        <p class="text-xs text-rose-800 leading-relaxed">
                            Jika Anda menyetujui tiket ini, seluruh data kargo dengan nomor resi <strong x-text="selectedApproval && selectedApproval.shipment ? selectedApproval.shipment.no_resi : ''"></strong>, manifes muatan, dan tagihan invoice akan dihapus secara resmi dari sistem PT Dinamik Transindo Solusi.
                        </p>
                    </div>
                </template>
            </div>

            <!-- Formulir Keputusan Manager jika status pending_manager -->
            <template x-if="selectedApproval && selectedApproval.status === 'pending_manager'">
                <div class="space-y-4 pt-2 border-t border-slate-100">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Persetujuan / Instruksi Manager (Opsional jika disetujui, Wajib jika ditolak)</label>
                        <textarea x-model="managerNote" 
                                  rows="2" 
                                  placeholder="Catatan persetujuan eksekutif atau arahan untuk operasional..." 
                                  class="w-full px-3.5 py-2 text-xs bg-white border border-slate-300 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-600 leading-relaxed"></textarea>
                    </div>

                    <div class="flex items-center justify-between gap-3 pt-2">
                        <!-- Tombol Tolak -->
                        <form :action="'{{ url('dashboard/manager/approvals') }}/' + (selectedApproval ? selectedApproval.id : '') + '/reject'" 
                              method="POST" 
                              onsubmit="return confirm('Apakah Anda yakin ingin menolak pengajuan perubahan ini?');"
                              class="inline">
                            @csrf
                            <input type="hidden" name="manager_notes" :value="managerNote || 'Ditolak oleh General Manager karena data awal telah terkonfirmasi valid.'">
                            <button type="submit" class="px-4 py-2 text-xs font-bold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-300 rounded-xl transition-colors flex items-center gap-1.5">
                                <i data-lucide="x" class="w-4 h-4"></i>
                                <span>Tolak Pengajuan</span>
                            </button>
                        </form>

                        <div class="flex items-center gap-2">
                            <button type="button" @click="reviewModalOpen = false" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl">
                                Batal
                            </button>

                            <!-- Tombol Setujui & Terapkan -->
                            <form :action="'{{ url('dashboard/manager/approvals') }}/' + (selectedApproval ? selectedApproval.id : '') + '/approve'" 
                                  method="POST"
                                  onsubmit="return confirm('Apakah Anda yakin menyetujui dan mengeksekusi perubahan data ini ke database resmi?');"
                                  class="inline">
                                @csrf
                                <input type="hidden" name="manager_notes" :value="managerNote || 'Disetujui dan diterapkan secara resmi.'">
                                <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl shadow-2xs flex items-center gap-1.5">
                                    <i data-lucide="check" class="w-4 h-4"></i>
                                    <span>Setujui & Terapkan Perubahan</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </template>

            <!-- Tampilan jika sudah approved/rejected -->
            <template x-if="selectedApproval && selectedApproval.status !== 'pending_manager'">
                <div class="p-3.5 rounded-xl border text-xs flex items-center justify-between"
                     :class="selectedApproval.status === 'approved' ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900'">
                    <div>
                        <span class="font-bold block uppercase" x-text="'Status Keputusan: ' + (selectedApproval.status === 'approved' ? 'Disetujui' : 'Ditolak')"></span>
                        <p class="mt-0.5" x-text="'Catatan Manager: ' + (selectedApproval.manager_notes || '-')"></p>
                    </div>
                    <button type="button" @click="reviewModalOpen = false" class="px-4 py-2 text-xs font-semibold bg-white border border-slate-200 rounded-xl text-slate-700">
                        Tutup
                    </button>
                </div>
            </template>
        </div>
    </div>

    @include('partials.modal-pengiriman')

