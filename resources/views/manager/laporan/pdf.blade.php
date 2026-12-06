<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Terpusat Pengiriman Logistik - PT Dinamik Transindo Solusi</title>
    <style>
        * { box-sizing: border-box; font-family: 'DejaVu Sans', Arial, sans-serif; }
        body { margin: 0; padding: 16px; color: #0f172a; background: #fff; font-size: 11px; }
        .page { width: 100%; background: #fff; }
        .header-table { width: 100%; border-collapse: collapse; border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 16px; }
        .header-table td { border: none; padding: 0 0 10px 0; vertical-align: middle; }
        .company-name { margin: 0; font-size: 16px; font-weight: 800; color: #0f172a; letter-spacing: 0.3px; }
        .company-sub { margin: 2px 0 0; font-size: 9.5px; color: #475569; line-height: 1.4; }
        .report-title { margin: 0 0 12px 0; font-size: 12px; font-weight: 700; color: #0f172a; }
        .summary-table { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin: 0 -8px 16px -8px; }
        .summary-card { width: 33.33%; border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px; background: #f8fafc; vertical-align: top; }
        .summary-label { font-size: 8.5px; text-transform: uppercase; color: #64748b; font-weight: 700; }
        .summary-value { font-size: 13px; font-weight: 800; margin-top: 5px; color: #0f172a; }
        .summary-sub { font-size: 8.5px; color: #64748b; margin-top: 3px; }
        table.data-table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.data-table th, table.data-table td { border: 1px solid #cbd5e1; padding: 6px 7px; text-align: left; font-size: 9.5px; }
        table.data-table th { background: #f1f5f9; font-weight: 700; text-transform: uppercase; font-size: 8.5px; color: #334155; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
    </style>
</head>
<body>
    <div class="page">
        <table class="header-table">
            <tr>
                <td style="width: 64px;">
                    @if(file_exists(public_path('images/logo-dts.png')))
                        <img src="{{ public_path('images/logo-dts.png') }}" alt="Logo DTS" style="width: 54px; height: auto;">
                    @endif
                </td>
                <td>
                    <h1 class="company-name">PT. DINAMIK TRANSINDO SOLUSI</h1>
                    <p class="company-sub">
                        Freight Forwarding, Intermodal Logistics &amp; Customs Clearance Batam FTZ<br>
                        Ruko Nasa Sentosa Blok C No. 16, Belian, Batam Kota, Kota Batam, Kepulauan Riau 29432<br>
                        Telepon: 0813-6444-9039 &bull; Email: sales@dinamiktransindo.com
                    </p>
                </td>
            </tr>
        </table>

        <p class="report-title">Laporan Terpusat Pengiriman Logistik ({{ $startDate ?: 'Semua' }} s/d {{ $endDate ?: 'Sekarang' }})</p>

        <table class="summary-table">
            <tr>
                <td class="summary-card">
                    <div class="summary-label">Total Nilai Transaksi</div>
                    <div class="summary-value">Rp {{ number_format($totalTarifFilter, 0, ',', '.') }}</div>
                    <div class="summary-sub">Dari kargo yang terfilter</div>
                </td>
                <td class="summary-card">
                    <div class="summary-label">Akumulasi Koli</div>
                    <div class="summary-value">{{ number_format($totalKoliFilter, 0, ',', '.') }} Pcs</div>
                    <div class="summary-sub">Jumlah koli barang</div>
                </td>
                <td class="summary-card">
                    <div class="summary-label">Total Tonase Kargo</div>
                    <div class="summary-value">{{ number_format($totalBeratFilter / 1000, 2, ',', '.') }} Ton</div>
                    <div class="summary-sub">Berat kotor: {{ number_format($totalBeratFilter, 0, ',', '.') }} Kg</div>
                </td>
            </tr>
        </table>

        <table class="data-table">
            <thead>
                <tr>
                    <th class="text-center" style="width: 26px;">No</th>
                    <th>No. Resi &amp; Tgl</th>
                    <th>Shipper &amp; Konsinyee</th>
                    <th>Rute &amp; Moda</th>
                    <th>Koli / Berat</th>
                    <th class="text-right">Tarif (Rp)</th>
                    <th class="text-center">Status</th>
                    <th class="text-center">Bayar</th>
                </tr>
            </thead>
            <tbody>
                @forelse($shipments as $i => $s)
                    <tr>
                        <td class="text-center">{{ $i + 1 }}</td>
                        <td>
                            <strong>{{ $s->no_resi }}</strong><br>
                            <span style="color: #64748b; font-size: 8.5px;">{{ $s->created_at?->format('d/m/Y') }}</span>
                        </td>
                        <td>
                            {{ $s->pengirim_nama }}<br>
                            <span style="color: #64748b; font-size: 8.5px;">&rarr; {{ $s->penerima_nama }}</span>
                        </td>
                        <td>
                            {{ $s->kota_asal }} &rarr; {{ $s->kota_tujuan }}<br>
                            <span style="color: #64748b; font-size: 8.5px;">{{ $s->moda_layanan }}</span>
                        </td>
                        <td>{{ $s->total_pcs ?? 0 }} Pcs &bull; {{ number_format($s->total_berat ?? 0, 0, ',', '.') }} Kg</td>
                        <td class="text-right">Rp {{ number_format($s->total_tarif, 0, ',', '.') }}</td>
                        <td class="text-center">{{ $s->status }}</td>
                        <td class="text-center">{{ optional($s->payment)->status_pembayaran ?? 'Unpaid' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center">Tidak ada data pengiriman.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>
