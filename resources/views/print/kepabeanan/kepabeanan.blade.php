@php
$totalPajakPabean = ($shipment->total_bm ?? 0) + ($shipment->total_pph ?? 0) + ($shipment->total_ppn ?? 0);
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
            width: 210mm;
            min-height: 297mm;
            padding: 20mm 20mm;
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
        }
    </style>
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

        <!-- KOP SURAT -->
        <table>
            <tr>
                <td style="width: 70px; vertical-align: top;">
                    <img src="{{ asset('images/logo-dts.png') }}" class="logo-img" alt="Logo DTS">
                </td>
                <td style="padding-left: 10px; vertical-align: top;">
                    <div class="company-name">PT. DINAMIK TRANSINDO SOLUSI</div>
                    <div class="company-sub">
                        Divisi Pelayanan Kepabeanan (PPJK) & Freight Forwarding Batam<br>
                        Kawasan Industri Batu Ampar Blok C No. 12-14, Kota Batam, Kepri<br>
                        Telp: (0778) 458-9900 &bull; Izin Operasional PPJK KPU Bea Cukai Batam
                    </div>
                </td>
                <td style="width: 220px; text-align: right; vertical-align: top; font-size: 8.5pt;">
                    <div><strong>No. Dokumen:</strong></div>
                    <div style="font-family: monospace; font-weight: bold; font-size: 9pt;">{{ $docNo }}</div>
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
                </td>
            </tr>
        </table>

        <!-- TABEL RINCIAN PAJAK -->
        <table class="tax-table">
            <thead>
                <tr>
                    <th style="width: 35px;" class="text-center">NO</th>
                    <th>KOMPONEN PUNGUTAN PABEAN</th>
                    <th style="width: 130px;" class="text-right">NILAI CIF DASAR (IDR)</th>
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
                    <td class="text-right">{{ number_format($shipment->harga_bm ?? 0, 0, ',', '.') }}</td>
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
                    <td class="text-right">{{ number_format($shipment->harga_pph ?? 0, 0, ',', '.') }}</td>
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
                    <td class="text-right">{{ number_format($shipment->harga_ppn ?? 0, 0, ',', '.') }}</td>
                    <td class="text-center bold">{{ $shipment->persen_ppn ?? 11 }}%</td>
                    <td class="text-right bold">
                        {{ $shipment->fasilitas_ftz ? '0' : number_format($shipment->total_ppn ?? 0, 0, ',', '.') }}
                    </td>
                </tr>

                <!-- TOTAL PUNGUTAN -->
                <tr style="background: #fafafa; font-weight: bold; border-top: 1.5px solid #000;">
                    <td colspan="4" class="text-right" style="padding: 10px;">TOTAL PUNGUTAN KEPABEANAN (BM + PPH + PPN):</td>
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
                    <div class="bold">Petugas PPJK PT. Dinamik Transindo Solusi</div>
                    <div style="height: 55px;"></div>
                    <div class="bold" style="text-decoration: underline;">( DIVISI KEPABEANAN / PPJK )</div>
                    <div style="font-size: 8pt; color: #444;">Customs Broker Dept.</div>
                </td>
            </tr>
        </table>

    </div>

</body>
</html>
