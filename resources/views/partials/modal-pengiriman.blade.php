@vite(['resources/js/partials/modal-pengiriman.js'])

<div x-data="dtsModalManager()" x-init="initModalListener()">

    <!-- 1. MODAL DETAIL INFORMASI LENGKAP & CATATAN REVISI -->
    <div x-show="detailModalOpen"
         x-cloak
         class="fixed inset-0 z-50 overflow-hidden flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
        <div class="bg-white rounded-2xl max-w-4xl w-full p-6 space-y-5 shadow-2xl border border-slate-200 my-8"
             @click.outside="detailModalOpen = false">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                        <i data-lucide="info" class="w-5 h-5"></i>
                    </div>
                    <div class="max-h-[58vh] overflow-y-auto pr-1">
                        <h3 class="text-base font-bold text-slate-900">Detail Informasi Lengkap Pengiriman</h3>
                        <p class="text-xs text-slate-500" x-text="activeShipment ? ('No. Resi: ' + activeShipment.no_resi + ' • Seluruh data inputan & catatan revisi') : ''"></p>
                    </div>
                </div>
                <button type="button" @click="detailModalOpen = false" class="p-1.5 text-slate-400 hover:text-slate-700 rounded-lg hover:bg-slate-100">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="max-h-[58vh] overflow-y-auto pr-1 space-y-5">
                @include('partials.detail-booking', ['var' => 'activeShipment'])

                <!-- Section 8: Catatan Revisi & Perubahan Tercatat -->
                <div class="p-4 rounded-xl border border-indigo-200 bg-indigo-50/30 space-y-3">
                    <div class="flex items-center justify-between border-b border-indigo-200 pb-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-900 flex items-center gap-1.5">
                            <i data-lucide="history" class="w-4 h-4 text-indigo-600"></i>
                            8. Catatan Revisi & Detail Perubahan Data Terbaru
                        </span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                              :class="getApprovedRevisions().length > 0 ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-200 text-slate-600'"
                              x-text="getApprovedRevisions().length > 0 ? (getApprovedRevisions().length + ' Kali Revisi Disetujui') : 'Belum Pernah Direvisi'"></span>
                    </div>

                    <template x-if="getApprovedRevisions().length === 0">
                        <p class="text-xs text-slate-500 italic">Data pengiriman ini masih sesuai inputan awal dan belum memiliki riwayat revisi yang disetujui.</p>
                    </template>

                    <template x-for="(rev, rIdx) in getApprovedRevisions()" :key="rev.id">
                        <div class="bg-white rounded-xl border border-indigo-200 p-3.5 space-y-2.5 text-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2">
                                <div class="max-h-[58vh] overflow-y-auto pr-1">
                                    <span class="font-extrabold text-indigo-900" x-text="'Revisi #CR-' + String(rev.id).padStart(4, '0')"></span>
                                    <span class="text-[11px] text-slate-500 ml-2" x-text="'Disetujui: ' + window.dtsFmtDateTime(rev.approved_at || rev.updated_at)"></span>
                                </div>
                                <div class="flex items-center gap-1.5" x-show="activeShipment">
                                    <a :href="activeShipment ? ('/print/resi/' + activeShipment.id) : '#'" target="_blank" class="px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-800 font-semibold text-[10px]">Resi Terbaru</a>
                                    <a :href="activeShipment ? ('/print/invoice/' + activeShipment.id) : '#'" target="_blank"
                                       class="px-2 py-1 rounded font-semibold text-[10px]"
                                       :class="activeShipment && activeShipment.invoice_status === 'approved' ? 'bg-emerald-50 hover:bg-emerald-100 text-emerald-800' : 'bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200'"
                                       x-text="activeShipment && activeShipment.invoice_status === 'approved' ? 'Invoice Terbaru' : 'Invoice (Pending)'">
                                    </a>
                                    <a :href="activeShipment ? ('/print/customs/' + activeShipment.id) : '#'" target="_blank" class="px-2 py-1 rounded bg-amber-50 hover:bg-amber-100 text-amber-800 font-semibold text-[10px]">Pajak Terbaru</a>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-[11px] bg-slate-50 p-2.5 rounded-lg border border-slate-200">
                                <div class="max-h-[58vh] overflow-y-auto pr-1">
                                    <span class="text-[10px] text-slate-400 uppercase font-bold block">Diajukan CS:</span>
                                    <strong class="text-slate-800" x-text="rev.requester ? rev.requester.name : 'CS'"></strong>
                                    <span class="block text-[10px] text-slate-400" x-text="window.dtsFmtDateTime(rev.created_at)"></span>
                                    <p class="text-slate-600 italic mt-0.5" x-text="'&ldquo;' + rev.cs_message + '&rdquo;'"></p>
                                </div>
                                <div class="max-h-[58vh] overflow-y-auto pr-1">
                                    <span class="text-[10px] text-slate-400 uppercase font-bold block">Diubah Admin:</span>
                                    <strong class="text-slate-800" x-text="rev.reviewer ? rev.reviewer.name : 'Admin'"></strong>
                                    <span class="block text-[10px] text-slate-400" x-text="window.dtsFmtDateTime(rev.reviewed_at || rev.updated_at)"></span>
                                    <p class="text-slate-600 mt-0.5" x-text="rev.admin_notes || '-'"></p>
                                </div>
                                <div class="max-h-[58vh] overflow-y-auto pr-1">
                                    <span class="text-[10px] text-slate-400 uppercase font-bold block">Disetujui Manager:</span>
                                    <strong class="text-emerald-800" x-text="rev.approver ? rev.approver.name : 'Manager'"></strong>
                                    <span class="block text-[10px] text-slate-400" x-text="window.dtsFmtDateTime(rev.approved_at || rev.updated_at)"></span>
                                    <p class="text-emerald-700 mt-0.5" x-text="rev.manager_notes || '-'"></p>
                                </div>
                            </div>

                            <!-- Apa Yang Diubah -->
                            <template x-if="parseDiffs(rev.changed_fields).length > 0">
                                <div class="border border-slate-200 rounded-lg overflow-hidden">
                                    <table class="w-full text-left text-[11px]">
                                        <thead class="bg-slate-100 text-slate-700 font-bold text-[10px] uppercase">
                                            <tr>
                                                <th class="py-1.5 px-2.5">Field yang Diubah</th>
                                                <th class="py-1.5 px-2.5">Nilai Sebelumnya</th>
                                                <th class="py-1.5 px-2.5 text-emerald-800">Nilai Setelah Revisi</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            <template x-for="(df, dIdx) in parseDiffs(rev.changed_fields)" :key="dIdx">
                                                <tr>
                                                    <td class="py-1.5 px-2.5 font-semibold text-slate-800" x-text="df.label"></td>
                                                    <td class="py-1.5 px-2.5 text-rose-700 line-through" x-text="df.old"></td>
                                                    <td class="py-1.5 px-2.5 font-bold text-emerald-700" x-text="df.new"></td>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </div>

            <div class="flex items-center justify-between pt-3 border-t border-slate-200">
                <div class="flex items-center gap-2" x-show="activeShipment">
                    <a :href="activeShipment ? ('/print/resi/' + activeShipment.id) : '#'" target="_blank" class="px-3 py-1.5 text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg">Cetak Resi Terbaru</a>
                    <a :href="activeShipment ? ('/print/invoice/' + activeShipment.id) : '#'" target="_blank"
                       class="px-3 py-1.5 text-xs font-semibold border rounded-lg transition-colors inline-flex items-center gap-1.5"
                       :class="activeShipment && activeShipment.invoice_status === 'approved' ? 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border-emerald-200' : 'bg-amber-50 hover:bg-amber-100 text-amber-800 border-amber-300'">
                        <i data-lucide="lock" class="w-3.5 h-3.5 text-amber-600" x-show="activeShipment && activeShipment.invoice_status !== 'approved'"></i>
                        <span x-text="activeShipment && activeShipment.invoice_status === 'approved' ? 'Cetak Invoice Terbaru' : 'Invoice (Pending Persetujuan)'"></span>
                    </a>
                    <a :href="activeShipment ? ('/print/customs/' + activeShipment.id) : '#'" target="_blank" class="px-3 py-1.5 text-xs font-semibold bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 rounded-lg">Cetak Pajak PPJK</a>
                </div>
                <button type="button" @click="detailModalOpen = false" class="px-5 py-2 text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <!-- 2. MODAL RIWAYAT REVISI & ARSIP DOKUMEN SEBELUMNYA -->
    <div x-show="revisionModalOpen"
         x-cloak
         class="fixed inset-0 z-50 overflow-hidden flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
        <div class="bg-white rounded-2xl max-w-3xl w-full p-6 space-y-5 shadow-2xl border border-slate-200 my-8"
             @click.outside="revisionModalOpen = false">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                        <i data-lucide="files" class="w-5 h-5"></i>
                    </div>
                    <div class="max-h-[58vh] overflow-y-auto pr-1">
                        <h3 class="text-base font-bold text-slate-900">Riwayat Revisi & Arsip Dokumen Sebelumnya</h3>
                        <p class="text-xs text-slate-500" x-text="activeShipment ? ('No. Resi: ' + activeShipment.no_resi + ' • Dokumen versi lama & dokumen hasil revisi terbaru') : ''"></p>
                    </div>
                </div>
                <button type="button" @click="revisionModalOpen = false" class="p-1.5 text-slate-400 hover:text-slate-700 rounded-lg hover:bg-slate-100">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="max-h-[58vh] overflow-y-auto pr-1">
                <div class="border border-slate-200 rounded-xl overflow-hidden bg-white">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="py-2.5 px-3 w-10 text-center">No</th>
                                <th class="py-2.5 px-3">Tiket &amp; Waktu Revisi</th>
                                <th class="py-2.5 px-3">Aktor &amp; Alasan</th>
                                <th class="py-2.5 px-3">Detail Perubahan</th>
                                <th class="py-2.5 px-3 text-right">Dokumen Sebelum Revisi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="(rev, rIdx) in getApprovedRevisions()" :key="rev.id">
                                <tr class="hover:bg-slate-50/70 align-top">
                                    <td class="py-3 px-3 text-center font-bold text-slate-500 tabular-nums" x-text="getApprovedRevisions().length - rIdx"></td>
                                    <td class="py-3 px-3 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px] font-bold font-mono" x-text="'#CR-' + String(rev.id).padStart(4, '0')"></span>
                                        <span class="block text-[11px] text-slate-500 mt-1" x-text="window.dtsFmtDateTime(rev.approved_at || rev.updated_at)"></span>
                                    </td>
                                    <td class="py-3 px-3 space-y-1 max-w-[220px]">
                                        <p class="text-[11px] text-slate-700">
                                            <span class="text-slate-400">CS:</span> <strong x-text="rev.requester ? rev.requester.name : 'CS'"></strong><br>
                                            <span class="text-slate-400">Admin:</span> <strong x-text="rev.reviewer ? rev.reviewer.name : 'Admin'"></strong><br>
                                            <span class="text-slate-400">Mgr:</span> <strong x-text="rev.approver ? rev.approver.name : 'Manager'"></strong>
                                        </p>
                                        <p class="text-[11px] italic text-slate-500 truncate" :title="rev.cs_message" x-text="rev.cs_message ? ('&ldquo;' + rev.cs_message + '&rdquo;') : '-'"></p>
                                    </td>
                                    <td class="py-3 px-3">
                                        <template x-if="parseDiffs(rev.changed_fields).length > 0">
                                            <div class="space-y-1">
                                                <template x-for="(df, dIdx) in parseDiffs(rev.changed_fields)" :key="dIdx">
                                                    <div class="text-[11px] bg-slate-50 border border-slate-200/80 rounded-lg px-2 py-1">
                                                        <span class="font-semibold text-slate-700" x-text="df.label + ':'"></span>
                                                        <span class="text-rose-600 line-through ml-1" x-text="df.old"></span>
                                                        <span class="text-slate-400 mx-0.5">&rarr;</span>
                                                        <span class="text-emerald-700 font-bold" x-text="df.new"></span>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>
                                        <template x-if="parseDiffs(rev.changed_fields).length === 0">
                                            <span class="text-[11px] text-slate-400 italic">Tidak ada rincian field</span>
                                        </template>
                                    </td>
                                    <td class="py-3 px-3 text-right whitespace-nowrap">
                                        <div class="inline-flex flex-col gap-2 items-end py-0.5" x-show="rev.previous_data && activeShipment">
                                            <a :href="activeShipment ? ('/print/resi/' + activeShipment.id + '?rev=' + rev.id) : '#'" target="_blank"
                                               class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 shadow-2xs">
                                                <i data-lucide="printer" class="w-3 h-3 text-slate-500"></i> Resi Lama
                                            </a>
                                            <a :href="activeShipment ? ('/print/invoice/' + activeShipment.id + '?rev=' + rev.id) : '#'" target="_blank"
                                               class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 shadow-2xs">
                                                <i data-lucide="file-text" class="w-3 h-3 text-slate-500"></i> Invoice Lama
                                            </a>
                                            <a :href="activeShipment ? ('/print/customs/' + activeShipment.id + '?rev=' + rev.id) : '#'" target="_blank"
                                               class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 shadow-2xs">
                                                <i data-lucide="shield-check" class="w-3 h-3 text-slate-500"></i> PPJK Lama
                                            </a>
                                        </div>
                                        <span x-show="!rev.previous_data" class="text-[11px] text-slate-400">-</span>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="getApprovedRevisions().length === 0">
                                <td colspan="5" class="py-8 text-center text-xs text-slate-400">Belum ada riwayat revisi sebelumnya.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="flex justify-end pt-3 border-t border-slate-200">
                <button type="button" @click="revisionModalOpen = false" class="px-5 py-2 text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <!-- 3. MODAL RIWAYAT LOG AUDIT LENGKAP -->
    <div x-show="logModalOpen"
         x-cloak
         class="fixed inset-0 z-50 overflow-hidden flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
        <div class="bg-white rounded-2xl max-w-3xl w-full p-6 space-y-5 shadow-2xl border border-slate-200 my-8"
             @click.outside="logModalOpen = false">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center">
                        <i data-lucide="clipboard-list" class="w-5 h-5"></i>
                    </div>
                    <div class="max-h-[58vh] overflow-y-auto pr-1">
                        <h3 class="text-base font-bold text-slate-900">Riwayat Log Audit & Aktivitas Lengkap</h3>
                        <p class="text-xs text-slate-500" x-text="activeShipment ? ('No. Resi: ' + activeShipment.no_resi + ' • Jejak pengaju revisi, pengubah data, penyetuju, tanggal & waktu') : ''"></p>
                    </div>
                </div>
                <button type="button" @click="logModalOpen = false" class="p-1.5 text-slate-400 hover:text-slate-700 rounded-lg hover:bg-slate-100">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="max-h-[58vh] overflow-y-auto pr-1">
                <div class="relative pl-6 space-y-4 before:absolute before:left-2.5 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200">
                    <template x-for="(ev, eIdx) in getAuditTimeline()" :key="eIdx">
                        <div class="relative bg-white border border-slate-200 rounded-xl p-4 space-y-2 shadow-2xs hover:shadow-sm transition-shadow">
                            <div class="absolute -left-[22px] top-4 w-3.5 h-3.5 rounded-full border-2 border-white shadow-xs" :class="ev.dotClass"></div>

                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold border uppercase tracking-wider" :class="ev.badgeClass" x-text="ev.badge"></span>
                                <span class="text-[11px] font-mono font-semibold text-slate-500" x-text="ev.time"></span>
                            </div>

                            <p class="text-xs font-extrabold text-slate-900" x-text="ev.title"></p>

                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-[11px] text-slate-600">
                                <span>Oleh / Aktor: <strong class="text-slate-900" x-text="ev.actor"></strong></span>
                                <span>Lokasi: <strong class="text-slate-800" x-text="ev.location"></strong></span>
                            </div>

                            <p class="text-xs text-slate-700 bg-white p-2 rounded-lg border border-slate-200/80 leading-relaxed" x-text="ev.note"></p>

                            <template x-if="ev.diffs && ev.diffs.length > 0">
                                <div class="border border-slate-200 rounded-lg overflow-hidden bg-white mt-1.5">
                                    <table class="w-full text-left text-[11px]">
                                        <thead class="bg-slate-100 text-slate-600 text-[10px] uppercase">
                                            <tr>
                                                <th class="py-1 px-2.5">Parameter Diubah</th>
                                                <th class="py-1 px-2.5">Data Lama</th>
                                                <th class="py-1 px-2.5">Data Baru</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            <template x-for="(df, dIdx) in ev.diffs" :key="dIdx">
                                                <tr>
                                                    <td class="py-1 px-2.5 font-semibold" x-text="df.label"></td>
                                                    <td class="py-1 px-2.5 text-rose-700" x-text="df.old"></td>
                                                    <td class="py-1 px-2.5 text-emerald-700 font-bold" x-text="df.new"></td>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </div>

            <div class="flex justify-end pt-3 border-t border-slate-200">
                <button type="button" @click="logModalOpen = false" class="px-5 py-2 text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl">
                    Tutup
                </button>
            </div>
        </div>
    </div>

</div>
