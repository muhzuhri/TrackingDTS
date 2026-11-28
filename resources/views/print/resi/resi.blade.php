<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SURAT_JALAN_{{ $shipment->no_resi }}</title>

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

        /* Kertas Fisik A4 Standar Ekspedisi */
        .page-container {
            width: 210mm;
            min-height: 297mm;
            padding: 18mm 20mm;
            margin: 40px auto 30px auto;
            background: #ffffff;
            box-shadow: 0 4px 15px rgba(0,0,0,0.35);
            font-size: 10.5pt;
            line-height: 1.35;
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
            font-size: 13pt;
            font-weight: bold;
            letter-spacing: 0.5px;
            text-decoration: underline;
            margin-bottom: 12px;
        }

        .box-grid {
            width: 100%;
            margin-bottom: 14px;
        }
        .box-grid td {
            vertical-align: top;
            font-size: 9pt;
            padding: 8px 10px;
            border: 1px solid #000;
        }

        .label {
            font-size: 8pt;
            text-transform: uppercase;
            font-weight: bold;
            color: #333;
            margin-bottom: 4px;
            border-bottom: 1px solid #ccc;
            padding-bottom: 2px;
        }

        /* Tabel Kargo Barang Realistis */
        .cargo-table {
            width: 100%;
            border-collapse: collapse;
            margin: 14px 0;
        }
        .cargo-table th {
            border: 1px solid #000;
            padding: 6px 8px;
            font-size: 8.5pt;
            text-align: left;
            font-weight: bold;
            background: #f7f7f7;
        }
        .cargo-table td {
            border: 1px solid #000;
            padding: 7px 8px;
            font-size: 8.5pt;
            vertical-align: top;
        }

        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .bold { font-weight: bold; }

        .sign-grid {
            width: 100%;
            margin-top: 24px;
            border-collapse: collapse;
        }
        .sign-grid td {
            border: 1px solid #000;
            width: 25%;
            padding: 8px;
            font-size: 8.5pt;
            text-align: center;
            vertical-align: top;
            height: 95px;
        }

        @media print {
            body {
                background: none !important;
                padding: 0 !important;
            }
            .pdf-viewer-bar {
                display: none !important;
            }
            .page-container {
                margin: 0 !important;
                padding: 10mm 15mm !important;
                box-shadow: none !important;
                width: 100% !important;
                min-height: auto !important;
            }
        }
    </style>
</head>
<body>

    <!-- PDF Viewer Toolbar -->
    <div class="pdf-viewer-bar">
        <div class="pdf-title">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
            <span>SURAT_JALAN_{{ $shipment->no_resi }}.pdf</span>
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

        <!-- KOP SURAT -->
        <table>
            <tr>
                <td style="width: 70px; vertical-align: top;">
                    <img src="{{ asset('images/logo-dts.png') }}" class="logo-img" alt="Logo DINAMIK TRANSINDO SOLUSI">
                </td>
                <td style="padding-left: 10px; vertical-align: top;">
                    <div class="company-name">PT. DINAMIK TRANSINDO SOLUSI</div>
                    <div class="company-sub">
                        Freight Forwarding, Intermodal Logistics & Customs Clearance Batam FTZ<br>
                        Ruko Nasa Sentosa Blok C Nomor 16 RT. 000  Belian, Batam Kota, Kepulauan Riau<br>
                        Telp: 081364449039 &bull; Email: sales@dinamiktransindo.com 
                    </div>
                </td>
                <td style="width: 200px; text-align: right; vertical-align: top; font-size: 9pt;">
                    <div><strong>NO. RESI:</strong></div>
                    <div style="font-size: 13pt; font-weight: bold; font-family: monospace;">{{ $shipment->no_resi }}</div>
                    <div style="font-size: 8pt; color: #555; margin-top: 3px;">Tgl: {{ date('d/m/Y', strtotime($shipment->created_at)) }}</div>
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
                    <div class="bold" style="font-size: 10pt;">{{ $shipment->pengirim_nama }}</div>
                    @if($shipment->pengirim_pic) <div>Attn (PIC): {{ $shipment->pengirim_pic }}</div> @endif
                    <div>{{ $shipment->pengirim_alamat }}</div>
                    <div>{{ implode(', ', array_filter([$shipment->pengirim_kecamatan, $shipment->pengirim_kota, $shipment->pengirim_provinsi])) }} {{ $shipment->pengirim_kodepos }}</div>
                    <div>Telp: {{ $shipment->pengirim_telepon }}</div>
                </td>
                <td style="width: 50%;">
                    <div class="label">PENERIMA / CONSIGNEE:</div>
                    <div class="bold" style="font-size: 10pt;">{{ $shipment->penerima_nama }}</div>
                    @if($shipment->penerima_pic) <div>Attn (PIC): {{ $shipment->penerima_pic }}</div> @endif
                    <div>{{ $shipment->penerima_alamat }}</div>
                    <div>{{ implode(', ', array_filter([$shipment->penerima_kecamatan, $shipment->penerima_kota, $shipment->penerima_provinsi])) }} {{ $shipment->penerima_kodepos }}</div>
                    <div>Telp: {{ $shipment->penerima_telepon }}</div>
                </td>
            </tr>
        </table>

        <!-- RINCIAN PENGAPALAN -->
        <table style="width: 100%; border: 1px solid #000; font-size: 8.5pt; margin-bottom: 12px;">
            <tr>
                <td style="padding: 6px 10px; border-right: 1px solid #ccc; width: 35%;">
                    <span style="color:#555;">Port Loading &rarr; Discharge:</span><br>
                    <strong>{{ $shipment->port_of_loading ?: $shipment->kota_asal }} &rarr; {{ $shipment->port_of_discharge ?: $shipment->kota_tujuan }}</strong>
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
                        <th style="width: 60px;" class="text-center">P (CM)</th>
                        <th style="width: 60px;" class="text-center">L (CM)</th>
                        <th style="width: 60px;" class="text-center">T (CM)</th>
                        <th style="width: 85px;" class="text-right">BERAT (KG)</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($shipment->items as $idx => $it)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>
                            <strong>{{ $it->deskripsi }}</strong>
                        </td>
                        <td class="text-center">{{ $it->qty }} Koli</td>
                        @if(str_contains($shipment->moda_layanan, 'FCL'))
                            <td class="text-right">{{ number_format($it->berat, 2) }}</td>
                        @else
                            <td class="text-center">{{ $it->panjang > 0 ? $it->panjang : '-' }}</td>
                            <td class="text-center">{{ $it->lebar > 0 ? $it->lebar : '-' }}</td>
                            <td class="text-center">{{ $it->tinggi > 0 ? $it->tinggi : '-' }}</td>
                            <td class="text-right">{{ number_format($it->berat, 2) }}</td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td class="text-center">1</td>
                        <td>Muatan Barang Kargo Umum</td>
                        <td class="text-center">{{ $shipment->total_pcs }} Koli</td>
                        @if(str_contains($shipment->moda_layanan, 'FCL'))
                            <td class="text-right">{{ number_format($shipment->total_berat, 2) }}</td>
                        @else
                            <td class="text-center">-</td>
                            <td class="text-center">-</td>
                            <td class="text-center">-</td>
                            <td class="text-right">{{ number_format($shipment->total_berat, 2) }}</td>
                        @endif
                    </tr>
                @endforelse
                <tr style="background: #fafafa; font-weight: bold;">
                    <td colspan="2" class="text-right">TOTAL MUATAN:</td>
                    <td class="text-center">{{ $shipment->total_pcs }} Koli</td>
                    @if(!str_contains($shipment->moda_layanan, 'FCL'))
                        <td colspan="3" class="text-center">-</td>
                    @endif
                    <td class="text-right">{{ number_format($shipment->total_berat, 2) }} Kg</td>
                </tr>
            </tbody>
        </table>

        <!-- SYARAT & KETENTUAN PENGIRIMAN -->
        <div style="font-size: 7.5pt; color: #444; margin-top: 8px; line-height: 1.3;">
            <strong>KETENTUAN PENGIRIMAN:</strong><br>
            1. Barang diangkut sesuai dengan perjanjian standar pengangkutan darat, laut, dan udara PT. DINAMIK TRANSINDO SOLUSI<br>
            2. Penerima wajib memeriksa kondisi fisik kargo sebelum menandatangani bukti terima barang.<br>
            3. Klaim kerusakan/kekurangan barang wajib dicatat pada surat jalan ini saat serah terima di lokasi tujuan.
        </div>

        <!-- 4 TANDA TANGAN PIHAK TERKAIT -->
        <table class="sign-grid">
            <tr>
                <td>
                    <strong>Pengirim / Shipper</strong>
                    <div style="height: 50px;"></div>
                    <div>( .................................... )</div>
                </td>
                <td>
                    <strong>Petugas CS / Gudang</strong>
                    <div style="height: 50px;"></div>
                    <div>( .................................... )</div>
                </td>
                <td>
                    <strong>Driver / Kurir Armada</strong>
                    <div style="height: 50px;"></div>
                    <div>( .................................... )</div>
                </td>
                <td>
                    <strong>Penerima Kargo</strong>
                    <div style="height: 50px;"></div>
                    <div>( .................................... )</div>
                    <div style="font-size: 7pt; color:#666;">Tgl: .... / .... / 202...</div>
                </td>
            </tr>
        </table>

    </div>

</body>
</html>
