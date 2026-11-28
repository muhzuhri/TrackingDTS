import { readJsonScript, refreshIcons } from '../../utils/dom.js';

/**
 * Komponen Alpine.js halaman Ubah Booking CS.
 */
export function editBookingApp() {
    const config = readJsonScript('cs-ubah-booking-config', {});

    return {
        items: Array.isArray(config.items) ? config.items : [],
        dpp: Number(config.dpp || 0),
        fasilitasFtz: Boolean(config.fasilitasFtz),

        calculateCbm(item) {
            const p = parseFloat(item.panjang) || 0;
            const l = parseFloat(item.lebar) || 0;
            const t = parseFloat(item.tinggi) || 0;
            const qtyPkg = parseInt(item.qty_pkg, 10) || 1;
            return (((p * l * t) / 1000000) * qtyPkg).toFixed(3);
        },

        addItem() {
            this.items.push({
                deskripsi: '',
                hs_code: '',
                qty_unit: 1,
                qty_pkg: 1,
                jenis_kemasan: 'PKG',
                panjang: 0,
                lebar: 0,
                tinggi: 0,
                berat: 0,
                shipping_marks: '',
            });
            refreshIcons(this);
        },

        removeItem(index) {
            if (this.items.length > 1) {
                this.items.splice(index, 1);
            }
        },

        get totalUnits() {
            return this.items.reduce((sum, it) => sum + (parseInt(it.qty_unit, 10) || 0), 0);
        },

        get totalPkgs() {
            return this.items.reduce((sum, it) => sum + (parseInt(it.qty_pkg, 10) || 0), 0);
        },

        get totalBerat() {
            return this.items.reduce((sum, it) => sum + (parseFloat(it.berat) || 0), 0);
        },

        get totalVolume() {
            return this.items.reduce((sum, it) => sum + parseFloat(this.calculateCbm(it)), 0);
        },

        get calculatedPpn() {
            if (this.fasilitasFtz) return 0;
            return Math.round((parseFloat(this.dpp) || 0) * 0.11);
        },

        get totalTagihan() {
            return (parseFloat(this.dpp) || 0) + this.calculatedPpn;
        },
    };
}

window.editBookingApp = editBookingApp;
