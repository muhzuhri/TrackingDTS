<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $shipment->no_resi }}</title>

    <style>
        /* Standar Halaman Cetak A4: Margin 0 untuk MENGHILANGKAN URL 127.0.0.1 dan Header/Footer Browser */
        @page {
            size: A4 portrait;
            margin: 0; /* Hapus otomatis header & footer URL bawaan browser */
        }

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

        /* Top Toolbar PDF Viewer (Hanya muncul saat pratinjau di layar) */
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

        /* Kertas Fisik A4 Standar Ekspedisi */
        .page-container {
            position: relative;
            width: 210mm;
            min-height: 297mm;
            height: 297mm;
            padding: 13mm 16mm 12mm 16mm;
            margin: 40px auto 30px auto;
            background: #ffffff;
            box-shadow: 0 4px 15px rgba(0,0,0,0.35);
            font-size: 9.5pt;
            line-height: 1.35;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-sizing: border-box;
            overflow: hidden;
        }

        /* Watermark Latar Belakang Resmi DTS */
        .corporate-watermark {
            position: absolute;
            top: 52%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-28deg);
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
            user-select: none;
            z-index: 1;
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
            width: 190px;
            height: auto;
            opacity: 0.055;
            filter: grayscale(100%);
            -webkit-filter: grayscale(100%);
        }
        .watermark-name {
            font-size: 22pt;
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
            z-index: 2;
            display: flex;
            flex-direction: column;
        }

        .doc-top-body {
            display: flex;
            flex-direction: column;
        }

        .doc-bottom-body {
            margin-top: 16px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        /* KOP SURAT RESMI DTS */
        .kop-table {
            width: 100%;
            margin-bottom: 2px;
        }
        .logo-img {
            width: 95px;
            height: auto;
            max-height: 95px;
            object-fit: contain;
            display: block;
        }

        .company-name {
            font-size: 15.5pt;
            font-weight: 900;
            letter-spacing: 0.8px;
            color: #0f172a;
            line-height: 1.2;
            text-transform: uppercase;
        }
        .company-sub {
            font-size: 8.5pt;
            color: #334155;
            margin-top: 5px;
            line-height: 1.45;
        }

        .divider-thick {
            border-top: 2.5px solid #000;
            margin: 10px 0 12px 0;
        }

        .doc-title {
            text-align: center;
            font-size: 13.5pt;
            font-weight: 800;
            letter-spacing: 2px;
            text-decoration: underline;
            margin-bottom: 12px;
            text-transform: uppercase;
        }

        .box-grid {
            width: 100%;
            margin-bottom: 12px;
        }
        .box-grid td {
            vertical-align: top;
            font-size: 9pt;
            padding: 8px 11px;
            border: 1px solid #000;
            background: transparent !important;
            line-height: 1.4;
        }

        .label {
            font-size: 7.5pt;
            text-transform: uppercase;
            font-weight: bold;
            color: #333;
            margin-bottom: 4px;
            border-bottom: 1px solid #ccc;
            padding-bottom: 2px;
        }

        /* Tabel Rincian Pengapalan & Rute */
        .shipment-meta-table {
            width: 100%;
            border: 1px solid #000;
            font-size: 9pt;
            margin-bottom: 12px;
            background: transparent !important;
        }
        .shipment-meta-table td {
            background: transparent !important;
            padding: 8px 11px;
            line-height: 1.4;
        }

        /* Tabel Kargo Barang Realistis: Transparan agar TIDAK menutupi watermark */
        .cargo-table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0 14px 0;
            background: transparent !important;
        }
        .cargo-table th {
            border: 1px solid #000;
            padding: 8px 9px;
            font-size: 8.5pt;
            text-align: left;
            font-weight: bold;
            background: transparent !important; /* Dibuat transparan agar tidak menutupi watermark */
        }
        .cargo-table td {
            border: 1px solid #000;
            padding: 9px 9px;
            font-size: 9pt;
            vertical-align: top;
            background: transparent !important; /* Dibuat transparan agar tidak menutupi watermark */
            line-height: 1.35;
        }

        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .bold { font-weight: bold; }

        /* Ketentuan Pengiriman */
        .terms-box {
            font-size: 8pt;
            color: #333;
            margin-top: 10px;
            margin-bottom: 14px;
            line-height: 1.4;
            padding: 8px 10px;
            border: 1px dashed #94a3b8;
            background: rgba(248, 250, 252, 0.5) !important;
        }

        /* 4 Tanda Tangan: Ditinggikan agar proporsional di A4 dan leluasa untuk tanda tangan & stempel */
        .sign-grid {
            width: 100%;
            margin-top: 10px;
            margin-bottom: 6px;
            border-collapse: collapse;
            background: transparent !important;
        }
        .sign-grid td {
            border: 1px solid #000;
            width: 25%;
            padding: 8px 8px;
            font-size: 8.5pt;
            text-align: center;
            vertical-align: top;
            height: 115px;
            background: transparent !important;
        }

        /* Footer Informasi Cetak di Bagian Bawah Kiri */
        .print-footer-info {
            margin-top: auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 8pt;
            color: #475569;
            border-top: 1px solid #000;
            padding-top: 6px;
            padding-bottom: 2px;
        }

        @media print {
            body {
                background: none !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .pdf-viewer-bar {
                display: none !important;
            }
            .page-container {
                margin: 0 !important;
                padding: 12mm 15mm 10mm 15mm !important; /* Padding proporsional halaman A4 */
                box-shadow: none !important;
                width: 100% !important;
                max-width: 100% !important;
                min-height: 297mm !important;
                height: 297mm !important;
                box-sizing: border-box !important;
                display: flex !important;
                flex-direction: column !important;
                page-break-after: avoid !important;
                page-break-inside: avoid !important;
            }
            .doc-content {
                display: flex !important;
                flex-direction: column !important;
            }
            .terms-box {
                background: transparent !important;
                border: 1px solid #000 !important;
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
            .cargo-table th, .cargo-table tr, .cargo-table td, .box-grid td, .sign-grid td, .shipment-meta-table td {
                background-color: transparent !important;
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

    <!-- PDF Viewer Toolbar (Hanya Tampil di Browser) -->
    <div class="pdf-viewer-bar">
        <div class="pdf-title">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
            <span>Surat Jalan - {{ $shipment->no_resi }}</span>
            <span style="color:#9aa0a6; font-size:11px;">(1 / 1 Halaman)</span>
            @if(isset($revisionInfo) && $revisionInfo)
                <span style="background:#b45309; color:#fff; padding:2px 8px; border-radius:4px; font-size:11px; font-weight:bold;">
                    ARSIP VERSI LAMA (SEBELUM REVISI #CR-{{ str_pad($revisionInfo->id, 4, '0', STR_PAD_LEFT) }})
                </span>
            @endif
        </div>
        <div style="display:flex; gap:8px;">
            <a href="javascript:window.close()" class="btn-action">
                &larr; Tutup
            </a>
            <button onclick="window.print()" class="btn-action btn-primary">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                Cetak Dokumen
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
            <div class="doc-top-body">
                <!-- KOP SURAT RESMI: LOGO LEBIH BESAR & JUDUL DI TENGAH -->
                <table class="kop-table">
            <tr>
                <td style="width: 105px; vertical-align: middle; text-align: left;">
                    <img src="data:image/jpeg;base64,{{ base64_encode(file_get_contents(public_path('images/logo-dts.jpeg'))) }}" class="logo-img" alt="Logo PT Dinamik Transindo Solusi">
                </td>
                <td style="vertical-align: middle; text-align: center; padding: 0 12px;">
                    <div class="company-name">PT. DINAMIK TRANSINDO SOLUSI</div>
                    <div class="company-sub" style="text-align: left;">
                        Freight Forwarding, Intermodal Logistics &amp; Customs Clearance Batam FTZ<br>
                        Ruko Nasa Sentosa Blok C No. 16, Belian, Batam Kota, Kota Batam, Kepulauan Riau 29432<br>
                        Telepon: 0813-6444-9039 &bull; Email: sales@dinamiktransindo.com
                    </div>
                </td>
                <td style="width: 140px; text-align: right; vertical-align: middle; font-size: 8.5pt;">
                    <div style="font-size: 8pt; color: #475569; text-transform: uppercase; font-weight: bold;">NO. RESI:</div>
                    <div style="font-size: 11pt; font-weight: 800; font-family: monospace; color: #0f172a;">{{ $shipment->no_resi }}</div>
                    <div style="font-size: 8pt; color: #64748b; margin-top: 2px;">Tgl: {{ date('d/m/Y', strtotime($shipment->created_at)) }}</div>
                </td>
            </tr>
        </table>

        <div class="divider-thick"></div>

        <div class="doc-title">SURAT JALAN</div>

        <!-- BOX SHIPPER & CONSIGNEE -->
        <table class="box-grid">
            <tr>
                <td style="width: 50%;">
                    <div class="label">PENGIRIM / SHIPPER:</div>
                    <div class="bold" style="font-size: 9.5pt;">{{ $shipment->pengirim_nama }}</div>
                    @if($shipment->pengirim_pic) <div>Attn (PIC): {{ $shipment->pengirim_pic }}</div> @endif
                    <div>{{ $shipment->pengirim_alamat }}</div>
                    <div>{{ implode(', ', array_filter([$shipment->pengirim_kecamatan, $shipment->pengirim_kota, $shipment->pengirim_provinsi])) }} {{ $shipment->pengirim_kodepos }}</div>
                    <div>Telp: {{ $shipment->pengirim_telepon }}</div>
                </td>
                <td style="width: 50%;">
                    <div class="label">PENERIMA / CONSIGNEE:</div>
                    <div class="bold" style="font-size: 9.5pt;">{{ $shipment->penerima_nama }}</div>
                    @if($shipment->penerima_pic) <div>Attn (PIC): {{ $shipment->penerima_pic }}</div> @endif
                    <div>{{ $shipment->penerima_alamat }}</div>
                    <div>{{ implode(', ', array_filter([$shipment->penerima_kecamatan, $shipment->penerima_kota, $shipment->penerima_provinsi])) }} {{ $shipment->penerima_kodepos }}</div>
                    <div>Telp: {{ $shipment->penerima_telepon }}</div>
                </td>
            </tr>
        </table>

        <!-- RINCIAN PENGAPALAN -->
        <table class="shipment-meta-table">
            <tr>
                <td style="padding: 6px 10px; border-right: 1px solid #ccc; width: 35%;">
                    <span style="color:#555;">Port Loading <span style="font-family: 'DejaVu Sans', sans-serif;">&rarr;</span> Discharge:</span><br>
                    <strong>{{ $shipment->port_of_loading ?: $shipment->kota_asal }} <span style="font-family: 'DejaVu Sans', sans-serif;">&rarr;</span> {{ $shipment->port_of_discharge ?: $shipment->kota_tujuan }}</strong>
                    @if($shipment->is_batam_local && $shipment->zona_batam)
                        <div style="font-size: 7.5pt; color:#333; margin-top:2px;">FCL Lokal Batam ({{ $shipment->zona_batam }})</div>
                    @endif
                </td>
                <td style="padding: 6px 10px; border-right: 1px solid #ccc; width: 25%;">
                    <span style="color:#555;">Moda & Armada:</span><br>
                    <strong>{{ $shipment->moda_layanan }}</strong><br>
                    {{ $shipment->nama_kapal }} {{ $shipment->no_voyage ? '('.$shipment->no_voyage.')' : '' }}
                </td>
                <td style="padding: 6px 10px; border-right: 1px solid #ccc; width: 20%;">
                    <span style="color:#555;">No. Kontainer:</span><br>
                    <strong>{{ $shipment->no_kontainer ?: '-' }}</strong>
                </td>
                <td style="padding: 6px 10px; width: 20%;">
                    <span style="color:#555;">No. PO Klien:</span><br>
                    <strong>{{ $shipment->no_po_pelanggan ?: '-' }}</strong>
                </td>
            </tr>
        </table>

        <!-- TABEL RINCIAN MUATAN FISIK -->
        <table class="cargo-table">
            <thead>
                <tr>
                    <th style="width: 35px;" class="text-center">NO</th>
                    <th>RINCIAN DESKRIPSI BARANG</th>
                    <th style="width: 75px;" class="text-center">JUMLAH</th>
                    @if(str_contains($shipment->moda_layanan, 'FCL'))
                        <th style="width: 110px;" class="text-right">BERAT (KG)</th>
                    @else
                        @php $isLclResi = str_contains($shipment->moda_layanan, 'LCL'); @endphp
                        <th style="width: 55px;" class="text-center">P (CM)</th>
                        <th style="width: 55px;" class="text-center">L (CM)</th>
                        <th style="width: 55px;" class="text-center">T (CM)</th>
                        <th style="width: 75px;" class="text-right">{{ $isLclResi ? 'VOL (M³)' : 'VOL (KG)' }}</th>
                        <th style="width: 80px;" class="text-right">BERAT (KG)</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @php
                    $fmtNum = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.') ?: '0';
                    $isLclResi = str_contains($shipment->moda_layanan, 'LCL');
                    $totalVolResi = 0;
                @endphp
                @forelse($shipment->items as $idx => $it)
                    @php
                        $itemVol = $isLclResi
                            ? (((float) $it->panjang * (float) $it->lebar * (float) $it->tinggi) / 1000000) * (int) $it->qty
                            : (((float) $it->panjang * (float) $it->lebar * (float) $it->tinggi) / 4000) * (int) $it->qty;
                        $totalVolResi += $itemVol;
                    @endphp
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>
                            <strong>{{ $it->deskripsi }}</strong>
                            @if(($it->jenis_barang ?? '') === 'Dangerous Goods')
                                <div style="font-size: 7.5pt; color: #b45309; font-weight: bold; margin-top: 2px;">
                                    &#9888; Dangerous Goods: {{ $it->dg_class ?: 'Klasifikasi Berbahaya' }}
                                </div>
                            @endif
                        </td>
                        <td class="text-center">{{ $it->qty }} Koli</td>
                        @if(str_contains($shipment->moda_layanan, 'FCL'))
                            <td class="text-right">{{ $fmtNum($it->berat) }}</td>
                        @else
                            <td class="text-center">{{ $it->panjang > 0 ? $fmtNum($it->panjang) : '-' }}</td>
                            <td class="text-center">{{ $it->lebar > 0 ? $fmtNum($it->lebar) : '-' }}</td>
                            <td class="text-center">{{ $it->tinggi > 0 ? $fmtNum($it->tinggi) : '-' }}</td>
                            <td class="text-right">{{ $itemVol > 0 ? ($isLclResi ? number_format($itemVol, 2) . ' m³' : round($itemVol)) : '-' }}</td>
                            <td class="text-right">{{ $fmtNum($it->berat) }}</td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td class="text-center">1</td>
                        <td>Muatan Barang Kargo Umum</td>
                        <td class="text-center">{{ $shipment->total_pcs }} Koli</td>
                        @if(str_contains($shipment->moda_layanan, 'FCL'))
                            <td class="text-right">{{ $fmtNum($shipment->total_berat) }}</td>
                        @else
                            <td class="text-center">-</td>
                            <td class="text-center">-</td>
                            <td class="text-center">-</td>
                            <td class="text-center">-</td>
                            <td class="text-right">{{ $fmtNum($shipment->total_berat) }}</td>
                        @endif
                    </tr>
                @endforelse
                <tr style="font-weight: bold;">
                    <td colspan="2" class="text-right">TOTAL MUATAN:</td>
                    <td class="text-center">{{ $shipment->total_pcs }} Koli</td>
                    @if(!str_contains($shipment->moda_layanan, 'FCL'))
                        <td colspan="3" class="text-center">-</td>
                        <td class="text-right">{{ $totalVolResi > 0 ? ($isLclResi ? number_format($totalVolResi, 2) . ' m³' : round($totalVolResi)) : '-' }}</td>
                    @endif
                    <td class="text-right">{{ $fmtNum($shipment->total_berat) }} Kg</td>
                </tr>
            </tbody>
        </table>
        </div> <!-- /doc-top-body -->

        <div class="doc-bottom-body">
        <!-- DOKUMEN KEPABEANAN & PERIZINAN -->
        <table style="width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 8.5pt;">
            <thead>
                <tr style="background: #f3f4f6;">
                    @if(!empty($shipment->jenis_dokumen))
                        <th style="border: 1px solid #000; padding: 5px 8px; text-align: center; font-weight: bold;">Jenis Dokumen</th>
                    @endif
                    <th style="border: 1px solid #000; padding: 5px 8px; text-align: center; font-weight: bold;">No. SPPB</th>
                    <th style="border: 1px solid #000; padding: 5px 8px; text-align: center; font-weight: bold;">No. Dishub</th>
                    <th style="border: 1px solid #000; padding: 5px 8px; text-align: center; font-weight: bold;">No. Ship Dec</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    @if(!empty($shipment->jenis_dokumen))
                        <td style="border: 1px solid #000; padding: 5px 8px; text-align: center; font-weight: bold;">{{ $shipment->jenis_dokumen }}</td>
                    @endif
                    <td style="border: 1px solid #000; padding: 5px 8px; text-align: center;">{{ $shipment->no_sppb ?: '-' }}</td>
                    <td style="border: 1px solid #000; padding: 5px 8px; text-align: center;">{{ $shipment->no_ijin_dishub ?: ($shipment->no_surat_dishub ?: '-') }}</td>
                    <td style="border: 1px solid #000; padding: 5px 8px; text-align: center;">{{ $shipment->no_sipdec ?: '-' }}</td>
                </tr>
            </tbody>
        </table>

        <!-- SYARAT & KETENTUAN PENGIRIMAN -->
        <div class="terms-box">
            <strong>KETENTUAN PENGIRIMAN:</strong><br>
            1. Barang diangkut sesuai dengan perjanjian standar pengangkutan darat, laut, dan udara PT. DINAMIK TRANSINDO SOLUSI.<br>
            2. Penerima wajib memeriksa kondisi fisik kargo sebelum menandatangani bukti terima barang.<br>
            3. Klaim kerusakan/kekurangan barang wajib dicatat pada surat jalan ini saat serah terima di lokasi tujuan kargo.
        </div>

        <!-- 4 TANDA TANGAN PIHAK TERKAIT (Ditinggikan untuk stempel basah & tanda tangan) -->
        <table class="sign-grid">
            <tr>
                <td>
                    <strong>Pengirim / Shipper</strong>
                    <div style="height: 60px;"></div>
                    <div>( .................................... )</div>
                </td>
                <td>
                    <strong>Petugas CS / Gudang</strong>
                    <div style="height: 60px;"></div>
                    <div>( .................................... )</div>
                </td>
                <td>
                    <strong>Driver / Kurir Armada</strong>
                    <div style="height: 60px;"></div>
                    <div>( .................................... )</div>
                </td>
                <td>
                    <strong>Penerima Kargo</strong>
                    <div style="height: 60px;"></div>
                    <div>( .................................... )</div>
                    <div style="font-size: 7.5pt; color:#666; margin-top: 3px;">Tgl: .... / .... / 202...</div>
                </td>
            </tr>
        </table>

        <!-- FOOTER RESMI: WAKTU CETAK SEKARANG DI BAWAH KIRI (TANPA LINK WEB & BEBAS DARI FOOTER BROWSER) -->
        <div class="print-footer-info">
            <div>
                Waktu Cetak: <span id="currentPrintTime">{{ now()->setTimezone('Asia/Jakarta')->translatedFormat('d/m/Y, H:i') }} WIB</span>
            </div>
            <div>
                Sistem Manajemen Logistik Terpadu &bull; PT Dinamik Transindo Solusi
            </div>
        </div>

        </div> <!-- /doc-bottom-body -->
        </div> <!-- /doc-content -->
    </div>

    @vite(['resources/js/print/print.js'])
</body>
</html>
