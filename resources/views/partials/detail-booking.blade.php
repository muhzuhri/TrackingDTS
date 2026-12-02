@php
    $s = $var ?? 'detailShipment';
@endphp
<template x-if="{{ $s }}">
<div class="space-y-4 text-xs">
    <!-- Ringkasan Status & Identitas Utama -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 p-3.5 rounded-xl bg-slate-50 border border-slate-200">
        <div>
            <span class="text-[10px] font-bold uppercase text-slate-400 block">No. Resi</span>
            <span class="font-extrabold text-blue-700 text-sm tabular-nums" x-text="{{ $s }}.no_resi"></span>
        </div>
        <div>
            <span class="text-[10px] font-bold uppercase text-slate-400 block">Tanggal Dibuat & Input Oleh</span>
            <span class="font-semibold text-slate-800 block" x-text="window.dtsFmtDateTime({{ $s }}.created_at)"></span>
            <span class="text-[10px] text-slate-500" x-text="'CS: ' + ({{ $s }}.creator ? {{ $s }}.creator.name : 'Customer Service')"></span>
        </div>
        <div>
            <span class="text-[10px] font-bold uppercase text-slate-400 block">Status Pengiriman</span>
            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 mt-0.5" x-text="{{ $s }}.status"></span>
            <span class="block text-[10px] text-slate-500 mt-0.5" x-text="'BC: ' + ({{ $s }}.status_bea_cukai || 'Pending')"></span>
        </div>
        <div>
            <span class="text-[10px] font-bold uppercase text-slate-400 block">Tagihan & Pembayaran</span>
            <span class="font-extrabold text-slate-900 text-sm tabular-nums" x-text="window.dtsFmtRp({{ $s }}.total_tarif)"></span>
            <span class="block text-[10px] font-bold mt-0.5"
                  :class="{{ $s }}.payment && {{ $s }}.payment.status_pembayaran === 'Paid' ? 'text-emerald-600' : 'text-rose-600'"
                  x-text="{{ $s }}.payment && {{ $s }}.payment.status_pembayaran === 'Paid' ? 'PAID / LUNAS' : 'UNPAID'"></span>
        </div>
    </div>

    <!-- Pengirim, Penerima & Vendor -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <!-- Pengirim -->
        <div class="p-3.5 rounded-xl border border-slate-200 bg-white space-y-1">
            <span class="text-[10px] font-bold uppercase tracking-wider text-blue-700 block border-b border-slate-100 pb-1 mb-1">1. Pengirim / Shipper</span>
            <p class="font-bold text-slate-900" x-text="{{ $s }}.pengirim_nama || '-'"></p>
            <p class="text-[11px] text-slate-600">PIC: <strong x-text="{{ $s }}.pengirim_pic || '-'"></strong> &bull; Telp: <strong x-text="{{ $s }}.pengirim_telepon || '-'"></strong></p>
            <p class="text-[11px] text-slate-600 font-mono" x-show="{{ $s }}.pengirim_npwp">NPWP: <span x-text="{{ $s }}.pengirim_npwp"></span></p>
            <p class="text-[11px] text-slate-700 leading-snug" x-text="{{ $s }}.pengirim_alamat || '-'"></p>
            <p class="text-[10px] text-slate-500" x-text="[{{ $s }}.pengirim_kelurahan, {{ $s }}.pengirim_kecamatan, {{ $s }}.pengirim_kota, {{ $s }}.pengirim_provinsi, {{ $s }}.pengirim_kodepos].filter(Boolean).join(', ')"></p>
        </div>

        <!-- Penerima -->
        <div class="p-3.5 rounded-xl border border-slate-200 bg-white space-y-1">
            <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 block border-b border-slate-100 pb-1 mb-1">2. Penerima / Consignee</span>
            <p class="font-bold text-slate-900" x-text="{{ $s }}.penerima_nama || '-'"></p>
            <p class="text-[11px] text-slate-600">PIC: <strong x-text="{{ $s }}.penerima_pic || '-'"></strong> &bull; Telp: <strong x-text="{{ $s }}.penerima_telepon || '-'"></strong></p>
            <p class="text-[11px] text-slate-600 font-mono" x-show="{{ $s }}.penerima_npwp">NPWP: <span x-text="{{ $s }}.penerima_npwp"></span></p>
            <p class="text-[11px] text-slate-700 leading-snug" x-text="{{ $s }}.penerima_alamat || '-'"></p>
            <p class="text-[10px] text-slate-500" x-text="[{{ $s }}.penerima_kelurahan, {{ $s }}.penerima_kecamatan, {{ $s }}.penerima_kota, {{ $s }}.penerima_provinsi, {{ $s }}.penerima_kodepos].filter(Boolean).join(', ')"></p>
        </div>
    </div>

    <!-- Vendor Third-Party (jika aktif) -->
    <template x-if="{{ $s }}.is_vendor">
        <div class="p-3.5 rounded-xl border border-blue-200 bg-blue-50/40 space-y-1">
            <span class="text-[10px] font-bold uppercase tracking-wider text-blue-800 block border-b border-blue-200 pb-1 mb-1">3. Pihak Penagihan Vendor (Third-Party Bill To)</span>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-[11px]">
                <div>
                    <p class="font-bold text-slate-900" x-text="{{ $s }}.vendor_nama || '-'"></p>
                    <p class="text-slate-600">NPWP: <strong class="font-mono" x-text="{{ $s }}.vendor_npwp || '-'"></strong></p>
                    <p class="text-slate-600">PIC: <strong x-text="{{ $s }}.vendor_pic || '-'"></strong> &bull; Telp: <strong x-text="{{ $s }}.vendor_telepon || '-'"></strong></p>
                </div>
                <div>
                    <p class="text-slate-700 leading-snug" x-text="{{ $s }}.vendor_alamat || '-'"></p>
                    <p class="text-[10px] text-slate-500" x-text="[{{ $s }}.vendor_kelurahan, {{ $s }}.vendor_kecamatan, {{ $s }}.vendor_kota, {{ $s }}.vendor_provinsi, {{ $s }}.vendor_kodepos].filter(Boolean).join(', ')"></p>
                </div>
            </div>
        </div>
    </template>

    <!-- Layanan Freight, Rute, Armada, Jadwal & Kontainer -->
    <div class="p-3.5 rounded-xl border border-slate-200 bg-white space-y-2.5">
        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-700 block border-b border-slate-100 pb-1">4. Layanan Freight, Rute, Dokumen & Kontainer</span>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-[11px]">
            <div>
                <span class="text-slate-400 block text-[10px]">Moda Layanan</span>
                <strong class="text-slate-900" x-text="{{ $s }}.moda_layanan || '-'"></strong>
            </div>
            <div>
                <span class="text-slate-400 block text-[10px]">Kota / Hub Asal &rarr; Tujuan</span>
                <strong class="text-slate-900" x-text="({{ $s }}.kota_asal || '-') + ' → ' + ({{ $s }}.kota_tujuan || '-')"></strong>
            </div>
            <div>
                <span class="text-slate-400 block text-[10px]">Port of Loading &rarr; Discharge</span>
                <strong class="text-slate-900" x-text="({{ $s }}.port_of_loading || '-') + ' → ' + ({{ $s }}.port_of_discharge || '-')"></strong>
            </div>
            <div>
                <span class="text-slate-400 block text-[10px]">Vessel / Kapal & Voyage</span>
                <strong class="text-slate-900" x-text="({{ $s }}.nama_kapal || '-') + ({{ $s }}.no_voyage ? ' (' + {{ $s }}.no_voyage + ')' : '')"></strong>
            </div>
            <div>
                <span class="text-slate-400 block text-[10px]">Nomor Penawaran DTS</span>
                <strong class="font-mono text-slate-900" x-text="{{ $s }}.nomor_penawaran || '-'"></strong>
                <template x-if="{{ $s }}.file_penawaran">
                    <a :href="'/storage/' + {{ $s }}.file_penawaran" target="_blank"
                       class="inline-flex items-center gap-1 mt-1 text-[10px] font-bold text-blue-700 bg-blue-50 hover:bg-blue-100 px-2 py-0.5 rounded border border-blue-200 transition-colors">
                        <i data-lucide="file-text" class="w-3 h-3"></i> Berkas Penawaran
                    </a>
                </template>
            </div>
            <div>
                <span class="text-slate-400 block text-[10px]">No. PO Pelanggan</span>
                <strong class="font-mono text-slate-900" x-text="{{ $s }}.no_po_pelanggan || '-'"></strong>
                <template x-if="{{ $s }}.file_po_pelanggan">
                    <a :href="'/storage/' + {{ $s }}.file_po_pelanggan" target="_blank"
                       class="inline-flex items-center gap-1 mt-1 text-[10px] font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 px-2 py-0.5 rounded border border-emerald-200 transition-colors">
                        <i data-lucide="paperclip" class="w-3 h-3"></i> Berkas PO
                    </a>
                </template>
            </div>
            <div>
                <span class="text-slate-400 block text-[10px]">No. Invoice Pelanggan</span>
                <strong class="font-mono text-slate-900" x-text="{{ $s }}.no_invoice_pelanggan || '-'"></strong>
            </div>
            <div>
                <span class="text-slate-400 block text-[10px]">No. B/L & Faktur Pajak</span>
                <strong class="font-mono text-slate-900" x-text="({{ $s }}.no_bl || '-') + ' / ' + ({{ $s }}.no_faktur_pajak || '-')"></strong>
            </div>
            <div>
                <span class="text-slate-400 block text-[10px]">No. SIPDEC &amp; Izin Dishub</span>
                <strong class="font-mono text-amber-700" x-text="({{ $s }}.no_sipdec || '-') + ' / ' + ({{ $s }}.no_surat_dishub || '-')"></strong>
            </div>
            <div>
                <span class="text-slate-400 block text-[10px]">No. SPPB (Bea Cukai)</span>
                <strong class="font-mono text-blue-700" x-text="{{ $s }}.no_sppb || '-'"></strong>
            </div>
            <div>
                <span class="text-slate-400 block text-[10px]">Tgl Berangkat / Tiba / Tempo</span>
                <span class="font-mono text-slate-800 block" x-text="'ETD: ' + window.dtsFmtDate({{ $s }}.etd) + ' | ETA: ' + window.dtsFmtDate({{ $s }}.eta)"></span>
                <span class="font-mono text-rose-700 font-semibold" x-text="'Tempo: ' + window.dtsFmtDate({{ $s }}.tanggal_jatuh_tempo)"></span>
            </div>
        </div>

        <template x-if="{{ $s }}.no_kontainer || {{ $s }}.ukuran_kontainer">
            <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 text-[11px] flex flex-wrap gap-4">
                <span>Ukuran: <strong x-text="{{ $s }}.ukuran_kontainer || '-'"></strong></span>
                <span>Jumlah Unit: <strong x-text="({{ $s }}.jumlah_kontainer || 0) + ' Kontainer'"></strong></span>
                <span>Daftar No. Kontainer: <strong class="font-mono text-indigo-700" x-text="{{ $s }}.no_kontainer || '-'"></strong></span>
            </div>
        </template>
    </div>

    <!-- Daftar Barang -->
    <div class="rounded-xl border border-slate-200 overflow-hidden bg-white">
        <div class="px-3.5 py-2 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-700">5. Rincian Daftar Barang Kargo</span>
            <span class="text-[11px] font-bold text-slate-700 font-mono"
                  x-text="'Total: ' + ({{ $s }}.total_pcs || 0) + ' Koli | ' + Number({{ $s }}.total_berat || 0).toLocaleString('id-ID') + ' Kg | ' + Number({{ $s }}.total_volume || 0).toFixed(3) + ' CBM'"></span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-[11px]">
                <thead class="bg-slate-50/60 border-b border-slate-200 text-slate-600 uppercase text-[10px]">
                    <tr>
                        <th class="py-2 px-3 w-10 text-center">No</th>
                        <th class="py-2 px-3">Deskripsi Barang</th>
                        <th class="py-2 px-3 text-center">Qty</th>
                        <th class="py-2 px-3 text-center">Dimensi (P &times; L &times; T cm)</th>
                        <th class="py-2 px-3 text-right">Berat (Kg)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="(it, idx) in ({{ $s }}.items || [])" :key="it.id || idx">
                        <tr>
                            <td class="py-2 px-3 text-center text-slate-400 font-mono" x-text="idx + 1"></td>
                            <td class="py-2 px-3 text-slate-900">
                                <span class="font-semibold block" x-text="it.deskripsi"></span>
                                <template x-if="it.jenis_barang === 'Dangerous Goods'">
                                    <span class="inline-flex items-center gap-1 text-[10px] font-bold text-amber-700 bg-amber-50 px-1.5 py-0.5 rounded border border-amber-200 mt-0.5">
                                        <i data-lucide="alert-triangle" class="w-3 h-3 text-amber-600"></i>
                                        <span x-text="'DG: ' + (it.dg_class || 'Dangerous Goods')"></span>
                                    </span>
                                </template>
                            </td>
                            <td class="py-2 px-3 text-center font-mono" x-text="(it.qty || it.qty_pkg || 1) + ' Koli'"></td>
                            <td class="py-2 px-3 text-center font-mono text-slate-500"
                                x-text="(it.panjang > 0 || it.lebar > 0 || it.tinggi > 0) ? (it.panjang + ' × ' + it.lebar + ' × ' + it.tinggi) : '-'"></td>
                            <td class="py-2 px-3 text-right font-mono font-bold text-slate-800" x-text="Number(it.berat || 0).toLocaleString('id-ID') + ' Kg'"></td>
                        </tr>
                    </template>
                    <template x-if="!{{ $s }}.items || {{ $s }}.items.length === 0">
                        <tr><td colspan="5" class="py-3 text-center text-slate-400">Tidak ada rincian item.</td></tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Rincian Keuangan, Jasa PPJK & Pajak Kepabeanan -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <!-- Tagihan Invoice -->
        <div class="p-3.5 rounded-xl border border-slate-200 bg-white space-y-1.5 text-[11px]">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-700 block border-b border-slate-100 pb-1">6. Rincian Tagihan Invoice & Jasa</span>
            <div class="flex justify-between">
                <span class="text-slate-500">Tarif Jasa Ekspedisi / Freight:</span>
                <strong class="font-mono text-slate-900" x-text="window.dtsFmtRp({{ $s }}.tarif_freight || 0)"></strong>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">Jasa Dokumen Kepabeanan (PPJK):</span>
                <strong class="font-mono text-slate-900" x-text="window.dtsFmtRp({{ $s }}.jasa_dokumen || 0)"></strong>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">DPP / Subtotal Jasa:</span>
                <strong class="font-mono text-slate-900" x-text="window.dtsFmtRp({{ $s }}.dpp || 0)"></strong>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">Fasilitas PPN FTZ 070:</span>
                <strong :class="{{ $s }}.fasilitas_ftz ? 'text-emerald-700' : 'text-slate-700'"
                        x-text="{{ $s }}.fasilitas_ftz ? 'Bebas PPN (FTZ PP 41/2021)' : 'PPN Dipungut'"></strong>
            </div>
            <div class="flex justify-between border-t border-slate-200 pt-1.5 font-extrabold text-xs">
                <span class="text-slate-800">TOTAL TAGIHAN INVOICE:</span>
                <span class="font-mono text-blue-700" x-text="window.dtsFmtRp({{ $s }}.total_tarif || 0)"></span>
            </div>
        </div>

        <!-- Pajak Pabean (BM, PPH, PPN) -->
        <div class="p-3.5 rounded-xl border border-amber-200 bg-amber-50/30 space-y-1.5 text-[11px]">
            <span class="text-[10px] font-bold uppercase tracking-wider text-amber-900 block border-b border-amber-200 pb-1">7. Pungutan Pajak Kepabeanan (Lembar PPJK)</span>
            <div class="flex justify-between">
                <span class="text-slate-600" x-text="'Bea Masuk (BM ' + ({{ $s }}.persen_bm || 0) + '% dari Rp ' + Number({{ $s }}.harga_bm || 0).toLocaleString('id-ID') + '):'"></span>
                <strong class="font-mono text-amber-900" x-text="window.dtsFmtRp({{ $s }}.total_bm || 0)"></strong>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-600" x-text="'PPH (' + ({{ $s }}.persen_pph || 0) + '% dari Rp ' + Number({{ $s }}.harga_pph || 0).toLocaleString('id-ID') + '):'"></span>
                <strong class="font-mono text-purple-900" x-text="window.dtsFmtRp({{ $s }}.total_pph || 0)"></strong>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-600" x-text="'PPN Pabean (' + ({{ $s }}.persen_ppn || 0) + '%):'"></span>
                <strong class="font-mono text-blue-900" x-text="{{ $s }}.fasilitas_ftz ? 'Rp 0 (Bebas FTZ)' : window.dtsFmtRp({{ $s }}.total_ppn || 0)"></strong>
            </div>
            <div class="flex justify-between border-t border-amber-200 pt-1.5 font-extrabold text-xs">
                <span class="text-amber-950">TOTAL PUNGUTAN PABEAN:</span>
                <span class="font-mono text-amber-900" x-text="window.dtsFmtRp((Number({{ $s }}.total_bm || 0) + Number({{ $s }}.total_pph || 0) + Number({{ $s }}.total_ppn || 0)))"></span>
            </div>
        </div>
    </div>
</div>
</template>
