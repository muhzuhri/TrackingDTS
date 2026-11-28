import { readJsonScript, refreshIcons } from '../../utils/dom.js';

/**
 * Komponen Alpine.js halaman Data Pengiriman Customer Service.
 */
export function csPengirimanPage() {
    const registry = readJsonScript('cs-pengiriman-data', {});
    window.dtsShipments = registry;

    return {
        shipments: registry,
        changeModalOpen: false,
        selectedShipment: null,
        requestType: 'update',
        csMessage: '',

        init() {
            refreshIcons(this);
        },

        getShipment(shipmentOrId) {
            if (shipmentOrId && typeof shipmentOrId === 'object') return shipmentOrId;
            return this.shipments[shipmentOrId] || window.dtsShipments?.[shipmentOrId] || null;
        },

        openDtsAction(type, shipmentOrId) {
            const shipment = this.getShipment(shipmentOrId);
            if (shipment && window.openDtsModal) {
                window.openDtsModal(type, shipment);
            }
        },

        openChangeModal(shipmentOrId) {
            this.selectedShipment = this.getShipment(shipmentOrId);
            this.requestType = 'update';
            this.csMessage = '';
            this.changeModalOpen = true;
            refreshIcons(this);
        },
    };
}

window.csPengirimanPage = csPengirimanPage;
