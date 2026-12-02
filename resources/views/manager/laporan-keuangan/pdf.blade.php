<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Total Transaksi & Penagihan - PT Dinamik Transindo Solusi</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Arial, sans-serif; }
        body { margin: 0; padding: 24px; color: #0f172a; background: #f8fafc; font-size: 12px; }
        .page { max-width: 960px; margin: 0 auto; background: #fff; padding: 32px; border: 1px solid #e2e8f0; border-radius: 8px; }
        .toolbar { max-width: 960px; margin: 0 auto 16px; display: flex; justify-content: space-between; align-items: center; }
        .btn { padding: 8px 16px; border-radius: 6px; font-size: 12px; font-weight: 700; cursor: pointer; border: none; text-decoration: none; }
        .btn-print { background: #e11d48; color: #fff; }
        .btn-back { background: #e2e8f0; color: #334155; }
        .header { display: flex; justify-content: space-between; border-bottom: 2px solid #0f172a; padding-bottom: 14px; margin-bottom: 20px; }
        .header h1 { margin: 0; font-size: 18px; }
        .header p { margin: 4px 0 0; color: #475569; font-size: 11px; }
        .summary-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 24px; }
        .card { border: 1px solid #cbd5e1; border-radius: 6px; padding: 12px; background: #f8fafc; }
        .card .label { font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700; }
        .card .value { font-size: 15px; font-weight: 800; margin-top: 6px; color: #0f172a; }
        .card .sub { font-size: 10px; color: #64748b; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 7px 8px; text-align: left; font-size: 11px; }
        th { background: #f1f5f9; font-weight: 700; text-transform: uppercase; font-size: 10px; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        @media print {
            body { background: #fff; padding: 0; }
            .page { border: none; padding: 0; max-width: 100%; }
            .toolbar { display: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('dashboard.manager.financial-report', ['start_date' => $startDate, 'end_date' => $endDate]) }}" class="btn btn-back">&larr; Kembali</a>
        <button onclick="window.print()" class="btn btn-print">Simpan sebagai PDF / Cetak</button>
    </div>

    <div class="page">
        <div class="header">
            <div>
                <h1>PT DINAMIK TRANSINDO SOLUSI</h1>
                <p>Laporan Rekapitulasi Total Transaksi &amp; Penagihan Invoice</p>
            </div>
            <div style="text-align: right;">
                <p><strong>Periode:</strong> {{ $startDate ?: 'Semua' }} s/d {{ $endDate ?: 'Sekarang' }}</p>
                <p><strong>Dicetak:</strong> {{ now()->format('d M Y H:i') }}</p>
            </div>
        </div>

        <div class="summary-grid">
            <div class="card">
                <div class="label">Total Nilai Transaksi</div>
                <div class="value">Rp {{ number_format($totalTransactionValue, 0, ',', '.') }}</div>
                <div class="sub">{{ $totalShipments }} Pengiriman &bull; {{ $totalKoli }} Koli</div>
            </div>
            <div class="card">
                <div class="label">Total Tagihan Invoice</div>
                <div class="value">Rp {{ number_format($totalInvoiceBilled, 0, ',', '.') }}</div>
                <div class="sub">Total tercatat di tagihan</div>
            </div>
            <div class="card">
                <div class="label">Total Lunas (Paid)</div>
                <div class="value" style="color: #047857;">Rp {{ number_format($totalPaid, 0, ',', '.') }}</div>
                <div class="sub">Sudah dibayarkan</div>
            </div>
            <div class="card">
                <div class="label">Belum Lunas &amp; Selisih</div>
                <div class="value" style="color: #be123c;">Rp {{ number_format($totalUnpaid, 0, ',', '.') }}</div>
                <div class="sub">Selisih: Rp {{ number_format($selisih, 0, ',', '.') }}</div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>No. Resi</th>
                    <th>Tanggal</th>
                    <th>Pelanggan</th>
                    <th>Moda</th>
                    <th class="text-right">Nilai Transaksi</th>
                    <th class="text-right">Tagihan Invoice</th>
                    <th class="text-center">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($shipments as $i => $s)
                    <tr>
                        <td class="text-center">{{ $i + 1 }}</td>
                        <td><strong>{{ $s->no_resi }}</strong></td>
                        <td>{{ $s->created_at?->format('d/m/Y') }}</td>
                        <td>{{ $s->pengirim_nama }}</td>
                        <td>{{ $s->moda_layanan }}</td>
                        <td class="text-right">Rp {{ number_format($s->total_tarif, 0, ',', '.') }}</td>
                        <td class="text-right">
                            {{ $s->payment ? 'Rp ' . number_format($s->payment->jumlah, 0, ',', '.') : '-' }}
                        </td>
                        <td class="text-center">
                            {{ $s->payment ? $s->payment->status_pembayaran : 'Unbilled' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center">Tidak ada data transaksi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>
