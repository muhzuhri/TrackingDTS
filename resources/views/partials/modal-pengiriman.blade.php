<script>
    window.dtsFmtRp = window.dtsFmtRp || function(val) {
        const num = Number(val || 0);
        return 'Rp ' + num.toLocaleString('id-ID');
    };
    window.dtsFmtDate = window.dtsFmtDate || function(val) {
        if (!val) return '-';
        const d = new Date(val);
        if (isNaN(d.getTime())) return String(val).substring(0, 10);
        return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
    };
    window.dtsFmtDateTime = window.dtsFmtDateTime || function(val) {
        if (!val) return '-';
        const d = new Date(val);
        if (isNaN(d.getTime())) return String(val);
        return d.toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit' }) + ' WIB';
    };
    window.openDtsModal = function(type, shipment) {
        window.dispatchEvent(new CustomEvent('dts-modal', { detail: { type, shipment } }));
    };

    function dtsModalManager() {
        return {
            detailModalOpen: false,
            revisionModalOpen: false,
            logModalOpen: false,
            activeShipment: null,

            parseDiffs(fields) {
                if (!fields) return [];
                if (typeof fields === 'string') {
                    try { fields = JSON.parse(fields); } catch(e) { return []; }
                }
                return Array.isArray(fields) ? fields : [];
            },

            initModalListener() {
                window.addEventListener('dts-modal', (e) => {
                    const { type, shipment } = e.detail || {};
                    this.activeShipment = shipment;
                    this.detailModalOpen = (type === 'detail');
                    this.revisionModalOpen = (type === 'revisions');
                    this.logModalOpen = (type === 'log');
                    this.$nextTick(() => {
                        if (window.lucide) lucide.createIcons();
                    });
                });
            },

            getApprovedRevisions() {
                if (!this.activeShipment || !Array.isArray(this.activeShipment.change_requests)) return [];
                return this.activeShipment.change_requests.filter(cr => cr.status === 'approved');
            },

            getAllChangeRequests() {
                if (!this.activeShipment || !Array.isArray(this.activeShipment.change_requests)) return [];
                return this.activeShipment.change_requests;
            },

            getAuditTimeline() {
                if (!this.activeShipment) return [];
                const events = [];
                const s = this.activeShipment;

                // 1. Booking Awal
                events.push({
                    sortTime: new Date(s.created_at).getTime(),
                    badge: 'BOOKING DIBUAT',
                    badgeClass: 'bg-blue-50 text-blue-700 border-blue-200',
                    dotClass: 'bg-blue-600',
                    title: 'Pendaftaran Booking Kargo Baru (' + s.no_resi + ')',
                    actor: (s.creator ? s.creator.name : 'Customer Service') + ' (Role: CS)',
                    time: window.dtsFmtDateTime(s.created_at),
                    location: s.port_of_loading || s.kota_asal || 'Batam Hub',
                    note: 'Pengirim: ' + s.pengirim_nama + ' → Penerima: ' + s.penerima_nama + ' | Tarif Awal/Aktif tercatat.',
                    diffs: []
                });

                // 2. Tahapan Tiap Change Request (CS -> Admin -> Manager)
                const crs = Array.isArray(s.change_requests) ? s.change_requests : [];
                crs.forEach((cr) => {
                    const ticket = '#CR-' + String(cr.id).padStart(4, '0');
                    const reqName = cr.requester ? cr.requester.name : 'Customer Service';

                    events.push({
                        sortTime: new Date(cr.created_at).getTime(),
                        badge: 'PENGAJUAN REVISI (CS)',
                        badgeClass: 'bg-amber-50 text-amber-800 border-amber-200',
                        dotClass: 'bg-amber-500',
                        title: 'Pengajuan ' + (cr.cs_request_type === 'delete' ? 'Pembatalan' : 'Perubahan Data') + ' ' + ticket,
                        actor: reqName + ' (Role: CS)',
                        time: window.dtsFmtDateTime(cr.created_at),
                        location: 'Customer Service Office',
                        note: 'Alasan / Pesan CS: "' + (cr.cs_message || '-') + '"',
                        diffs: []
                    });

                    if (cr.reviewed_by_admin || cr.admin_notes) {
                        const revName = cr.reviewer ? cr.reviewer.name : 'Admin Operasional';
                        const revTime = cr.reviewed_at || cr.updated_at;
                        events.push({
                            sortTime: new Date(revTime).getTime(),
                            badge: 'DRAFT & UBAH DATA (ADMIN)',
                            badgeClass: 'bg-indigo-50 text-indigo-800 border-indigo-200',
                            dotClass: 'bg-indigo-600',
                            title: 'Verifikasi & Penyusunan Draft Revisi ' + ticket,
                            actor: revName + ' (Role: Admin Operasional)',
                            time: window.dtsFmtDateTime(revTime),
                            location: 'Admin Ops Office',
                            note: 'Catatan Admin: ' + (cr.admin_notes || '-'),
                            diffs: Array.isArray(cr.changed_fields) ? cr.changed_fields : []
                        });
                    }

                    if (cr.approved_by_manager || cr.status === 'approved' || cr.status === 'rejected') {
                        const appName = cr.approver ? cr.approver.name : 'General Manager';
                        const appTime = cr.approved_at || cr.updated_at;
                        const isApp = cr.status === 'approved';
                        events.push({
                            sortTime: new Date(appTime).getTime(),
                            badge: isApp ? 'DISETUJUI (MANAGER)' : 'DITOLAK (MANAGER)',
                            badgeClass: isApp ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-rose-50 text-rose-800 border-rose-200',
                            dotClass: isApp ? 'bg-emerald-600' : 'bg-rose-600',
                            title: (isApp ? 'Persetujuan Final & Eksekusi Revisi ' : 'Penolakan Pengajuan ') + ticket,
                            actor: appName + ' (Role: General Manager)',
                            time: window.dtsFmtDateTime(appTime),
                            location: 'Head Office Executive',
                            note: 'Keputusan Manager: ' + (cr.manager_notes || '-'),
                            diffs: isApp && Array.isArray(cr.changed_fields) ? cr.changed_fields : []
                        });
                    }
                });

                // 3. Shipment Operational History
                const hist = Array.isArray(s.history) ? s.history : [];
                hist.forEach((h) => {
                    events.push({
                        sortTime: new Date(h.created_at).getTime(),
                        badge: 'LOG OPERASIONAL',
                        badgeClass: 'bg-slate-100 text-slate-700 border-slate-200',
                        dotClass: 'bg-slate-500',
                        title: h.status || 'Update Status',
                        actor: (h.updated_by || 'Sistem DTS'),
                        time: window.dtsFmtDateTime(h.created_at),
                        location: h.lokasi || '-',
                        note: h.keterangan || '-',
                        diffs: []
                    });
                });

                // Sort descending newest first
                return events.sort((a, b) => b.sortTime - a.sortTime);
            }
        };
    }
</script>

<div x-data="dtsModalManager()" x-init="initModalListener()">

    <!-- 1. MODAL DETAIL INFORMASI LENGKAP & CATATAN REVISI -->
    <div x-show="detailModalOpen"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
        <div class="bg-white rounded-2xl max-w-4xl w-full p-6 space-y-5 shadow-2xl border border-slate-200 my-8"
             @click.outside="detailModalOpen = false">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                        <i data-lucide="info" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Detail Informasi Lengkap Pengiriman</h3>
                        <p class="text-xs text-slate-500" x-text="activeShipment ? ('No. Resi: ' + activeShipment.no_resi + ' • Seluruh data inputan & catatan revisi') : ''"></p>
                    </div>
                </div>
                <button type="button" @click="detailModalOpen = false" class="p-1.5 text-slate-400 hover:text-slate-700 rounded-lg hover:bg-slate-100">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="max-h-[75vh] overflow-y-auto pr-1 space-y-5">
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
                                <div>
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
                                <div>
                                    <span class="text-[10px] text-slate-400 uppercase font-bold block">Diajukan CS:</span>
                                    <strong class="text-slate-800" x-text="rev.requester ? rev.requester.name : 'CS'"></strong>
                                    <span class="block text-[10px] text-slate-400" x-text="window.dtsFmtDateTime(rev.created_at)"></span>
                                    <p class="text-slate-600 italic mt-0.5" x-text="'&ldquo;' + rev.cs_message + '&rdquo;'"></p>
                                </div>
                                <div>
                                    <span class="text-[10px] text-slate-400 uppercase font-bold block">Diubah Admin:</span>
                                    <strong class="text-slate-800" x-text="rev.reviewer ? rev.reviewer.name : 'Admin'"></strong>
                                    <span class="block text-[10px] text-slate-400" x-text="window.dtsFmtDateTime(rev.reviewed_at || rev.updated_at)"></span>
                                    <p class="text-slate-600 mt-0.5" x-text="rev.admin_notes || '-'"></p>
                                </div>
                                <div>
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
         class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
        <div class="bg-white rounded-2xl max-w-3xl w-full p-6 space-y-5 shadow-2xl border border-slate-200 my-8"
             @click.outside="revisionModalOpen = false">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                        <i data-lucide="files" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Riwayat Revisi & Arsip Dokumen Sebelumnya</h3>
                        <p class="text-xs text-slate-500" x-text="activeShipment ? ('No. Resi: ' + activeShipment.no_resi + ' • Dokumen versi lama & dokumen hasil revisi terbaru') : ''"></p>
                    </div>
                </div>
                <button type="button" @click="revisionModalOpen = false" class="p-1.5 text-slate-400 hover:text-slate-700 rounded-lg hover:bg-slate-100">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="max-h-[70vh] overflow-y-auto pr-1 space-y-4">
                <!-- Dokumen Aktif / Terbaru Hasil Revisi -->
                <div class="p-4 rounded-xl bg-emerald-50/70 border border-emerald-200 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-emerald-900 flex items-center gap-1.5">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600"></i>
                            Dokumen Versi Terbaru (Aktif Hasil Revisi)
                        </span>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-emerald-600 text-white">VERSI TERBARU</span>
                    </div>
                    <p class="text-[11px] text-emerald-800">Dokumen ini sudah menggunakan data hasil revisi terbaru. Untuk rincian detail perubahan, lihat Detail Informasi atau tabel revisi di bawah.</p>
                    <div class="flex flex-wrap gap-2 pt-1" x-show="activeShipment">
                        <a :href="activeShipment ? ('/print/resi/' + activeShipment.id) : '#'" target="_blank"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold bg-white hover:bg-emerald-100 text-slate-800 border border-emerald-300 shadow-2xs">
                            <i data-lucide="printer" class="w-3.5 h-3.5 text-emerald-700"></i> Resi Terbaru (PDF)
                        </a>
                        <a :href="activeShipment ? ('/print/invoice/' + activeShipment.id) : '#'" target="_blank"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold border shadow-2xs transition-colors"
                           :class="activeShipment && activeShipment.invoice_status === 'approved' ? 'bg-white hover:bg-emerald-100 text-slate-800 border-emerald-300' : 'bg-amber-50 hover:bg-amber-100 text-amber-900 border-amber-300'">
                            <i data-lucide="file-text" class="w-3.5 h-3.5" :class="activeShipment && activeShipment.invoice_status === 'approved' ? 'text-emerald-700' : 'text-amber-700'"></i>
                            <span x-text="activeShipment && activeShipment.invoice_status === 'approved' ? 'Invoice Terbaru (PDF)' : 'Invoice (Pending Approval)'"></span>
                        </a>
                        <a :href="activeShipment ? ('/print/customs/' + activeShipment.id) : '#'" target="_blank"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold bg-white hover:bg-emerald-100 text-slate-800 border border-emerald-300 shadow-2xs">
                            <i data-lucide="shield-check" class="w-3.5 h-3.5 text-emerald-700"></i> Pajak PPJK Terbaru (PDF)
                        </a>
                    </div>
                </div>

                <!-- Daftar Revisi & Dokumen Versi Sebelumnya -->
                <template x-for="(rev, rIdx) in getApprovedRevisions()" :key="rev.id">
                    <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2">
                            <div>
                                <span class="text-xs font-extrabold text-slate-900" x-text="'Arsip Sebelum Revisi #' + (getApprovedRevisions().length - rIdx) + ' (Tiket #CR-' + String(rev.id).padStart(4, '0') + ')'"></span>
                                <span class="block text-[11px] text-slate-500" x-text="'Direvisi pada: ' + window.dtsFmtDateTime(rev.approved_at || rev.updated_at)"></span>
                            </div>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-200 text-slate-700">ARSIP DOKUMEN LAMA</span>
                        </div>

                        <div class="text-[11px] text-slate-600 space-y-0.5">
                            <p>Pemohon (CS): <strong x-text="rev.requester ? rev.requester.name : 'CS'"></strong> &bull; Pengubah (Admin): <strong x-text="rev.reviewer ? rev.reviewer.name : 'Admin'"></strong> &bull; Disetujui (Manager): <strong x-text="rev.approver ? rev.approver.name : 'Manager'"></strong></p>
                            <p class="italic text-slate-500" x-text="'Alasan CS: &ldquo;' + rev.cs_message + '&rdquo;'"></p>
                        </div>

                        <template x-if="parseDiffs(rev.changed_fields).length > 0">
                            <div class="bg-white border border-slate-200 rounded-lg overflow-hidden">
                                <table class="w-full text-left text-[11px]">
                                    <thead class="bg-slate-100 text-slate-700 text-[10px] uppercase">
                                        <tr>
                                            <th class="py-1.5 px-2.5">Perubahan</th>
                                            <th class="py-1.5 px-2.5">Sebelum Revisi</th>
                                            <th class="py-1.5 px-2.5">Sesudah Revisi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <template x-for="(df, dIdx) in parseDiffs(rev.changed_fields)" :key="dIdx">
                                            <tr>
                                                <td class="py-1.5 px-2.5 font-semibold" x-text="df.label"></td>
                                                <td class="py-1.5 px-2.5 text-rose-700" x-text="df.old"></td>
                                                <td class="py-1.5 px-2.5 text-emerald-700 font-bold" x-text="df.new"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </template>

                        <!-- Tombol Buka Dokumen Versi Sebelum Revisi -->
                        <div class="pt-1" x-show="rev.previous_data && activeShipment">
                            <span class="text-[10px] font-bold uppercase text-slate-500 block mb-1.5">Buka / Cetak Dokumen Versi Sebelum Revisi Ini:</span>
                            <div class="flex flex-wrap gap-2">
                                <a :href="activeShipment ? ('/print/resi/' + activeShipment.id + '?rev=' + rev.id) : '#'" target="_blank"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-white hover:bg-slate-100 text-slate-700 border border-slate-300">
                                    <i data-lucide="printer" class="w-3.5 h-3.5"></i> Resi Versi Lama (PDF)
                                </a>
                                <a :href="activeShipment ? ('/print/invoice/' + activeShipment.id + '?rev=' + rev.id) : '#'" target="_blank"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-white hover:bg-slate-100 text-slate-700 border border-slate-300">
                                    <i data-lucide="file-text" class="w-3.5 h-3.5"></i> Invoice Versi Lama (PDF)
                                </a>
                                <a :href="activeShipment ? ('/print/customs/' + activeShipment.id + '?rev=' + rev.id) : '#'" target="_blank"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-white hover:bg-slate-100 text-slate-700 border border-slate-300">
                                    <i data-lucide="shield-check" class="w-3.5 h-3.5"></i> Pajak PPJK Versi Lama (PDF)
                                </a>
                            </div>
                        </div>
                    </div>
                </template>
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
         class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
        <div class="bg-white rounded-2xl max-w-3xl w-full p-6 space-y-5 shadow-2xl border border-slate-200 my-8"
             @click.outside="logModalOpen = false">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center">
                        <i data-lucide="clipboard-list" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Riwayat Log Audit & Aktivitas Lengkap</h3>
                        <p class="text-xs text-slate-500" x-text="activeShipment ? ('No. Resi: ' + activeShipment.no_resi + ' • Jejak pengaju revisi, pengubah data, penyetuju, tanggal & waktu') : ''"></p>
                    </div>
                </div>
                <button type="button" @click="logModalOpen = false" class="p-1.5 text-slate-400 hover:text-slate-700 rounded-lg hover:bg-slate-100">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="max-h-[70vh] overflow-y-auto pr-2">
                <div class="relative pl-6 space-y-4 before:absolute before:left-2.5 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200">
                    <template x-for="(ev, eIdx) in getAuditTimeline()" :key="eIdx">
                        <div class="relative bg-slate-50/70 border border-slate-200 rounded-xl p-3.5 space-y-1.5">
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
