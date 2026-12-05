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
    window.dtsModalManager = dtsModalManager;
