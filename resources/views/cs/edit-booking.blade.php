@extends('layouts.dashboard')

@section('title', 'Edit Pengiriman ' . $shipment->no_resi . ' - CS DTS')
@section('page_title', 'Edit Data Pengiriman & Kepabeanan FTZ')
@section('page_subtitle', 'Pembaruan data kargo B2B, nomor B/L, faktur pajak 070, dan manifest untuk resi ' . $shipment->no_resi)

@section('content')
<div class="max-w-6xl mx-auto space-y-6"
     x-data="editBookingApp()">

    <!-- Top Action Bar -->
    <div class="flex items-center justify-between pb-2">
        <a href="{{ route('dashboard.cs.shipments') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-600 hover:text-slate-900 transition-colors">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            <span>Kembali ke Data Pengiriman</span>
        </a>
        <div class="flex items-center gap-2">
            <span class="text-xs text-slate-500">Status Saat Ini:</span>
            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                {{ $shipment->status }}
            </span>
        </div>
    </div>

    <!-- Edit Form -->
    <form action="{{ route('dashboard.cs.update', $shipment->id) }}" method="POST" class="space-y-8">
        @csrf
        @method('PUT')

        <!-- SECTION 1: DATA PIHAK PENGIRIM & PENERIMA + DOKUMEN REFERENSI B2B -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs space-y-6">
            <div class="border-b border-slate-100 pb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h3 class="text-base font-bold text-slate-900">1. Data Pihak Shipper & Consignee (B2B)</h3>
                    <p class="text-xs text-slate-500">Legalitas NPWP perusahaan, nama PIC, dan nomor referensi PO/Invoice klien.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- SISI KIRI: PENGIRIM (BATAM FTZ) -->
                <div class="bg-slate-50/80 p-5 rounded-xl border border-slate-200 space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-2">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-blue-700 flex items-center gap-1.5">
                            <i data-lucide="building-2" class="w-4 h-4"></i> Pengirim / Shipper (Batam FTZ)
                        </h4>
                        <span class="text-[10px] text-slate-400 font-semibold">Origin</span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Perusahaan / Shipper *</label>
                        <input type="text" name="pengirim_nama" required value="{{ old('pengirim_nama', $shipment->pengirim_nama) }}" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:ring-2 focus:ring-blue-600">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">NPWP Perusahaan</label>
                            <input type="text" name="pengirim_npwp" value="{{ old('pengirim_npwp', $shipment->pengirim_npwp) }}" placeholder="01.428.910.4-215.000" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama PIC Pengirim</label>
                            <input type="text" name="pengirim_pic" value="{{ old('pengirim_pic', $shipment->pengirim_pic) }}" placeholder="Nama PIC / Bag. Logistik" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">No. WhatsApp / Telepon *</label>
                        <input type="text" name="pengirim_telepon" required value="{{ old('pengirim_telepon', $shipment->pengirim_telepon) }}" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:ring-2 focus:ring-blue-600">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Lengkap *</label>
                        <textarea name="pengirim_alamat" rows="2" required class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:ring-2 focus:ring-blue-600">{{ old('pengirim_alamat', $shipment->pengirim_alamat) }}</textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Provinsi</label>
                            <input type="text" name="pengirim_provinsi" value="{{ old('pengirim_provinsi', $shipment->pengirim_provinsi) }}" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Kabupaten</label>
                            <input type="text" name="pengirim_kota" value="{{ old('pengirim_kota', $shipment->pengirim_kota) }}" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold">
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kecamatan</label>
                            <input type="text" name="pengirim_kecamatan" value="{{ old('pengirim_kecamatan', $shipment->pengirim_kecamatan) }}" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kelurahan</label>
                            <input type="text" name="pengirim_kelurahan" value="{{ old('pengirim_kelurahan', $shipment->pengirim_kelurahan) }}" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kode Pos</label>
                            <input type="text" name="pengirim_kodepos" value="{{ old('pengirim_kodepos', $shipment->pengirim_kodepos) }}" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 tabular-nums">
                        </div>
                    </div>
                </div>

                <!-- SISI KANAN: PENERIMA / KONSINYEE -->
                <div class="bg-slate-50/80 p-5 rounded-xl border border-slate-200 space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-2">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-emerald-700 flex items-center gap-1.5">
                            <i data-lucide="map-pin" class="w-4 h-4"></i> Data Penerima (Konsinyee)
                        </h4>
                        <span class="text-[10px] text-slate-400 font-semibold">Destination</span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Perusahaan / Konsinyee *</label>
                        <input type="text" name="penerima_nama" required value="{{ old('penerima_nama', $shipment->penerima_nama) }}" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:ring-2 focus:ring-blue-600">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">NPWP Penerima</label>
                            <input type="text" name="penerima_npwp" value="{{ old('penerima_npwp', $shipment->penerima_npwp) }}" placeholder="01.000.013.1-093.000" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama PIC Penerima</label>
                            <input type="text" name="penerima_pic" value="{{ old('penerima_pic', $shipment->penerima_pic) }}" placeholder="Nama PIC / Gudang" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">No. WhatsApp / Telepon *</label>
                        <input type="text" name="penerima_telepon" required value="{{ old('penerima_telepon', $shipment->penerima_telepon) }}" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:ring-2 focus:ring-blue-600">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Tujuan Lengkap *</label>
                        <textarea name="penerima_alamat" rows="2" required class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:ring-2 focus:ring-blue-600">{{ old('penerima_alamat', $shipment->penerima_alamat) }}</textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Provinsi</label>
                            <input type="text" name="penerima_provinsi" value="{{ old('penerima_provinsi', $shipment->penerima_provinsi) }}" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Kabupaten</label>
                            <input type="text" name="penerima_kota" value="{{ old('penerima_kota', $shipment->penerima_kota) }}" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kecamatan</label>
                            <input type="text" name="penerima_kecamatan" value="{{ old('penerima_kecamatan', $shipment->penerima_kecamatan) }}" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kelurahan</label>
                            <input type="text" name="penerima_kelurahan" value="{{ old('penerima_kelurahan', $shipment->penerima_kelurahan) }}" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kode Pos</label>
                            <input type="text" name="penerima_kodepos" value="{{ old('penerima_kodepos', $shipment->penerima_kodepos) }}" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 tabular-nums">
                        </div>
                    </div>
                </div>
            </div>

            <!-- DOKUMEN REFERENSI PELANGGAN B2B -->
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nomor PO Pelanggan (Purchase Order)</label>
                    <input type="text" name="no_po_pelanggan" value="{{ old('no_po_pelanggan', $shipment->no_po_pelanggan) }}" placeholder="Contoh: P00005-BTM" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Invoice / Packing List Klien</label>
                    <input type="text" name="no_invoice_pelanggan" value="{{ old('no_invoice_pelanggan', $shipment->no_invoice_pelanggan) }}" placeholder="Contoh: IC/2026/00002" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono">
                </div>
            </div>
        </div>

        <!-- SECTION 2: DETAIL PENGAPALAN & PELABUHAN -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs space-y-6">
            <div class="border-b border-slate-100 pb-3">
                <h3 class="text-base font-bold text-slate-900">2. Rute Pengapalan, Pelabuhan & Bill of Lading</h3>
                <p class="text-xs text-slate-500">Rincian moda, pelabuhan, armada kapal, nomor B/L, dan jadwal pelayaran.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Moda Layanan *</label>
                    <select name="moda_layanan" required class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-bold focus:ring-2 focus:ring-blue-600">
                        <option value="Laut FCL" {{ old('moda_layanan', $shipment->moda_layanan) == 'Laut FCL' ? 'selected' : '' }}>Laut FCL (Full Container)</option>
                        <option value="Laut LCL" {{ old('moda_layanan', $shipment->moda_layanan) == 'Laut LCL' ? 'selected' : '' }}>Laut LCL (Konsolidasi)</option>
                        <option value="Darat" {{ old('moda_layanan', $shipment->moda_layanan) == 'Darat' ? 'selected' : '' }}>Darat (Truk Ro-Ro / Wingbox)</option>
                        <option value="Udara" {{ old('moda_layanan', $shipment->moda_layanan) == 'Udara' ? 'selected' : '' }}>Udara (Air Cargo Express)</option>
                        <option value="Kombinasi" {{ old('moda_layanan', $shipment->moda_layanan) == 'Kombinasi' ? 'selected' : '' }}>Kombinasi Multimoda</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Hub Asal *</label>
                    <input type="text" name="kota_asal" value="{{ old('kota_asal', $shipment->kota_asal) }}" required class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Hub Tujuan *</label>
                    <input type="text" name="kota_tujuan" value="{{ old('kota_tujuan', $shipment->kota_tujuan) }}" required class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Freight Terms</label>
                    <select name="freight_terms" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold">
                        <option value="Freight Prepaid" {{ old('freight_terms', $shipment->freight_terms) == 'Freight Prepaid' ? 'selected' : '' }}>Freight Prepaid (Dibayar Shipper)</option>
                        <option value="Freight Collect" {{ old('freight_terms', $shipment->freight_terms) == 'Freight Collect' ? 'selected' : '' }}>Freight Collect (Dibayar Consignee)</option>
                    </select>
                </div>
            </div>

            <!-- Pelabuhan Spesifik -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Port of Loading (Pelabuhan Muat) *</label>
                    <input type="text" name="port_of_loading" value="{{ old('port_of_loading', $shipment->port_of_loading ?? $shipment->kota_asal) }}" required class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Port of Discharge (Pelabuhan Bongkar) *</label>
                    <input type="text" name="port_of_discharge" value="{{ old('port_of_discharge', $shipment->port_of_discharge ?? $shipment->kota_tujuan) }}" required class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                </div>
            </div>

            <!-- Kapal, Voyage & B/L -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Kapal / Maskapai</label>
                    <input type="text" name="nama_kapal" value="{{ old('nama_kapal', $shipment->nama_kapal) }}" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Voyage / Penerbangan</label>
                    <input type="text" name="no_voyage" value="{{ old('no_voyage', $shipment->no_voyage) }}" placeholder="Contoh: Voy 24/2026" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Bill of Lading (B/L)</label>
                    <input type="text" name="no_bl" value="{{ old('no_bl', $shipment->no_bl) }}" placeholder="Contoh: 1262/SUJ/JKT/XI/2026" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono">
                </div>
            </div>

            <!-- ETD, ETA & Kontainer -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">ETD (Estimasi Berangkat)</label>
                    <input type="date" name="etd" value="{{ old('etd', optional($shipment->etd)->format('Y-m-d')) }}" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 tabular-nums">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">ETA (Estimasi Tiba)</label>
                    <input type="date" name="eta" value="{{ old('eta', optional($shipment->eta)->format('Y-m-d')) }}" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 tabular-nums">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Kontainer</label>
                    <input type="text" name="no_kontainer" value="{{ old('no_kontainer', $shipment->no_kontainer) }}" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono uppercase">
                </div>
            </div>
        </div>

        <!-- SECTION 3: RINCIAN BARANG / KOLI DINAMIS -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between border-b border-slate-100 pb-3 gap-3">
                <div>
                    <h3 class="text-base font-bold text-slate-900">3. Rincian Barang Kargo, Kemasan & HS Code</h3>
                    <p class="text-xs text-slate-500">Edit rincian koli, jenis kemasan (PKG), dimensi, dan shipping marks.</p>
                </div>
                <button type="button" 
                        @click="addItem()" 
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-2xs transition-colors shrink-0">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                    <span>+ Tambah Baris Barang</span>
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-700 uppercase font-bold text-[10px] tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="py-2.5 px-3 min-w-[200px]">Deskripsi Barang *</th>
                            <th class="py-2.5 px-2 w-28">HS Code</th>
                            <th class="py-2.5 px-2 w-20">Qty Unit</th>
                            <th class="py-2.5 px-2 w-20">Qty PKG *</th>
                            <th class="py-2.5 px-2 w-28">Jenis Kemasan</th>
                            <th class="py-2.5 px-2 w-16">P (cm)</th>
                            <th class="py-2.5 px-2 w-16">L (cm)</th>
                            <th class="py-2.5 px-2 w-16">T (cm)</th>
                            <th class="py-2.5 px-2 w-24">GW / Berat (Kg) *</th>
                            <th class="py-2.5 px-3 w-28">CBM ($m^3$)</th>
                            <th class="py-2.5 px-2 text-center w-12">Hapus</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        <template x-for="(item, idx) in items" :key="idx">
                            <tr class="align-top">
                                <td class="py-2.5 px-3 space-y-1.5">
                                    <input type="text" :name="'items[' + idx + '][deskripsi]'" x-model="item.deskripsi" required class="w-full px-2 py-1.5 text-xs border border-slate-300 rounded bg-white font-medium">
                                    <input type="text" :name="'items[' + idx + '][shipping_marks]'" x-model="item.shipping_marks" placeholder="Shipping Marks" class="w-full px-2 py-1 text-[11px] border border-slate-200 rounded bg-slate-50 font-mono">
                                </td>
                                <td class="py-2.5 px-2">
                                    <input type="text" :name="'items[' + idx + '][hs_code]'" x-model="item.hs_code" class="w-full px-2 py-1.5 text-xs border border-slate-300 rounded bg-white font-mono">
                                </td>
                                <td class="py-2.5 px-2">
                                    <input type="number" :name="'items[' + idx + '][qty_unit]'" x-model.number="item.qty_unit" min="1" required class="w-full px-2 py-1.5 text-xs border border-slate-300 rounded bg-white tabular-nums">
                                </td>
                                <td class="py-2.5 px-2">
                                    <input type="number" :name="'items[' + idx + '][qty_pkg]'" x-model.number="item.qty_pkg" min="1" required class="w-full px-2 py-1.5 text-xs border border-slate-300 rounded bg-white font-bold tabular-nums">
                                    <input type="hidden" :name="'items[' + idx + '][qty]'" :value="item.qty_pkg">
                                </td>
                                <td class="py-2.5 px-2">
                                    <select :name="'items[' + idx + '][jenis_kemasan]'" x-model="item.jenis_kemasan" class="w-full px-2 py-1.5 text-xs border border-slate-300 rounded bg-white">
                                        <option value="PKG">PKG (Package)</option>
                                        <option value="Wooden Crate">Wooden Crate</option>
                                        <option value="Pallet">Pallet</option>
                                        <option value="Carton">Carton Box</option>
                                        <option value="Steel Drum">Steel Drum</option>
                                        <option value="Container">Container</option>
                                    </select>
                                </td>
                                <td class="py-2.5 px-2">
                                    <input type="number" :name="'items[' + idx + '][panjang]'" x-model.number="item.panjang" min="0" step="any" class="w-full px-1.5 py-1.5 text-xs border border-slate-300 rounded bg-white tabular-nums">
                                </td>
                                <td class="py-2.5 px-2">
                                    <input type="number" :name="'items[' + idx + '][lebar]'" x-model.number="item.lebar" min="0" step="any" class="w-full px-1.5 py-1.5 text-xs border border-slate-300 rounded bg-white tabular-nums">
                                </td>
                                <td class="py-2.5 px-2">
                                    <input type="number" :name="'items[' + idx + '][tinggi]'" x-model.number="item.tinggi" min="0" step="any" class="w-full px-1.5 py-1.5 text-xs border border-slate-300 rounded bg-white tabular-nums">
                                </td>
                                <td class="py-2.5 px-2">
                                    <input type="number" :name="'items[' + idx + '][berat]'" x-model.number="item.berat" min="0" step="any" required class="w-full px-2 py-1.5 text-xs border border-slate-300 rounded bg-white font-bold tabular-nums">
                                </td>
                                <td class="py-2.5 px-3 font-bold text-slate-800 tabular-nums">
                                    <span x-text="calculateCbm(item) + ' m³'"></span>
                                </td>
                                <td class="py-2.5 px-2 text-center">
                                    <button type="button" @click="removeItem(idx)" :disabled="items.length === 1" class="p-1 rounded text-slate-400 hover:text-rose-600 disabled:opacity-30">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 p-4 rounded-xl bg-slate-50 border border-slate-200">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block">Total Unit:</span>
                    <span class="text-lg font-extrabold text-slate-900 tabular-nums" x-text="totalUnits + ' Unit'"></span>
                </div>
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block">Total Kemasan (PKG):</span>
                    <span class="text-lg font-extrabold text-slate-900 tabular-nums" x-text="totalPkgs + ' PKG'"></span>
                </div>
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block">Total GW (Kg):</span>
                    <span class="text-lg font-extrabold text-blue-700 tabular-nums" x-text="totalBerat.toFixed(2) + ' Kg'"></span>
                </div>
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block">Total CBM:</span>
                    <span class="text-lg font-extrabold text-emerald-700 tabular-nums" x-text="totalVolume.toFixed(3) + ' m³'"></span>
                </div>
            </div>
        </div>

        <!-- SECTION 4: PERHITUNGAN BIAYA & PAJAK FTZ BATAM -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs space-y-6">
            <div class="border-b border-slate-100 pb-3">
                <h3 class="text-base font-bold text-slate-900">4. Perhitungan Biaya Jasa & Fasilitas Pajak FTZ Batam</h3>
                <p class="text-xs text-slate-500">Dasar Pengenaan Pajak (DPP) dan fasilitas bebas PPN (Kode Faktur 070).</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 items-start">
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Dasar Pengenaan Pajak / DPP Jasa (Rp) *</label>
                        <input type="number" name="dpp" x-model.number="dpp" min="0" step="any" required class="w-full px-3 py-2.5 text-sm bg-white border border-slate-300 rounded-lg text-slate-900 font-extrabold tabular-nums focus:ring-2 focus:ring-blue-600">
                    </div>

                    <div class="p-4 rounded-xl bg-emerald-50/70 border border-emerald-200 space-y-2">
                        <label class="flex items-start gap-2.5 cursor-pointer">
                            <input type="checkbox" name="fasilitas_ftz" value="1" x-model="fasilitasFtz" class="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 w-4 h-4">
                            <div>
                                <span class="text-xs font-bold text-emerald-950 block">Fasilitas Bebas Pajak FTZ Batam (PPN Tidak Dipungut)</span>
                                <span class="text-[11px] text-emerald-800 leading-relaxed block mt-0.5">
                                    Faktur Pajak Kode 070 (PPN = Rp 0 Berdasarkan PP No. 41 Tahun 2021).
                                </span>
                            </div>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">No. Seri Faktur Pajak</label>
                            <input type="text" name="no_faktur_pajak" value="{{ old('no_faktur_pajak', $shipment->no_faktur_pajak) }}" placeholder="07002600497719967" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Jatuh Tempo</label>
                            <input type="date" name="tanggal_jatuh_tempo" value="{{ old('tanggal_jatuh_tempo', optional($shipment->tanggal_jatuh_tempo)->format('Y-m-d')) }}" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 tabular-nums">
                        </div>
                    </div>
                </div>

                <div class="bg-slate-50 p-6 rounded-xl border border-slate-200 space-y-4">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700 border-b border-slate-200 pb-2">
                        Ringkasan Tagihan Terupdate
                    </h4>

                    <div class="space-y-2.5 text-xs">
                        <div class="flex items-center justify-between text-slate-600">
                            <span>Dasar Pengenaan Pajak (DPP):</span>
                            <span class="font-bold text-slate-900 font-mono tabular-nums" x-text="'Rp ' + dpp.toLocaleString('id-ID')"></span>
                        </div>

                        <div class="flex items-center justify-between text-slate-600">
                            <span>PPN (11%):</span>
                            <span class="font-bold font-mono tabular-nums"
                                  :class="fasilitasFtz ? 'text-emerald-600' : 'text-slate-900'"
                                  x-text="fasilitasFtz ? 'Rp 0 (Fasilitas FTZ 070)' : 'Rp ' + calculatedPpn.toLocaleString('id-ID')"></span>
                        </div>

                        <div class="pt-3 border-t border-slate-300 flex items-center justify-between">
                            <span class="text-xs font-extrabold uppercase text-slate-800">Total Tagihan (Rp):</span>
                            <span class="text-2xl font-black text-blue-700 font-mono tabular-nums" x-text="'Rp ' + totalTagihan.toLocaleString('id-ID')"></span>
                        </div>
                    </div>

                    <input type="hidden" name="ppn" :value="calculatedPpn">
                    <input type="hidden" name="total_tarif" :value="totalTagihan">
                </div>
            </div>
        </div>

        <!-- TOMBOL SIMPAN -->
        <div class="flex items-center justify-end gap-3 pt-4">
            <a href="{{ route('dashboard.cs.shipments') }}" class="px-5 py-2.5 text-xs font-bold text-slate-600 hover:text-slate-900 rounded-xl border border-slate-300">
                Batal
            </a>
            <button type="submit" class="px-6 py-2.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-md flex items-center gap-2">
                <i data-lucide="check" class="w-4 h-4"></i>
                <span>Simpan Perubahan Pengiriman</span>
            </button>
        </div>
    </form>
</div>

<script>
    function editBookingApp() {
        return {
            items: {!! json_encode($shipment->items->map(function($it) {
                return [
                    'deskripsi' => $it->deskripsi,
                    'hs_code' => $it->hs_code ?? '',
                    'qty_unit' => $it->qty_unit ?? ($it->qty ?? 1),
                    'qty_pkg' => $it->qty_pkg ?? ($it->qty ?? 1),
                    'jenis_kemasan' => $it->jenis_kemasan ?? 'PKG',
                    'panjang' => floatval($it->panjang),
                    'lebar' => floatval($it->lebar),
                    'tinggi' => floatval($it->tinggi),
                    'berat' => floatval($it->berat),
                    'shipping_marks' => $it->shipping_marks ?? '',
                ];
            })) !!},

            dpp: {{ floatval($shipment->dpp > 0 ? $shipment->dpp : $shipment->total_tarif) }},
            fasilitasFtz: {{ $shipment->fasilitas_ftz ? 'true' : 'false' }},

            calculateCbm(item) {
                let p = parseFloat(item.panjang) || 0;
                let l = parseFloat(item.lebar) || 0;
                let t = parseFloat(item.tinggi) || 0;
                let qtyPkg = parseInt(item.qty_pkg) || 1;
                return ((p * l * t / 1000000) * qtyPkg).toFixed(3);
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
                    shipping_marks: ''
                });
            },

            removeItem(index) {
                if (this.items.length > 1) {
                    this.items.splice(index, 1);
                }
            },

            get totalUnits() {
                return this.items.reduce((sum, it) => sum + (parseInt(it.qty_unit) || 0), 0);
            },

            get totalPkgs() {
                return this.items.reduce((sum, it) => sum + (parseInt(it.qty_pkg) || 0), 0);
            },

            get totalBerat() {
                return this.items.reduce((sum, it) => sum + (parseFloat(it.berat) || 0), 0);
            },

            get totalVolume() {
                return this.items.reduce((sum, it) => sum + parseFloat(this.calculateCbm(it)), 0);
            },

            get calculatedPpn() {
                if (this.fasilitasFtz) {
                    return 0;
                }
                return Math.round((parseFloat(this.dpp) || 0) * 0.11);
            },

            get totalTagihan() {
                let d = parseFloat(this.dpp) || 0;
                return d + this.calculatedPpn;
            }
        }
    }
</script>
@endsection
