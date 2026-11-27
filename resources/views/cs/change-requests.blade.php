@extends('layouts.dashboard')

@section('title', 'Status Pengajuan Perubahan Data - CS DTS')
@section('page_title', 'Status Pengajuan Perubahan Data')
@section('page_subtitle', 'Pantau status tiket permohonan revisi data dan pembatalan kargo yang Anda ajukan ke Admin & Manager')

@section('content')
<div class="space-y-6">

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
                <p class="text-xs text-slate-500">Total {{ $changeRequests->total() }} permohonan tercatat dalam sistem audit.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-800 font-bold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th scope="col" class="py-3.5 px-4">Tiket & No. Resi</th>
                        <th scope="col" class="py-3.5 px-4">Jenis & Pesan CS</th>
                        <th scope="col" class="py-3.5 px-4">Verifikasi Admin</th>
                        <th scope="col" class="py-3.5 px-4">Keputusan Manager</th>
                        <th scope="col" class="py-3.5 px-4">Status Alur Kerja</th>
                        <th scope="col" class="py-3.5 px-4 text-right">Tgl Pengajuan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse($changeRequests as $cr)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <!-- Tiket & No. Resi -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="text-[10px] font-mono text-slate-400 block">#CR-{{ str_pad($cr->id, 4, '0', STR_PAD_LEFT) }}</span>
                                @if($cr->shipment)
                                    <span class="font-extrabold text-slate-900 tabular-nums">{{ $cr->shipment->no_resi }}</span>
                                    <span class="block text-[10px] text-slate-500">{{ $cr->shipment->pengirim_nama }} &rarr; {{ $cr->shipment->kota_tujuan }}</span>
                                @else
                                    <span class="font-bold text-rose-600 italic">Kargo Dihapus</span>
                                @endif
                            </td>

                            <!-- Jenis & Pesan CS -->
                            <td class="py-3.5 px-4 max-w-xs">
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
                                <p class="text-xs text-slate-800 leading-relaxed font-medium bg-slate-50 p-2 rounded-lg border border-slate-200/80">
                                    "{{ $cr->cs_message }}"
                                </p>
                            </td>

                            <!-- Verifikasi Admin -->
                            <td class="py-3.5 px-4 max-w-xs">
                                @if($cr->admin_notes)
                                    <p class="text-xs text-slate-700 leading-relaxed bg-slate-50 p-2 rounded-lg border border-slate-200/80">
                                        {{ $cr->admin_notes }}
                                    </p>
                                    <span class="text-[10px] text-slate-400 mt-1 block">
                                        Oleh: {{ optional($cr->reviewer)->name ?? 'Admin Operasional' }}
                                    </span>
                                @else
                                    <span class="text-[11px] text-slate-400 italic">Menunggu review Admin...</span>
                                @endif
                            </td>

                            <!-- Keputusan Manager -->
                            <td class="py-3.5 px-4 max-w-xs">
                                @if($cr->manager_notes)
                                    <p class="text-xs leading-relaxed p-2 rounded-lg border {{ $cr->status === 'approved' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-rose-50 text-rose-800 border-rose-200' }}">
                                        {{ $cr->manager_notes }}
                                    </p>
                                    <span class="text-[10px] text-slate-400 mt-1 block">
                                        Oleh: {{ optional($cr->approver)->name ?? 'General Manager' }}
                                    </span>
                                @else
                                    <span class="text-[11px] text-slate-400 italic">Belum diputuskan Manager</span>
                                @endif
                            </td>

                            <!-- Status Alur Kerja -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($cr->status === 'approved')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i data-lucide="check-circle" class="w-3.5 h-3.5"></i>
                                        Disetujui
                                    </span>
                                @elseif($cr->status === 'rejected')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        <i data-lucide="x-circle" class="w-3.5 h-3.5"></i>
                                        Ditolak
                                    </span>
                                @elseif($cr->status === 'pending_manager')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                                        Menunggu Manager
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                                        Menunggu Admin
                                    </span>
                                @endif
                            </td>

                            <!-- Tanggal Pengajuan -->
                            <td class="py-3.5 px-4 whitespace-nowrap text-right text-[11px] text-slate-500 tabular-nums">
                                {{ $cr->created_at->format('d/m/Y') }}
                                <span class="block text-[10px] text-slate-400">{{ $cr->created_at->format('H:i') }} WIB</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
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

</div>
@endsection
