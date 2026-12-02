<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Dokumen Invoice - {{ $shipment->no_resi }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4">

    <div class="max-w-xl w-full bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden">
        <!-- Header DTS -->
        <div class="bg-slate-900 text-white p-6 text-center relative overflow-hidden">
            <div class="relative z-10 flex flex-col items-center">
                <div class="w-14 h-14 rounded-2xl bg-white/10 flex items-center justify-center mb-3">
                    <svg class="w-8 h-8 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" stroke-width="2"/>
                        <polyline points="12 6 12 12 16 14" stroke-width="2"/>
                    </svg>
                </div>
                <h1 class="text-xl font-bold tracking-tight">Dokumen Commercial Invoice Belum Diterbitkan</h1>
                <p class="text-xs text-slate-400 mt-1">PT Dinamik Transindo Solusi &bull; Sistem Pengendalian Dokumen B2B</p>
            </div>
        </div>

        <div class="p-6 sm:p-8 space-y-6">
            <!-- Informasi Status -->
            <div class="p-4 rounded-xl border {{ $shipment->invoice_status === 'rejected' ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-amber-50 border-amber-200 text-amber-900' }}">
                <div class="flex items-start gap-3">
                    <div class="w-6 h-6 rounded-full {{ $shipment->invoice_status === 'rejected' ? 'bg-rose-100 text-rose-600' : 'bg-amber-100 text-amber-600' }} flex items-center justify-center shrink-0 mt-0.5 font-bold text-xs">
                        !
                    </div>
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider">
                            @if($shipment->invoice_status === 'pending_admin')
                                Menunggu Verifikasi Admin Operasional
                            @elseif($shipment->invoice_status === 'pending_manager')
                                Menunggu Persetujuan General Manager
                            @elseif($shipment->invoice_status === 'rejected')
                                Dokumen Invoice Memerlukan Revisi
                            @else
                                Menunggu Persetujuan Berjenjang
                            @endif
                        </h3>
                        <p class="text-xs mt-1 leading-relaxed text-slate-700">
                            @if($shipment->invoice_status === 'rejected')
                                Dokumen invoice ini telah ditolak / dikembalikan oleh pemeriksa dengan catatan:
                                <strong class="block mt-1 p-2 bg-white rounded border border-rose-200 text-rose-900">{{ $shipment->invoice_manager_notes ?: ($shipment->invoice_admin_notes ?: 'Perlu penyesuaian data.') }}</strong>
                            @else
                                Sesuai prosedur operasional perusahaan, lembar <strong>Commercial Invoice</strong> harus diverifikasi oleh Admin Operasional dan mendapatkan persetujuan resmi dari General Manager sebelum dapat dicetak atau diunduh sebagai dokumen tagihan resmi.
                            @endif
                        </p>
                    </div>
                </div>
            </div>

            <!-- Alur Approval Step Bar -->
            <div class="space-y-2">
                <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider block">Alur Penerbitan Dokumen Invoice:</span>
                <div class="grid grid-cols-4 gap-2 text-center text-[10px]">
                    <!-- Step 1: Input CS -->
                    <div class="p-2 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 font-bold">
                        <span class="block text-emerald-600 font-normal">Tahap 1</span>
                        <span>Input CS &amp; Bill To</span>
                        <span class="block text-emerald-700 text-[9px] mt-0.5">Selesai &#10003;</span>
                    </div>

                    <!-- Step 2: Review Admin -->
                    <div class="p-2 rounded-lg border {{ in_array($shipment->invoice_status, ['pending_manager', 'approved']) ? 'bg-emerald-50 border-emerald-200 text-emerald-800 font-bold' : ($shipment->invoice_status === 'pending_admin' ? 'bg-amber-100 border-amber-300 text-amber-900 font-bold ring-2 ring-amber-400/50' : 'bg-slate-50 border-slate-200 text-slate-500') }}">
                        <span class="block font-normal {{ in_array($shipment->invoice_status, ['pending_manager', 'approved']) ? 'text-emerald-600' : 'text-slate-500' }}">Tahap 2</span>
                        <span>Verifikasi Admin</span>
                        <span class="block text-[9px] mt-0.5">
                            @if(in_array($shipment->invoice_status, ['pending_manager', 'approved']))
                                Terverifikasi &#10003;
                            @elseif($shipment->invoice_status === 'pending_admin')
                                Sedang Direview
                            @else
                                -
                            @endif
                        </span>
                    </div>

                    <!-- Step 3: Approval GM -->
                    <div class="p-2 rounded-lg border {{ $shipment->invoice_status === 'approved' ? 'bg-emerald-50 border-emerald-200 text-emerald-800 font-bold' : ($shipment->invoice_status === 'pending_manager' ? 'bg-blue-100 border-blue-300 text-blue-900 font-bold ring-2 ring-blue-400/50' : 'bg-slate-50 border-slate-200 text-slate-500') }}">
                        <span class="block font-normal {{ $shipment->invoice_status === 'approved' ? 'text-emerald-600' : 'text-slate-500' }}">Tahap 3</span>
                        <span>Approval GM</span>
                        <span class="block text-[9px] mt-0.5">
                            @if($shipment->invoice_status === 'approved')
                                Disetujui &#10003;
                            @elseif($shipment->invoice_status === 'pending_manager')
                                Menunggu GM
                            @else
                                -
                            @endif
                        </span>
                    </div>

                    <!-- Step 4: Terbit & Cetak -->
                    <div class="p-2 rounded-lg border {{ $shipment->invoice_status === 'approved' ? 'bg-emerald-50 border-emerald-200 text-emerald-800 font-bold' : 'bg-slate-50 border-slate-200 text-slate-400' }}">
                        <span class="block font-normal text-slate-500">Tahap 4</span>
                        <span>Cetak Resmi</span>
                        <span class="block text-[9px] mt-0.5">
                            @if($shipment->invoice_status === 'approved')
                                Siap Cetak &#10003;
                            @else
                                Terkunci
                            @endif
                        </span>
                    </div>
                </div>
            </div>

            <!-- Detail Ringkas Pengiriman -->
            <div class="bg-slate-50 p-4 rounded-xl border border-slate-200 text-xs space-y-2">
                <div class="flex justify-between border-b border-slate-200 pb-1.5">
                    <span class="text-slate-500">Nomor Resi:</span>
                    <span class="font-mono font-bold text-slate-800">{{ $shipment->no_resi }}</span>
                </div>
                <div class="flex justify-between border-b border-slate-200 pb-1.5">
                    <span class="text-slate-500">Ditagihkan Kepada (Bill To):</span>
                    <span class="font-bold text-slate-800 uppercase">
                        {{ strtoupper($shipment->invoice_bill_to ?? ($shipment->is_vendor ? 'vendor' : 'pengirim')) }}
                    </span>
                </div>
                <div class="flex justify-between border-b border-slate-200 pb-1.5">
                    <span class="text-slate-500">Entitas Tagihan:</span>
                    <span class="font-semibold text-slate-800">
                        @if(($shipment->invoice_bill_to ?? '') === 'vendor')
                            {{ $shipment->vendor_nama ?: '-' }}
                        @elseif(($shipment->invoice_bill_to ?? '') === 'penerima')
                            {{ $shipment->penerima_nama ?: '-' }}
                        @else
                            {{ $shipment->pengirim_nama ?: '-' }}
                        @endif
                    </span>
                </div>
                <div class="flex justify-between border-b border-slate-200 pb-1.5">
                    <span class="text-slate-500">Total Nilai Tagihan:</span>
                    <span class="font-bold text-slate-900">Rp {{ number_format($shipment->total_tarif, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Tanggal Booking:</span>
                    <span class="text-slate-700">{{ $shipment->created_at->format('d M Y, H:i') }} WIB</span>
                </div>
            </div>

            <!-- Tombol Navigasi -->
            <div class="flex flex-col sm:flex-row gap-3 pt-2">
                <button type="button" onclick="window.history.back()" class="w-full sm:w-1/2 px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer text-center">
                    &larr; Kembali
                </button>
                <a href="{{ route('login') }}" class="w-full sm:w-1/2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-xs font-bold text-white transition-colors cursor-pointer text-center">
                    Buka Dashboard
                </a>
            </div>
        </div>
    </div>

</body>
</html>
