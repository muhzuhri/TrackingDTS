@php
$qtyTotal = max(1, (int) ($shipment->total_pcs ?? 1));
$jenisDoc = trim((string) ($shipment->jenis_dokumen ?? ''));
$ppnNominal = $shipment->fasilitas_ftz ? 0 : (float) ($shipment->total_ppn ?? 0);
if ($jenisDoc === 'PPFTZ 02') {
    $totalPajakPabean = 0;
} elseif ($jenisDoc === 'PPFTZ 03') {
    $totalPajakPabean = $ppnNominal;
} else {
    $totalPajakPabean = (float) ($shipment->total_bm ?? 0) + (float) ($shipment->total_pph ?? 0) + $ppnNominal;
}
$docNo = "BC-DTS/" . date('Ymd', strtotime($shipment->created_at)) . "/" . $shipment->no_resi;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PABEAN_{{ $shipment->no_resi }}</title>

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

        /* Top Toolbar PDF Viewer */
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

        /* Kertas A4 Fisik */
        .page-container {
            position: relative;
            overflow: hidden;
            width: 210mm;
            min-height: 297mm;
            padding: 13mm 16mm 12mm 16mm;
            margin: 40px auto 30px auto;
            background: #ffffff;
            box-shadow: 0 4px 15px rgba(0,0,0,0.35);
            font-size: 9.5pt;
            line-height: 1.35;
        }

        /* Watermark Latar Belakang Resmi DTS */
        .corporate-watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
            user-select: none;
            z-index: 0;
            width: 100%;
            text-align: center;
        }
        .watermark-content {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .watermark-logo {
            width: 165px;
            height: auto;
            opacity: 0.055;
            filter: grayscale(100%);
            -webkit-filter: grayscale(100%);
        }
        .watermark-name {
            font-size: 20pt;
            font-weight: 900;
            letter-spacing: 4px;
            color: rgba(15, 23, 42, 0.065);
            text-transform: uppercase;
            white-space: nowrap;
            font-family: Arial, Helvetica, sans-serif;
        }
        .watermark-tagline {
            font-size: 8.5pt;
            font-weight: 700;
            letter-spacing: 3px;
            color: rgba(15, 23, 42, 0.045);
            text-transform: uppercase;
            white-space: nowrap;
            font-family: Arial, Helvetica, sans-serif;
            margin-top: -4px;
        }

        .doc-content {
            position: relative;
            z-index: 1;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .logo-img {
            width: 65px;
            height: auto;
            object-fit: contain;
        }

        .company-name {
            font-size: 14pt;
            font-weight: bold;
        }
        .company-sub {
            font-size: 8.5pt;
            color: #333;
            margin-top: 2px;
        }

        .divider-thick {
            border-top: 2px solid #000;
            margin: 10px 0 14px 0;
        }

        .doc-title {
            text-align: center;
            font-size: 12pt;
            font-weight: bold;
            letter-spacing: 0.5px;
            text-decoration: underline;
            margin-bottom: 14px;
        }

        .info-grid {
            width: 100%;
            margin-bottom: 16px;
            border: 1px solid #000;
        }
        .info-grid td {
            vertical-align: top;
            font-size: 9pt;
            padding: 8px 10px;
        }

        .label {
            font-size: 8pt;
            text-transform: uppercase;
            font-weight: bold;
            color: #444;
            margin-bottom: 4px;
            border-bottom: 1px solid #ddd;
            padding-bottom: 2px;
        }

        /* Tabel Kepabeanan Realistis */
        .tax-table {
            width: 100%;
            border-collapse: collapse;
            margin: 16px 0;
        }
        .tax-table th {
            border: 1px solid #000;
            padding: 7px 8px;
            font-size: 9pt;
            text-align: left;
            font-weight: bold;
            background: #f7f7f7;
        }
        .tax-table td {
            border: 1px solid #000;
            padding: 8px;
            font-size: 9pt;
            vertical-align: top;
        }

        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .bold { font-weight: bold; }

        .sign-table {
            width: 100%;
            margin-top: 36px;
        }
        .sign-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: 9pt;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 0;
            }
            body {
                background: none !important;
                padding: 0 !important;
            }
            .pdf-viewer-bar {
                display: none !important;
            }
            .page-container {
                margin: 0 !important;
                padding: 12mm 15mm !important;
                box-shadow: none !important;
                width: 100% !important;
                min-height: auto !important;
            }
            .corporate-watermark {
                display: flex !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .watermark-logo {
                opacity: 0.065 !important;
            }
            .watermark-name {
                color: rgba(0, 0, 0, 0.065) !important;
            }
            .watermark-tagline {
                color: rgba(0, 0, 0, 0.045) !important;
            }
            table, tr, th, td, .tax-table th, .tax-table td, .info-grid td {
                background-color: transparent !important;
                background: transparent !important;
            }
        }
    </style>
@if(request()->boolean('embed') || ($isPdfRender ?? false))
<style>
    .no-print, .toolbar, .pdf-viewer-bar { display: none !important; }
    @page { margin: 10mm 12mm !important; }
    body { background: #fff !important; margin: 0 !important; padding: 0 !important; width: 100% !important; }
    .a4-page, .page-container, .page, .invoice-box { width: 100% !important; max-width: 100% !important; min-height: 0 !important; height: auto !important; margin: 0 !important; padding: 0 !important; box-shadow: none !important; border: none !important; }
</style>
@endif
</head>
<body>

    <!-- PDF Viewer Toolbar -->
    <div class="pdf-viewer-bar">
        <div class="pdf-title">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
            <span>LEMBAR_PABEAN_{{ $shipment->no_resi }}.pdf</span>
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

    <!-- Halaman Dokumen A4 -->
    <div class="page-container">

        <!-- Watermark Latar Belakang Resmi (Logo & PT Dinamik Transindo Solusi) -->
        <div class="corporate-watermark">
            <div class="watermark-content">
                <img src="data:image/jpeg;base64,{{ base64_encode(file_get_contents(public_path('images/logo-dts.jpeg'))) }}" class="watermark-logo" alt="Watermark DTS">
                <div class="watermark-name">PT DINAMIK TRANSINDO SOLUSI</div>
                <div class="watermark-tagline">LOGISTICS &bull; FREIGHT FORWARDING &bull; CUSTOMS CLEARANCE</div>
            </div>
        </div>

        <div class="doc-content">

        <!-- KOP SURAT -->
        <table>
            <tr>
                <td style="width: 105px; vertical-align: middle; text-align: left;">
                    <img src="data:image/jpeg;base64,{{ base64_encode(file_get_contents(public_path('images/logo-dts.jpeg'))) }}" style="width: 95px; height: auto; max-height: 95px; object-fit: contain; display: block;" alt="Logo DTS">
                </td>
                <td style="vertical-align: middle; text-align: center; padding: 0 6px;">
                    <div class="company-name" style="font-size: 14pt; font-weight: 900; letter-spacing: 0.5px; color: #0f172a; line-height: 1.2; white-space: nowrap;">PT. DINAMIK TRANSINDO SOLUSI</div>
                    <div class="company-sub" style="font-size: 7.8pt; color: #334155; margin-top: 5px; line-height: 1.45; text-align: left">
                        Freight Forwarding, Intermodal Logistics &amp; Customs Clearance Batam FTZ<br>
                        Ruko Nasa Sentosa Blok C No. 16, Belian, Batam Kota, Kota Batam, Kepulauan Riau 29432<br>
                        Telepon: 0813-6444-9039 &bull; Email: sales@dinamiktransindo.com
                    </div>
                </td>
                <td style="width: 165px; text-align: right; vertical-align: middle; font-size: 8pt;">
                    <div><strong>No. Dokumen:</strong></div>
                    <div style="font-family: monospace; font-weight: bold; font-size: 7.5pt; white-space: nowrap;">{{ $docNo }}</div>
                    <div style="color: #555; margin-top: 3px;">Tgl: {{ date('d F Y', strtotime($shipment->created_at)) }}</div>
                </td>
            </tr>
        </table>

        <div class="divider-thick"></div>

        <div class="doc-title">LEMBAR PERHITUNGAN PUNGUTAN PAJAK PABEAN & BEA MASUK (PPJK)</div>

        <!-- INFO SHIPPER & PENGAPALAN -->
        <table class="info-grid">
            <tr>
                <td style="width: 50%; border-right: 1px solid #000;">
                    <div class="label">PEMILIK BARANG / SHIPPER:</div>
                    <div class="bold" style="font-size: 10pt;">{{ $shipment->pengirim_nama }}</div>
                    @if($shipment->pengirim_npwp) <div>NPWP: {{ $shipment->pengirim_npwp }}</div> @endif
                    @if($shipment->pengirim_pic) <div>PIC: {{ $shipment->pengirim_pic }}</div> @endif
                    <div>{{ $shipment->pengirim_alamat }}</div>
                    <div>Telp: {{ $shipment->pengirim_telepon }}</div>
                </td>
                <td style="width: 50%;">
                    <div class="label">DATA RESI & PENERIMA:</div>
                    <div><strong>No. Resi Pelayaran:</strong> {{ $shipment->no_resi }}</div>
                    <div><strong>Penerima:</strong> {{ $shipment->penerima_nama }} ({{ $shipment->penerima_kota }})</div>
                    <div><strong>Rute:</strong> {{ $shipment->port_of_loading ?: $shipment->kota_asal }} &rarr; {{ $shipment->port_of_discharge ?: $shipment->kota_tujuan }}</div>
                    <div><strong>Total Muatan:</strong> {{ $shipment->total_pcs }} Koli / {{ number_format($shipment->total_berat, 2) }} Kg</div>
                    @if($shipment->no_kontainer)
                        <div><strong>No. Kontainer:</strong> {{ $shipment->no_kontainer }}</div>
                    @endif
                    @if($shipment->no_sppb)
                        <div><strong>No. SPPB Bea Cukai:</strong> {{ $shipment->no_sppb }}</div>
                    @endif
                    @if($shipment->no_sipdec)
                        <div><strong>No. SIPDEC (DG):</strong> {{ $shipment->no_sipdec }}</div>
                    @endif
                    @if($shipment->no_surat_dishub)
                        <div><strong>No. Surat Dishub:</strong> {{ $shipment->no_surat_dishub }}</div>
                    @endif
                </td>
            </tr>
        </table>

        <!-- TABEL RINCIAN PAJAK -->
        <table class="tax-table">
            <thead>
                <tr>
                    <th style="width: 35px;" class="text-center">NO</th>
                    <th>KOMPONEN PUNGUTAN PABEAN</th>
                    <th style="width: 130px;" class="text-right">HARGA BARANG (IDR)</th>
                    <th style="width: 80px;" class="text-center">TARIF (%)</th>
                    <th style="width: 140px;" class="text-right">NILAI PUNGUTAN (IDR)</th>
                </tr>
            </thead>
            <tbody>
                <!-- 1. BM -->
                <tr>
                    <td class="text-center">1</td>
                    <td>
                        <strong>Bea Masuk (BM)</strong><br>
                        <span style="font-size: 8pt; color: #444;">Pungutan bea masuk pengeluaran barang FTZ Batam ke TLDDP</span>
                    </td>
                    <td class="text-right">{{ number_format(($shipment->harga_bm ?? 0) * $qtyTotal, 0, ',', '.') }}</td>
                    <td class="text-center bold">{{ $shipment->persen_bm ?? 7.5 }}%</td>
                    <td class="text-right bold">{{ number_format($shipment->total_bm ?? 0, 0, ',', '.') }}</td>
                </tr>

                <!-- 2. PPH -->
                <tr>
                    <td class="text-center">2</td>
                    <td>
                        <strong>PPH Pasal 22 / 23 Impor</strong><br>
                        <span style="font-size: 8pt; color: #444;">Pajak penghasilan atas transaksi barang pabean</span>
                    </td>
                    <td class="text-right">{{ number_format(($shipment->harga_pph ?? 0) * $qtyTotal, 0, ',', '.') }}</td>
                    <td class="text-center bold">{{ $shipment->persen_pph ?? 2.5 }}%</td>
                    <td class="text-right bold">{{ number_format($shipment->total_pph ?? 0, 0, ',', '.') }}</td>
                </tr>

                <!-- 3. PPN -->
                <tr>
                    <td class="text-center">3</td>
                    <td>
                        <strong>Pajak Pertambahan Nilai (PPN)</strong><br>
                        <span style="font-size: 8pt; color: #444;">
                            @if($shipment->fasilitas_ftz)
                                Fasilitas PP 41/2021 Kawasan Bebas Batam (Dibebaskan / Tidak Dipungut)
                            @else
                                PPN Pabean Resmi
                            @endif
                        </span>
                    </td>
                    <td class="text-right">{{ number_format(($shipment->harga_ppn ?? 0) * $qtyTotal, 0, ',', '.') }}</td>
                    <td class="text-center bold">{{ $shipment->persen_ppn ?? 11 }}%</td>
                    <td class="text-right bold">
                        {{ $shipment->fasilitas_ftz ? '0' : number_format($shipment->total_ppn ?? 0, 0, ',', '.') }}
                    </td>
                </tr>

                <!-- TOTAL PUNGUTAN -->
                <tr style="background: #fafafa; font-weight: bold; border-top: 1.5px solid #000;">
                    <td colspan="4" class="text-right" style="padding: 10px;">
                        TOTAL PUNGUTAN KEPABEANAN
                        @if($jenisDoc === 'PPFTZ 02')
                            (PPFTZ 02 — Tidak Dipungut):
                        @elseif($jenisDoc === 'PPFTZ 03')
                            (PPFTZ 03 — PPN Saja):
                        @else
                            (BM + PPH + PPN):
                        @endif
                    </td>
                    <td class="text-right" style="padding: 10px; font-size: 10.5pt;">Rp {{ number_format($totalPajakPabean, 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>

        <!-- CATATAN PABEAN -->
        <div style="font-size: 8pt; color: #444; border: 1px solid #777; padding: 8px 10px; margin-top: 10px; line-height: 1.35;">
            <strong>CATATAN PETUGAS PPJK:</strong><br>
            Dokumen ini merupakan arsip lembar bukti pungutan bea cukai & pajak pabean yang ditangani oleh divisi kepabeanan PT. Dinamik Transindo Solusi. Nilai di atas merupakan pungutan resmi negara dan <strong>terpisah dari Commercial Invoice ekspedisi kargo</strong>.
        </div>

        <!-- TANDA TANGAN -->
        <table class="sign-table">
            <tr>
                <td>
                    <div>Pemilik Barang / Pengirim</div>
                    <div style="height: 55px;"></div>
                    <div class="bold" style="text-decoration: underline;">( {{ $shipment->pengirim_pic ?: $shipment->pengirim_nama }} )</div>
                    <div style="font-size: 8pt; color: #444;">Shipper Representative</div>
                </td>
                <td>
                    <div>Batam, {{ date('d F Y') }}</div>
                    <div class="bold">PT. Dinamik Transindo Solusi</div>
                    <div style="height: 55px;"></div>
                    <div class="bold" style="text-decoration: underline;">( PPJK )</div>
                    <div style="font-size: 8pt; color: #444;">Customs Broker Dept.</div>
                </td>
            </tr>
        </table>

        <div style="display: flex; justify-content: space-between; align-items: center; font-size: 7.5pt; color: #555; border-top: 1px solid #ccc; padding-top: 6px; margin-top: 16px;">
            <div>
                Waktu Cetak: <span id="currentPrintTime">{{ now()->setTimezone('Asia/Jakarta')->translatedFormat('d/m/Y, H:i') }} WIB</span>
            </div>
            <div>
                Sistem Manajemen Logistik Terpadu &bull; PT Dinamik Transindo Solusi
            </div>
        </div>

        </div> <!-- /doc-content -->
    </div>

    @vite(['resources/js/print/print.js'])

</body>
</html>
