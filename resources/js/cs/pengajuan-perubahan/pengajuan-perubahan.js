import { readJsonScript, refreshIcons } from '../../utils/dom.js';

/**
 * Komponen Alpine.js halaman Status Pengajuan Perubahan CS.
 */
export function csChangeRequestModal() {
    const registry = readJsonScript('cs-change-requests-data', {});
    window.dtsCsChangeRequests = registry;

    return {
        changeRequests: registry,
        detailModalOpen: false,
        activeCr: null,

        init() {
            refreshIcons(this);
        },

        openDetailModal(crOrId) {
            let cr =
                crOrId && typeof crOrId === 'object'
                    ? crOrId
                    : this.changeRequests[crOrId] || window.dtsCsChangeRequests?.[crOrId] || null;

            if (cr) {
                if (typeof cr.changed_fields === 'string') {
                    try { cr.changed_fields = JSON.parse(cr.changed_fields); } catch (e) { cr.changed_fields = []; }
                }
                cr.changed_fields = Array.isArray(cr.changed_fields) ? cr.changed_fields : [];

                if (typeof cr.previous_data === 'string') {
                    try { cr.previous_data = JSON.parse(cr.previous_data); } catch (e) { cr.previous_data = null; }
                }
                cr.previous_data = cr.previous_data && typeof cr.previous_data === 'object' ? cr.previous_data : null;

                if (typeof cr.proposed_data === 'string') {
                    try { cr.proposed_data = JSON.parse(cr.proposed_data); } catch (e) { cr.proposed_data = null; }
                }
                cr.proposed_data = cr.proposed_data && typeof cr.proposed_data === 'object' ? cr.proposed_data : null;
            }

            this.activeCr = cr;
            this.detailModalOpen = true;
            refreshIcons(this);
        },

        getChangedFields(cr) {
            const target = cr || this.activeCr;
            if (!target || !target.changed_fields) return [];
            let cf = target.changed_fields;
            if (typeof cf === 'string') {
                try { cf = JSON.parse(cf); } catch (e) { cf = []; }
            }
            return Array.isArray(cf) ? cf : [];
        },

        formatDt(val) {
            if (!val) return '-';
            const d = new Date(val);
            if (Number.isNaN(d.getTime())) return String(val);
            return (
                d.toLocaleString('id-ID', {
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit',
                }) + ' WIB'
            );
        },

        statusLabel() {
            if (!this.activeCr) return '-';
            const map = {
                approved: 'Disetujui Manager',
                rejected: 'Ditolak Manager',
                pending_manager: 'Menunggu Persetujuan Manager',
                pending_admin: 'Menunggu Verifikasi Admin',
            };
            return map[this.activeCr.status] || this.activeCr.status;
        },

        statusTextClass() {
            if (!this.activeCr) return 'text-slate-700';
            const map = {
                approved: 'text-emerald-700',
                rejected: 'text-rose-700',
                pending_manager: 'text-indigo-700',
                pending_admin: 'text-amber-700',
            };
            return map[this.activeCr.status] || 'text-slate-700';
        },
    };
}

window.csChangeRequestModal = csChangeRequestModal;
