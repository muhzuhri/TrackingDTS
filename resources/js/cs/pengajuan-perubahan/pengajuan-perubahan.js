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
            this.activeCr =
                crOrId && typeof crOrId === 'object'
                    ? crOrId
                    : this.changeRequests[crOrId] || window.dtsCsChangeRequests?.[crOrId] || null;
            this.detailModalOpen = true;
            refreshIcons(this);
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
