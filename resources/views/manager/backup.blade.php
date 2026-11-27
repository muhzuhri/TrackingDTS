@extends('layouts.dashboard')

@section('title', 'Backup Database - General Manager DTS')
@section('page_title', 'Manajemen Cadangan Data (Database Backup)')
@section('page_subtitle', 'Ekspor berkas SQL terstruktur untuk pengamanan data kargo, kepabeanan, dan keuangan logistik DTS')

@section('content')
<div class="space-y-6">

    <!-- Alert Notifikasi -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 flex items-start gap-3 shadow-2xs">
            <i data-lucide="check-circle-2" class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5"></i>
            <div>
                <p class="text-xs font-bold text-emerald-900">Operasi Berhasil</p>
                <p class="text-xs text-emerald-700 mt-0.5">{{ session('success') }}</p>
            </div>
        </div>
    @endif

    <!-- Kartu Aksi Utama Unduh Backup -->
    <div class="bg-white rounded-xl border border-slate-200 p-6 sm:p-8 shadow-2xs">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
            <div class="space-y-2">
                <div class="flex items-center gap-2">
                    <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <i data-lucide="database" class="w-4 h-4"></i>
                    </span>
                    <h3 class="text-lg font-bold text-slate-900">Cadangan Penuh Database MySQL (.sql)</h3>
                </div>
                <p class="text-xs text-slate-600 max-w-2xl leading-relaxed">
                    Sistem akan mengekstrak struktur <code class="text-indigo-600 font-mono bg-indigo-50 px-1 py-0.5 rounded">CREATE TABLE</code> dan seluruh data transaksi <code class="text-indigo-600 font-mono bg-indigo-50 px-1 py-0.5 rounded">INSERT INTO</code> dari seluruh tabel logistik ke dalam satu file berkas SQL standar.
                </p>
                <div class="flex flex-wrap items-center gap-4 text-xs text-slate-500 pt-1">
                    <span class="flex items-center gap-1.5 font-mono">
                        <i data-lucide="server" class="w-3.5 h-3.5 text-slate-400"></i>
                        {{ $dbHost }}:{{ $dbPort }}
                    </span>
                    <span class="flex items-center gap-1.5 font-mono">
                        <i data-lucide="hard-drive" class="w-3.5 h-3.5 text-slate-400"></i>
                        Database: <strong class="text-slate-800">{{ $dbName }}</strong>
                    </span>
                    <span class="flex items-center gap-1.5 text-emerald-600 font-semibold">
                        <i data-lucide="cpu" class="w-3.5 h-3.5"></i>
                        Native PHP/PDO Engine (No mysqldump CLI dependency)
                    </span>
                </div>
            </div>

            <!-- Tombol Unduh -->
            <div class="shrink-0">
                <form action="{{ route('dashboard.manager.backup.download') }}" method="POST">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-md hover:shadow-lg transition-all">
                        <i data-lucide="download-cloud" class="w-4 h-4"></i>
                        Download Backup Database (.sql)
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Tabel Jumlah Data Utama per Tabel -->
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-2xs">
        <div class="p-5 border-b border-slate-200">
            <h3 class="text-base font-bold text-slate-900">Inventaris Tabel Database Aktif</h3>
            <p class="text-xs text-slate-500">Jumlah baris data (*row count*) yang tercakup dalam berkas cadangan data.</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th scope="col" class="py-3 px-4">Nama Tabel MySQL</th>
                        <th scope="col" class="py-3 px-4">Deskripsi Modul Sistem</th>
                        <th scope="col" class="py-3 px-4 text-center">Jumlah Baris Data</th>
                        <th scope="col" class="py-3 px-4 text-center">Status Integritas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @php
                        $tableDetails = [
                            'shipments' => 'Master data pengiriman kargo, kontainer, shipper & konsinyee',
                            'shipment_items' => 'Rincian koli, dimensi CBM, dan timbangan berat barang kargo',
                            'payments' => 'Status pelunasan uang tambang, tagihan invoice & tanggal bayar',
                            'shipment_history' => 'Rekam jejak kronologis checkpoint pelacakan resi',
                            'fleets' => 'Manajemen armada truk darat, kapal kontainer & slot penerbangan udara',
                            'shipment_documents' => 'Arsip nomor pabean PPFTZ-03, Bill of Lading (B/L) & lampiran berkas',
                            'users' => 'Data otentikasi akun pegawai DTS (CS, Admin Operasional, Manager)',
                        ];
                    @endphp
                    @foreach($tableCounts as $tableName => $rowCount)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3 px-4 whitespace-nowrap font-mono font-bold text-slate-900">
                                {{ $tableName }}
                            </td>
                            <td class="py-3 px-4 text-slate-700">
                                {{ $tableDetails[$tableName] ?? 'Tabel pendukung sistem' }}
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap font-bold text-slate-800 tabular-nums">
                                {{ number_format($rowCount, 0, ',', '.') }} Record
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <i data-lucide="check" class="w-3 h-3"></i> Siap Cadang
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
