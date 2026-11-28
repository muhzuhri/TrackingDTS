@php
if (!function_exists('terbilangRupiah')) {
    function terbilangRupiah($angka) {
        $angka = abs((float)$angka);
        $baca = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];
        if ($angka < 12) {
            return $baca[(int)$angka];
        } else if ($angka < 20) {
            return terbilangRupiah($angka - 10) . ' Belas';
        } else if ($angka < 100) {
            $sisa = $angka % 10;
            return terbilangRupiah(intval($angka / 10)) . ' Puluh' . ($sisa > 0 ? ' ' . terbilangRupiah($sisa) : '');
        } else if ($angka < 200) {
            $sisa = $angka - 100;
            return 'Seratus' . ($sisa > 0 ? ' ' . terbilangRupiah($sisa) : '');
        } else if ($angka < 1000) {
            $sisa = $angka % 100;
            return terbilangRupiah(intval($angka / 100)) . ' Ratus' . ($sisa > 0 ? ' ' . terbilangRupiah($sisa) : '');
        } else if ($angka < 2000) {
            $sisa = $angka - 1000;
            return 'Seribu' . ($sisa > 0 ? ' ' . terbilangRupiah($sisa) : '');
        } else if ($angka < 1000000) {
            $sisa = $angka % 1000;
            return terbilangRupiah(intval($angka / 1000)) . ' Ribu' . ($sisa > 0 ? ' ' . terbilangRupiah($sisa) : '');
        } else if ($angka < 1000000000) {
            $sisa = fmod($angka, 1000000);
            return terbilangRupiah(intval($angka / 1000000)) . ' Juta' . ($sisa > 0 ? ' ' . terbilangRupiah($sisa) : '');
        } else if ($angka < 1000000000000) {
            $sisa = fmod($angka, 1000000000);
            return terbilangRupiah(intval($angka / 1000000000)) . ' Miliar' . ($sisa > 0 ? ' ' . terbilangRupiah($sisa) : '');
        } else {
            return 'Nilai Terlalu Besar';
        }
    }
}
$dpp = $shipment->dpp ?? ($shipment->fasilitas_ftz ? $shipment->total_tarif : round($shipment->total_tarif / 1.11, 2));
$ppn = $shipment->ppn ?? ($shipment->fasilitas_ftz ? 0 : ($shipment->total_tarif - $dpp));
$total = $shipment->total_tarif;
$terbilang = trim(preg_replace('/\s+/', ' ', terbilangRupiah($total))) . ' Rupiah';

// Format Nomor Invoice Sesuai Pola: 076-DTS/BTH/INV/XI/2026
$dateObj = $shipment->created_at ? \Carbon\Carbon::parse($shipment->created_at) : now();
$romawiBulan = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
$bulanRomawi = $romawiBulan[$dateObj->format('n')] ?? 'XI';
$tahunInv = $dateObj->format('Y');
$serialNo = str_pad(substr(preg_replace('/[^0-9]/', '', $shipment->no_resi) ?? (string)$shipment->id, -3), 3, '0', STR_PAD_LEFT);
$formattedInvoiceNo = "{$serialNo}-DTS/BTH/INV/{$bulanRomawi}/{$tahunInv}";

$freightAmt = $shipment->tarif_freight > 0 ? $shipment->tarif_freight : ($shipment->dpp - ($shipment->jasa_dokumen ?? 0));
$dokAmt = $shipment->jasa_dokumen ?? 0;

$approvedRevisionsCount = 0;
$revisionCollection = $shipment->relationLoaded('changeRequests')
    ? $shipment->changeRequests
    : (method_exists($shipment, 'changeRequests') ? $shipment->changeRequests()->get() : collect());

if (isset($revisionInfo) && $revisionInfo) {
    $approvedRevisionsCount = $revisionCollection
        ->where('status', 'approved')
        ->where('id', '<', $revisionInfo->id)
        ->count();
} else {
    $approvedRevisionsCount = $revisionCollection
        ->where('status', 'approved')
        ->count();
}
$batamZoneInvoiceDesc = method_exists($shipment, 'batamZoneInvoiceText')
    ? $shipment->batamZoneInvoiceText()
    : null;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>INVOICE_{{ str_replace(['/', ' '], '_', $formattedInvoiceNo) }}</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, Helvetica, sans-serif;
            color: #111;
        }

        body {
            background-color: #525659;
            padding: 24px 0;
        }

        /* Top Toolbar seperti PDF Viewer Adobe / Chrome */
        .pdf-viewer-bar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 48px;
            background-color: #323639;
            color: #f1f1f1;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 16px;
            z-index: 1000;
            box-shadow: 0 2px 5px rgba(0,0,0,0.3);
            font-size: 13px;
        }

        .pdf-title {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
            color: #e8eaed;
        }

        .btn-action {
            background: #474b4e;
            color: #fff;
            border: 1px solid #5f6368;
            padding: 6px 14px;
            font-size: 12px;
            cursor: pointer;
            border-radius: 4px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-action:hover {
            background: #5f6368;
        }
        .btn-primary {
            background: #1a73e8;
            border-color: #1a73e8;
        }
        .btn-primary:hover {
            background: #1557b0;
        }

        /* Kertas Lembar Dokumen Fisik A4 Asli */
        .page-container {
            width: 210mm;
            max-width: 210mm;
            min-height: 297mm;
            padding: 16mm 20mm;
            margin: 30px auto 20px auto;
            background: #ffffff;
            box-shadow: 0 4px 15px rgba(0,0,0,0.35);
            font-size: 10.5pt;
            line-height: 1.35;
        }

        /* Layout Dokumen Nyata Hitam Putih */
        table {
            width: 100%;
            border-collapse: collapse;
        }

        .header-table td {
            vertical-align: top;
        }

        .logo-img {
            width: 68px;
            height: auto;
            object-fit: contain;
        }

        .company-name {
            font-size: 14pt;
            font-weight: bold;
            letter-spacing: -0.2px;
        }

        .company-sub {
            font-size: 8.5pt;
            color: #333;
            margin-top: 2px;
            line-height: 1.25;
        }

        .divider-thick {
            border-top: 2px solid #000;
            margin: 12px 0 16px 0;
        }

        .info-grid {
            width: 100%;
            margin-bottom: 16px;
        }
        .info-grid td {
            vertical-align: top;
            font-size: 9.5pt;
            line-height: 1.35;
        }

        .label {
            font-size: 8pt;
            text-transform: uppercase;
            font-weight: bold;
            color: #333;
            margin-bottom: 3px;
        }

        /* Tabel Standar Transaksi Faktur Nyata */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin: 16px 0;
        }
        .items-table th {
            border-top: 1.5px solid #000;
            border-bottom: 1.5px solid #000;
            padding: 8px 8px;
            font-size: 9pt;
            text-align: left;
            font-weight: bold;
            background: #fafafa;
        }
        .items-table td {
            border-bottom: 1px solid #ccc;
            padding: 10px 8px;
            font-size: 9pt;
            vertical-align: top;
            line-height: 1.35;
        }

        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .bold { font-weight: bold; }

        .total-section {
            width: 100%;
            margin-top: 8px;
        }
        .total-section td {
            padding: 5px 8px;
            font-size: 9.5pt;
        }

        .terbilang-box {
            border: 1px solid #777;
            padding: 9px 12px;
            font-size: 9pt;
            margin: 14px 0 16px 0;
            background: #fff;
        }

        .sign-table {
            width: 100%;
            margin-top: 18px;
        }
        .sign-table td {
            vertical-align: top;
            font-size: 9pt;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 0;
            }
            html, body {
                background: none !important;
                padding: 0 !important;
                margin: 0 !important;
                height: 100%;
            }
            .pdf-viewer-bar {
                display: none !important;
            }
            .page-container {
                margin: 0 !important;
                padding: 14mm 18mm !important;
                box-shadow: none !important;
                width: 100% !important;
                max-width: 100% !important;
                min-height: auto !important;
                page-break-after: avoid !important;
                page-break-inside: avoid !important;
            }
        }
    </style>
</head>
<body>

    <!-- PDF Viewer Controls Toolbar -->
    <div class="pdf-viewer-bar">
        <div class="pdf-title">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
            <span>INVOICE_{{ str_replace(['/', ' '], '_', $formattedInvoiceNo) }}.pdf</span>
            <span style="color:#9aa0a6; font-size:11px;">(1 / 1 Halaman)</span>
            @if(isset($revisionInfo) && $revisionInfo)
                <span style="background:#b45309; color:#fff; padding:2px 8px; border-radius:4px; font-size:11px; font-weight:bold;">
                    ARSIP VERSI LAMA (SEBELUM REVISI #CR-{{ str_pad($revisionInfo->id, 4, '0', STR_PAD_LEFT) }})
                </span>
            @endif
        </div>
        <div style="display:flex; gap:8px;">
            <a href="{{ route('dashboard.cs.shipments') }}" class="btn-action">
                &larr; Tutup & Kembali
            </a>
            <button onclick="window.print()" class="btn-action btn-primary">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                Cetak / Download PDF
            </button>
        </div>
    </div>

    <!-- Kertas Dokumen Cetak Fisik -->
    <div class="page-container">

        <!-- KOP SURAT RESMI -->
        <table class="header-table">
            <tr>
                <td style="width: 75px;">
                    <img src="{{ asset('images/logo-dts.png') }}" class="logo-img" alt="Logo DTS">
                </td>
                <td style="padding-left: 10px;">
                    <div class="company-name">PT. DINAMIK TRANSINDO SOLUSI</div>
                    <div class="company-sub">
                        Freight Forwarding, Intermodal Logistics & Customs Clearance Batam FTZ<br>
                        Ruko Nasa Sentosa Blok C Nomor 16 RT. 000  Belian, Batam Kota, Kepulauan Riau<br>
                        Telp: 081364449039 &bull; Email: sales@dinamiktransindo.com 
                    </div>
                </td>
                <td style="width: 250px; text-align: right; vertical-align: top;">
                    <div style="font-size: 14pt; font-weight: bold; letter-spacing: 0.5px; margin-bottom: 6px;">COMMERCIAL INVOICE</div>
                    <table style="width: 100%; border-collapse: collapse; font-size: 8.5pt; font-family: Arial, sans-serif;">
                        <tr>
                            <td style="text-align: right; padding: 1.5px 0; width: 35%; font-weight: bold; color: #222;">INV NO</td>
                            <td style="text-align: center; width: 8%; font-weight: bold;">:</td>
                            <td style="text-align: left; padding: 1.5px 0; width: 57%; font-weight: bold;">{{ $formattedInvoiceNo }}</td>
                        </tr>
                        <tr>
                            <td style="text-align: right; padding: 1.5px 0; font-weight: bold; color: #222;">Date</td>
                            <td style="text-align: center; font-weight: bold;">:</td>
                            <td style="text-align: left; padding: 1.5px 0;">{{ $dateObj->format('d-F-Y') }}</td>
                        </tr>
                        <tr>
                            <td style="text-align: right; padding: 1.5px 0; font-weight: bold; color: #222;">BY</td>
                            <td style="text-align: center; font-weight: bold;">:</td>
                            <td style="text-align: left; padding: 1.5px 0; text-transform: uppercase;">{{ str_contains(strtolower($shipment->moda_layanan), 'darat') ? 'INLAND' : (str_contains(strtolower($shipment->moda_layanan), 'udara') ? 'AIR' : 'SEA FREIGHT') }}</td>
                        </tr>
                        @if($approvedRevisionsCount > 0)
                        <tr>
                            <td style="text-align: right; padding: 1.5px 0; font-weight: bold; color: #222;">No. Revisi</td>
                            <td style="text-align: center; font-weight: bold;">:</td>
                            <td style="text-align: left; padding: 1.5px 0; font-weight: bold;">{{ str_pad($approvedRevisionsCount, 3, '0', STR_PAD_LEFT) }}</td>
                        </tr>
                        @endif
                    </table>
                </td>
            </tr>
        </table>

        <div class="divider-thick"></div>

        <!-- INFO PENAGIHAN & PENGIRIMAN -->
        <table class="info-grid">
            <tr>
                <td style="width: 55%; padding-right: 25px;">
                    <div class="label">TAGIHAN KEPADA (BILL TO):</div>
                    @if($shipment->is_vendor && $shipment->vendor_nama)
                        <div class="bold" style="font-size: 10.5pt;">{{ $shipment->vendor_nama }}</div>
                        @if($shipment->vendor_npwp) <div>NPWP: {{ $shipment->vendor_npwp }}</div> @endif
                        @if($shipment->vendor_pic) <div>Attn: {{ $shipment->vendor_pic }}</div> @endif
                        <div>{{ $shipment->vendor_alamat }}</div>
                        @if($shipment->vendor_kota)
                            <div>{{ implode(', ', array_filter([$shipment->vendor_kecamatan, $shipment->vendor_kota, $shipment->vendor_provinsi])) }} {{ $shipment->vendor_kodepos }}</div>
                        @endif
                        @if($shipment->vendor_telepon) <div>Telp: {{ $shipment->vendor_telepon }}</div> @endif
                        <div style="margin-top: 5px; font-size: 8pt; color: #444;">(Billed through Vendor / Third-Party Agent)</div>
                    @else
                        <div class="bold" style="font-size: 10.5pt;">{{ $shipment->pengirim_nama }}</div>
                        @if($shipment->pengirim_npwp) <div>NPWP: {{ $shipment->pengirim_npwp }}</div> @endif
                        @if($shipment->pengirim_pic) <div>Attn: {{ $shipment->pengirim_pic }}</div> @endif
                        <div>{{ $shipment->pengirim_alamat }}</div>
                        <div>{{ implode(', ', array_filter([$shipment->pengirim_kecamatan, $shipment->pengirim_kota, $shipment->pengirim_provinsi])) }} {{ $shipment->pengirim_kodepos }}</div>
                        @if($shipment->pengirim_telepon) <div>Telp: {{ $shipment->pengirim_telepon }}</div> @endif
                    @endif
                </td>
                <td style="width: 45%;">
                    <div class="label">REFERENSI PENGIRIMAN:</div>
                    <table style="width:100%; font-size: 9pt;">
                        <tr><td style="width: 110px; color:#555;">No. Resi</td><td>: <strong>{{ $shipment->no_resi }}</strong></td></tr>
                        @if($shipment->no_bl)
                            <tr><td style="color:#555;">No. B/L</td><td>: {{ $shipment->no_bl }}</td></tr>
                        @endif
                        <tr><td style="color:#555;">Rute Port</td><td>: {{ $shipment->port_of_loading ?: $shipment->kota_asal }} &rarr; {{ $shipment->port_of_discharge ?: $shipment->kota_tujuan }}</td></tr>
                        @if($shipment->nama_kapal)
                            <tr><td style="color:#555;">Vessel / Voyage</td><td>: {{ $shipment->nama_kapal }} {{ $shipment->no_voyage ? '('.$shipment->no_voyage.')' : '' }}</td></tr>
                        @endif
                        @if($shipment->no_kontainer)
                            <tr><td style="color:#555;">No. Kontainer</td><td>: {{ $shipment->no_kontainer }}</td></tr>
                        @endif
                        @if($shipment->no_po_pelanggan)
                            <tr><td style="color:#555;">No. PO</td><td>: {{ $shipment->no_po_pelanggan }}</td></tr>
                        @endif
                        <tr><td style="color:#555;">Jatuh Tempo</td><td>: <strong>{{ $shipment->tanggal_jatuh_tempo ? \Carbon\Carbon::parse($shipment->tanggal_jatuh_tempo)->format('d-F-Y') : date('d-F-Y', strtotime('+14 days')) }}</strong></td></tr>
                    </table>
                </td>
            </tr>
        </table>

        <!-- TABEL RINCIAN TAGIHAN -->
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 35px;" class="text-center">NO</th>
                    <th>DESKRIPSI BIAYA / RINCIAN JASA</th>
                    <th style="width: 110px;" class="text-center">KUANTITAS</th>
                    <th style="width: 140px;" class="text-right">JUMLAH (IDR)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="text-center">1</td>
                    <td>
                        @if($shipment->is_batam_local && str_contains((string) $shipment->moda_layanan, 'FCL') && $batamZoneInvoiceDesc)
                            <strong>Jasa Trucking FCL Lokal Batam - {{ $batamZoneInvoiceDesc }}</strong><br>
                            <span style="font-size: 8pt; color: #444;">
                                Rute: {{ $shipment->port_of_loading ?: 'Pelabuhan Batu Ampar' }} &rarr; {{ $shipment->port_of_discharge ?: 'BATAM' }}
                                &bull; Muatan: {{ $shipment->total_pcs }} Koli / {{ number_format($shipment->total_berat, 2) }} Kg
                            </span>
                        @else
                            <strong>Jasa Ekspedisi Pengiriman / Freight ({{ $shipment->moda_layanan }})</strong><br>
                            <span style="font-size: 8pt; color: #444;">
                                Rute: {{ $shipment->port_of_loading ?: $shipment->kota_asal }} ke {{ $shipment->port_of_discharge ?: $shipment->kota_tujuan }}
                                &bull; Muatan: {{ $shipment->total_pcs }} Koli / {{ number_format($shipment->total_berat, 2) }} Kg
                            </span>
                        @endif
                    </td>
                    <td class="text-center">
                        @if($shipment->is_batam_local && str_contains((string) $shipment->moda_layanan, 'FCL'))
                            {{ max(1, (int) ($shipment->jumlah_kontainer ?: 1)) }} Kontainer
                        @else
                            {{ $shipment->total_pcs }} Koli
                        @endif
                    </td>
                    <td class="text-right bold">{{ number_format($freightAmt, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td class="text-center">2</td>
                    <td>
                        <strong>Jasa Dokumen Kepabeanan (PPJK) & Handling Batam FTZ</strong><br>
                        <span style="font-size: 8pt; color: #444;">Pengurusan dokumen administrasi pengeluaran kargo pelabuhan</span>
                    </td>
                    <td class="text-center">1 Berkas</td>
                    <td class="text-right bold">
                        {{ $dokAmt > 0 ? number_format($dokAmt, 0, ',', '.') : '0' }}
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- TOTAL PENAGIHAN -->
        <table class="total-section">
            <tr>
                <td style="width: 55%;"></td>
                <td style="width: 45%;">
                    <table style="width: 100%;">
                        <tr>
                            <td style="padding: 3px 0;">Subtotal Jasa</td>
                            <td class="text-right" style="padding: 3px 0;">Rp {{ number_format($total, 0, ',', '.') }}</td>
                        </tr>
                        @if(!$shipment->fasilitas_ftz && $ppn > 0)
                        <tr>
                            <td style="padding: 3px 0; color: #555;">PPN (11%)</td>
                            <td class="text-right" style="padding: 3px 0;">Rp {{ number_format($ppn, 0, ',', '.') }}</td>
                        </tr>
                        @endif
                        <tr style="border-top: 1.5px solid #000; font-weight: bold; font-size: 11pt;">
                            <td style="padding: 6px 0;">TOTAL TAGIHAN</td>
                            <td class="text-right" style="padding: 6px 0;">Rp {{ number_format($total, 0, ',', '.') }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <!-- TERBILANG -->
        <div class="terbilang-box">
            <strong>Terbilang: <i>{{ $terbilang }} </i></strong>
        </div>

        <!-- TANDA TANGAN & REKENING PEMBAYARAN -->
        <table class="sign-table">
            <tr>
                <td style="width: 58%; padding-right: 18px;">
                    <div style="border: 1px solid #888; padding: 10px 12px; font-size: 8.5pt; line-height: 1.45; background: #fff;">
                        <div style="font-weight: bold; margin-bottom: 4px; border-bottom: 1px solid #ddd; padding-bottom: 3px;">
                            PEMBAYARAN DITRANSFER KE:
                        </div>
                        <table style="width: 100%; border-collapse: collapse; font-size: 8.5pt;">
                            <tr>
                                <td style="width: 118px; padding: 1.5px 0; color: #333;">Metode Pembayaran</td>
                                <td style="width: 10px; padding: 1.5px 0;">:</td>
                                <td style="padding: 1.5px 0; font-weight: bold;">Transfer Bank (Virtual Account)</td>
                            </tr>
                            <tr>
                                <td style="padding: 1.5px 0; color: #333;">Bank Mandiri</td>
                                <td style="padding: 1.5px 0;">:</td>
                                <td style="padding: 1.5px 0; font-weight: bold;">1090505282525</td>
                            </tr>
                            <tr>
                                <td style="padding: 1.5px 0; color: #333;">Bank BCA</td>
                                <td style="padding: 1.5px 0;">:</td>
                                <td style="padding: 1.5px 0; font-weight: bold;">7455572525</td>
                            </tr>
                            <tr>
                                <td style="padding: 1.5px 0; color: #333;">Atas Nama (A/N)</td>
                                <td style="padding: 1.5px 0;">:</td>
                                <td style="padding: 1.5px 0; font-weight: bold;">PT. DINAMIK TRANSINDO SOLUSI</td>
                            </tr>
                        </table>
                    </div>

                    <!-- NPWP Perusahaan -->
                    <div style="margin-top: 10px;">
                        <img src="{{ asset('images/npwp.jpeg') }}" alt="NPWP PT. Dinamik Transindo Solusi" style="width: 230px; max-width: 100%; height: auto; border: 1px solid #999; display: block;">
                    </div>
                </td>
                <td style="width: 42%; text-align: center; vertical-align: top; padding-top: 6px;">
                    <div>Batam, {{ date('d F Y') }}</div>
                    <div class="bold" style="margin-top: 2px;">PT. DINAMIK TRANSINDO SOLUSI</div>
                    <div style="height: 68px;"></div>
                    <div class="bold" style="text-decoration: underline;">( HENDRA GUNAWAN, S.E. )</div>
                    <div style="font-size: 8.5pt; color: #444;">Finance & Commercial Dept.</div>
                </td>
            </tr>
        </table>

    </div>

</body>
</html>
