@extends('layouts.dashboard')

@section('title', 'Status Pengajuan Perubahan Data - CS DTS')
@section('page_title', 'Status Pengajuan Perubahan Data')
@section('page_subtitle', 'Pantau status tiket permohonan revisi data dan pembatalan kargo yang Anda ajukan ke Admin & Manager')

@section('content')
<div class="space-y-6" x-data="csChangeRequestModal()">

    <!-- Header Alert: Penjelasan Sistem 3-Level Workflow -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0 mt-0.5">
                    <i data-lucide="git-pull-request" class="w-5 h-5"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Alur Kontrol Perubahan Data (CS &rarr; Admin &rarr; Manager)</h3>
                    <p class="text-xs text-slate-500 mt-0.5 leading-relaxed">
                        Data booking yang disimpan terkunci otomatis. Setiap perubahan data atau pembatalan kargo diverifikasi terlebih dahulu oleh <strong>Admin Operasional</strong>, lalu disetujui secara resmi oleh <strong>General Manager</strong> sebelum diterapkan ke database.
                    </p>
                </div>
            </div>
            <a href="{{ route('dashboard.cs.shipments') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-slate-700 bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-xl transition-colors shrink-0">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                <span>Kembali ke Data Kargo</span>
            </a>
        </div>
    </div>

    <!-- Alert Sukses Flash Message -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center gap-2">
            <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600 shrink-0"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- Tabel Daftar Pengajuan Perubahan CS -->
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs">
        <div class="p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-slate-900">Daftar Tiket Pengajuan Perubahan</h3>
                <p class="text-xs text-slate-500">Total {{ $changeRequests->total() }} permohonan tercatat dalam sistem audit. Klik ikon Detail untuk melihat catatan lengkap &amp; log aktivitas.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600 table-fixed min-w-[980px]">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-800 font-bold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th scope="col" class="py-3 px-3 w-[160px]">Tiket &amp; No. Resi</th>
                        <th scope="col" class="py-3 px-3 w-[220px]">Jenis &amp; Pesan CS</th>
                        <th scope="col" class="py-3 px-3 w-[220px]">Verifikasi Admin</th>
                        <th scope="col" class="py-3 px-3 w-[220px]">Keputusan Manager</th>
                        <th scope="col" class="py-3 px-3 w-[120px]">Status Alur Kerja</th>
                        <th scope="col" class="py-3 px-3 w-[100px] whitespace-nowrap">Tgl Pengajuan</th>
                        <th scope="col" class="py-3 px-3 w-[80px] text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse($changeRequests as $cr)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <!-- Tiket & No. Resi -->
                            <td class="py-3 px-3 whitespace-nowrap overflow-hidden">
                                <span class="text-[10px] font-mono text-slate-400 block">#CR-{{ str_pad($cr->id, 4, '0', STR_PAD_LEFT) }}</span>
                                @if($cr->shipment)
                                    <span class="font-extrabold text-slate-900 tabular-nums block truncate">{{ $cr->shipment->no_resi }}</span>
                                    <span class="block text-[10px] text-slate-500 truncate" title="{{ $cr->shipment->pengirim_nama }} → {{ $cr->shipment->kota_tujuan }}">
                                        {{ $cr->shipment->pengirim_nama }} &rarr; {{ $cr->shipment->kota_tujuan }}
                                    </span>
                                @else
                                    <span class="font-bold text-rose-600 italic">Kargo Dihapus</span>
                                @endif
                            </td>

                            <!-- Jenis & Pesan CS (1 Baris Truncate + Klik Detail) -->
                            <td class="py-3 px-3 overflow-hidden">
                                <div class="mb-1">
                                    @if($cr->cs_request_type === 'delete')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                            Pembatalan Kargo
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                            Perubahan Data
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-800 font-medium bg-slate-50 hover:bg-slate-100 px-2.5 py-1.5 rounded-lg border border-slate-200/80 truncate block cursor-pointer transition-colors"
                                   @click="openDetailModal({{ $cr->id }})"
                                   title="Klik untuk detail: {{ $cr->cs_message }}">
                                    "{{ $cr->cs_message }}"
                                </p>
                            </td>

                            <!-- Verifikasi Admin (1 Baris Truncate + Klik Detail) -->
                            <td class="py-3 px-3 overflow-hidden">
                                @if($cr->admin_notes)
                                    <p class="text-xs text-slate-700 bg-slate-50 hover:bg-slate-100 px-2.5 py-1.5 rounded-lg border border-slate-200/80 truncate block cursor-pointer transition-colors"
                                       @click="openDetailModal({{ $cr->id }})"
                                       title="Klik untuk detail: {{ $cr->admin_notes }}">
                                        {{ $cr->admin_notes }}
                                    </p>
                                    <span class="text-[10px] text-slate-400 mt-1 block truncate" title="Oleh: {{ optional($cr->reviewer)->name ?? 'Admin Operasional' }}">
                                        Oleh: {{ optional($cr->reviewer)->name ?? 'Admin Operasional' }}
                                    </span>
                                @else
                                    <span class="text-[11px] text-slate-400 italic whitespace-nowrap">Menunggu review Admin...</span>
                                @endif
                            </td>

                            <!-- Keputusan Manager (1 Baris Truncate + Klik Detail) -->
                            <td class="py-3 px-3 overflow-hidden">
                                @if($cr->manager_notes)
                                    <p class="text-xs px-2.5 py-1.5 rounded-lg border truncate block cursor-pointer transition-colors {{ $cr->status === 'approved' ? 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100' : 'bg-rose-50 text-rose-800 border-rose-200 hover:bg-rose-100' }}"
                                       @click="openDetailModal({{ $cr->id }})"
                                       title="Klik untuk detail: {{ $cr->manager_notes }}">
                                        {{ $cr->manager_notes }}
                                    </p>
                                    <span class="text-[10px] text-slate-400 mt-1 block truncate" title="Oleh: {{ optional($cr->approver)->name ?? 'General Manager' }}">
                                        Oleh: {{ optional($cr->approver)->name ?? 'General Manager' }}
                                    </span>
                                @else
                                    <span class="text-[11px] text-slate-400 italic whitespace-nowrap">Belum diputuskan Manager</span>
                                @endif
                            </td>

                            <!-- Status Alur Kerja -->
                            <td class="py-3 px-3 whitespace-nowrap">
                                @if($cr->status === 'approved')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i data-lucide="check-circle" class="w-3.5 h-3.5"></i>
                                        Disetujui
                                    </span>
                                @elseif($cr->status === 'rejected')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        <i data-lucide="x-circle" class="w-3.5 h-3.5"></i>
                                        Ditolak
                                    </span>
                                @elseif($cr->status === 'pending_manager')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                                        Menunggu Manager
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                                        Menunggu Admin
                                    </span>
                                @endif
                            </td>

                            <!-- Tanggal Pengajuan -->
                            <td class="py-3 px-3 whitespace-nowrap text-[11px] text-slate-500 tabular-nums">
                                {{ $cr->created_at->format('d/m/Y') }}
                                <span class="block text-[10px] text-slate-400">{{ $cr->created_at->format('H:i') }} WIB</span>
                            </td>

                            <!-- Tombol Aksi Ikon Responsif -->
                            <td class="py-3 px-3 whitespace-nowrap text-right">
                                <div class="inline-flex items-center justify-end gap-1">
                                    <button type="button"
                                            @click="openDetailModal({{ $cr->id }})"
                                            title="Lihat Detail Informasi & Log Aktivitas"
                                            aria-label="Detail Informasi & Log Aktivitas"
                                            class="w-8 h-8 inline-flex items-center justify-center rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 border border-blue-200 transition-colors">
                                        <i data-lucide="info" class="w-3.5 h-3.5"></i>
                                    </button>

                                    @if($cr->status === 'approved' && $cr->shipment && $cr->cs_request_type !== 'delete')
                                        <a href="{{ route('print.invoice', $cr->shipment->id) }}"
                                           target="_blank"
                                           title="Cetak Invoice Terbaru Hasil Revisi"
                                           aria-label="Cetak Invoice Terbaru"
                                           class="w-8 h-8 inline-flex items-center justify-center rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200 transition-colors">
                                            <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400">
                                <i data-lucide="inbox" class="w-8 h-8 mx-auto text-slate-300 mb-2"></i>
                                <p class="font-medium">Belum ada tiket pengajuan perubahan yang dikirimkan.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($changeRequests->hasPages())
            <div class="p-4 border-t border-slate-200 bg-slate-50/50">
                {{ $changeRequests->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Detail Informasi & Log Aktivitas Tiket Pengajuan (Light Mode) -->
    <div x-show="detailModalOpen"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
        <div class="bg-white rounded-2xl max-w-3xl w-full p-6 space-y-5 shadow-2xl border border-slate-200 my-8"
             @click.outside="detailModalOpen = false">

            <!-- Header Modal -->
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                        <i data-lucide="clipboard-list" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900" x-text="activeCr ? ('Detail Pengajuan & Log Aktivitas #CR-' + String(activeCr.id).padStart(4, '0')) : 'Detail Pengajuan'"></h3>
                        <p class="text-xs text-slate-500" x-text="activeCr && activeCr.shipment ? ('No. Resi: ' + activeCr.shipment.no_resi + ' • ' + activeCr.shipment.kota_asal + ' → ' + activeCr.shipment.kota_tujuan) : 'Kargo sudah dihapus'"></p>
                    </div>
                </div>
                <button type="button" @click="detailModalOpen = false" class="p-1.5 text-slate-400 hover:text-slate-700 rounded-lg hover:bg-slate-100">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <!-- Konten Modal -->
            <div class="max-h-[72vh] overflow-y-auto pr-1 space-y-4 text-xs" x-show="activeCr">

                <!-- Ringkasan Pengiriman & Status -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 bg-slate-50 p-3.5 rounded-xl border border-slate-200">
                    <div>
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Jenis Pengajuan</span>
                        <span class="font-bold mt-0.5 inline-block"
                              :class="activeCr && activeCr.cs_request_type === 'delete' ? 'text-rose-700' : 'text-amber-700'"
                              x-text="activeCr && activeCr.cs_request_type === 'delete' ? 'Pembatalan Kargo' : 'Perubahan Data'"></span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Status Alur Kerja</span>
                        <span class="font-bold mt-0.5 inline-block"
                              :class="statusTextClass()"
                              x-text="statusLabel()"></span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Tanggal Diajukan</span>
                        <span class="font-mono font-semibold text-slate-800 mt-0.5 block" x-text="activeCr ? formatDt(activeCr.created_at) : '-'"></span>
                    </div>
                </div>

                <!-- Timeline Log Aktivitas 3-Level (CS -> Admin -> Manager) -->
                <div class="space-y-2">
                    <h4 class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Log Aktivitas &amp; Catatan Lengkap</h4>

                    <div class="relative pl-6 space-y-4 before:absolute before:left-2.5 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200">
                        <!-- Step 1: Pengajuan CS -->
                        <div class="relative bg-amber-50/40 border border-amber-200 rounded-xl p-3.5 space-y-1">
                            <div class="absolute -left-[22px] top-4 w-3.5 h-3.5 rounded-full bg-amber-500 border-2 border-white shadow-xs"></div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200 uppercase">1. Pengajuan CS</span>
                                <span class="text-[11px] font-mono text-slate-500" x-text="activeCr ? formatDt(activeCr.created_at) : '-'"></span>
                            </div>
                            <p class="text-xs text-slate-600">Oleh: <strong class="text-slate-900" x-text="activeCr && activeCr.requester ? activeCr.requester.name : 'Customer Service'"></strong></p>
                            <p class="text-xs text-slate-800 bg-white p-2.5 rounded-lg border border-amber-200/70 leading-relaxed whitespace-pre-line" x-text="activeCr ? activeCr.cs_message : '-'"></p>
                        </div>

                        <!-- Step 2: Verifikasi Admin -->
                        <div class="relative border rounded-xl p-3.5 space-y-1"
                             :class="activeCr && activeCr.admin_notes ? 'bg-indigo-50/40 border-indigo-200' : 'bg-slate-50 border-slate-200'">
                            <div class="absolute -left-[22px] top-4 w-3.5 h-3.5 rounded-full border-2 border-white shadow-xs"
                                 :class="activeCr && activeCr.admin_notes ? 'bg-indigo-600' : 'bg-slate-300'"></div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold border uppercase"
                                      :class="activeCr && activeCr.admin_notes ? 'bg-indigo-100 text-indigo-800 border-indigo-200' : 'bg-slate-100 text-slate-600 border-slate-200'">2. Verifikasi &amp; Draft Admin</span>
                                <span class="text-[11px] font-mono text-slate-500" x-text="activeCr && activeCr.reviewed_at ? formatDt(activeCr.reviewed_at) : 'Menunggu...'"></span>
                            </div>
                            <p class="text-xs text-slate-600">Oleh: <strong class="text-slate-900" x-text="activeCr && activeCr.reviewer ? activeCr.reviewer.name : 'Menunggu Admin Operasional'"></strong></p>
                            <p class="text-xs text-slate-800 bg-white p-2.5 rounded-lg border border-slate-200 leading-relaxed whitespace-pre-line"
                               x-text="activeCr && activeCr.admin_notes ? activeCr.admin_notes : 'Belum ada catatan verifikasi dari Admin Operasional.'"></p>
                        </div>

                        <!-- Step 3: Keputusan Manager -->
                        <div class="relative border rounded-xl p-3.5 space-y-1"
                             :class="activeCr && activeCr.status === 'approved' ? 'bg-emerald-50/50 border-emerald-200' : (activeCr && activeCr.status === 'rejected' ? 'bg-rose-50/50 border-rose-200' : 'bg-slate-50 border-slate-200')">
                            <div class="absolute -left-[22px] top-4 w-3.5 h-3.5 rounded-full border-2 border-white shadow-xs"
                                 :class="activeCr && activeCr.status === 'approved' ? 'bg-emerald-600' : (activeCr && activeCr.status === 'rejected' ? 'bg-rose-600' : 'bg-slate-300')"></div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold border uppercase"
                                      :class="activeCr && activeCr.status === 'approved' ? 'bg-emerald-100 text-emerald-800 border-emerald-200' : (activeCr && activeCr.status === 'rejected' ? 'bg-rose-100 text-rose-800 border-rose-200' : 'bg-slate-100 text-slate-600 border-slate-200')">3. Keputusan General Manager</span>
                                <span class="text-[11px] font-mono text-slate-500" x-text="activeCr && activeCr.approved_at ? formatDt(activeCr.approved_at) : 'Menunggu...'"></span>
                            </div>
                            <p class="text-xs text-slate-600">Oleh: <strong class="text-slate-900" x-text="activeCr && activeCr.approver ? activeCr.approver.name : 'Menunggu General Manager'"></strong></p>
                            <p class="text-xs text-slate-800 bg-white p-2.5 rounded-lg border border-slate-200 leading-relaxed whitespace-pre-line"
                               x-text="activeCr && activeCr.manager_notes ? activeCr.manager_notes : 'Belum ada keputusan final dari Manager.'"></p>
                        </div>
                    </div>
                </div>

                <!-- Tabel Perubahan Data (changed_fields) -->
                <template x-if="activeCr && Array.isArray(activeCr.changed_fields) && activeCr.changed_fields.length > 0">
                    <div class="space-y-1.5">
                        <h4 class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Rincian Parameter Yang Diubah</h4>
                        <div class="border border-slate-200 rounded-xl overflow-hidden bg-white">
                            <table class="w-full text-left text-[11px]">
                                <thead class="bg-slate-50 text-slate-700 border-b border-slate-200 uppercase text-[10px]">
                                    <tr>
                                        <th class="py-2 px-3">Parameter</th>
                                        <th class="py-2 px-3">Data Sebelumnya</th>
                                        <th class="py-2 px-3">Data Baru / Usulan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <template x-for="(df, idx) in activeCr.changed_fields" :key="idx">
                                        <tr>
                                            <td class="py-2 px-3 font-semibold text-slate-800" x-text="df.label"></td>
                                            <td class="py-2 px-3 text-rose-700" x-text="df.old ?? '-'"></td>
                                            <td class="py-2 px-3 text-emerald-700 font-bold" x-text="df.new ?? '-'"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </template>

                <!-- Tautan Dokumen Revisi & Arsip Lama jika sudah disetujui -->
                <template x-if="activeCr && activeCr.status === 'approved' && activeCr.shipment && activeCr.cs_request_type !== 'delete'">
                    <div class="p-3.5 rounded-xl bg-emerald-50/60 border border-emerald-200 space-y-2">
                        <span class="text-[11px] font-bold text-emerald-900 block">Akses Dokumen Pengiriman:</span>
                        <div class="flex flex-wrap gap-2">
                            <a :href="'/print/resi/' + activeCr.shipment.id" target="_blank"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold bg-white hover:bg-emerald-100 text-slate-800 border border-emerald-300 shadow-2xs">
                                <i data-lucide="printer" class="w-3.5 h-3.5 text-emerald-700"></i> Resi Terbaru
                            </a>
                            <a :href="'/print/invoice/' + activeCr.shipment.id" target="_blank"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold bg-white hover:bg-emerald-100 text-slate-800 border border-emerald-300 shadow-2xs">
                                <i data-lucide="file-text" class="w-3.5 h-3.5 text-emerald-700"></i> Invoice Terbaru
                            </a>
                            <template x-if="activeCr.previous_data">
                                <a :href="'/print/invoice/' + activeCr.shipment.id + '?rev=' + activeCr.id" target="_blank"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-white hover:bg-slate-100 text-slate-700 border border-slate-300">
                                    <i data-lucide="history" class="w-3.5 h-3.5 text-slate-600"></i> Invoice Sebelum Revisi
                                </a>
                            </template>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Footer Modal -->
            <div class="flex justify-end pt-3 border-t border-slate-200">
                <button type="button" @click="detailModalOpen = false" class="px-5 py-2 text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors">
                    Tutup
                </button>
            </div>
        </div>
    </div>

</div>

@php
    $crRegistry = [];
    foreach ($changeRequests as $crItem) {
        $crRegistry[$crItem->id] = $crItem;
    }
@endphp
<script type="application/json" id="cs-change-requests-data">
    {!! json_encode($crRegistry, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!}
</script>
@endsection

@push('scripts')
    @vite('resources/js/cs/pengajuan-perubahan/pengajuan-perubahan.js')
@endpush
