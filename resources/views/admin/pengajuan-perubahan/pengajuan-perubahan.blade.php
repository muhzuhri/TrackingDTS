@extends('layouts.dashboard')

@section('title', 'Pengajuan Perubahan CS - Admin DTS')
@section('page_title', 'Verifikasi Pengajuan Perubahan Data')
@section('page_subtitle', 'Tinjau permohonan revisi data dan pembatalan kargo dari CS, susun draft perubahan, dan teruskan ke Manager')

@section('content')
<div class="space-y-6" x-data="{ 
    processModalOpen: false, 
    detailModalOpen: false, 
    showBookingDetail: true,
    selectedItem: null,
    activeBookingDetail: null,
    openProcessModal(item) {
        this.selectedItem = item;
        this.activeBookingDetail = item ? item.shipment : null;
        this.showBookingDetail = true;
        this.processModalOpen = true;
        this.$nextTick(() => { if (window.lucide) lucide.createIcons(); });
    },
    openDetailModal(item) {
        this.selectedItem = item;
        this.activeBookingDetail = item ? item.shipment : null;
        this.detailModalOpen = true;
        this.$nextTick(() => { if (window.lucide) lucide.createIcons(); });
    }
}">

    <!-- Alert Sukses Flash Message -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center gap-2">
            <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600 shrink-0"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- 4 KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Menunggu Admin -->
        <a href="{{ route('dashboard.admin.change-requests', ['status' => 'pending_admin']) }}"
           class="p-4 rounded-2xl bg-white border transition-all shadow-2xs {{ $status === 'pending_admin' ? 'border-amber-400 ring-2 ring-amber-500/20' : 'border-slate-200 hover:border-slate-300' }}">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Perlu Verifikasi Admin</span>
                <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-xs font-bold">
                    <i data-lucide="inbox" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $pendingAdminCount }}</span>
                <span class="text-[11px] font-bold text-amber-700">Tiket Masuk</span>
            </div>
            <p class="text-[10px] text-slate-400 mt-1">Permohonan baru dari Customer Service</p>
        </a>

        <!-- Menunggu Manager -->
        <a href="{{ route('dashboard.admin.change-requests', ['status' => 'pending_manager']) }}"
           class="p-4 rounded-2xl bg-white border transition-all shadow-2xs {{ $status === 'pending_manager' ? 'border-indigo-400 ring-2 ring-indigo-500/20' : 'border-slate-200 hover:border-slate-300' }}">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Eskalasi ke Manager</span>
                <span class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs font-bold">
                    <i data-lucide="clock" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $pendingManagerCount }}</span>
                <span class="text-[11px] font-bold text-indigo-700">Menunggu Approval</span>
            </div>
            <p class="text-[10px] text-slate-400 mt-1">Draft telah dikirim ke General Manager</p>
        </a>

        <!-- Disetujui & Diterapkan -->
        <a href="{{ route('dashboard.admin.change-requests', ['status' => 'approved']) }}"
           class="p-4 rounded-2xl bg-white border transition-all shadow-2xs {{ $status === 'approved' ? 'border-emerald-400 ring-2 ring-emerald-500/20' : 'border-slate-200 hover:border-slate-300' }}">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Disetujui & Diterapkan</span>
                <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs font-bold">
                    <i data-lucide="check-circle" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $approvedCount }}</span>
                <span class="text-[11px] font-bold text-emerald-700">Selesai Eksekusi</span>
            </div>
            <p class="text-[10px] text-slate-400 mt-1">Data kargo berhasil diperbarui resmi</p>
        </a>

        <!-- Ditolak -->
        <a href="{{ route('dashboard.admin.change-requests', ['status' => 'rejected']) }}"
           class="p-4 rounded-2xl bg-white border transition-all shadow-2xs {{ $status === 'rejected' ? 'border-rose-400 ring-2 ring-rose-500/20' : 'border-slate-200 hover:border-slate-300' }}">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Permohonan Ditolak</span>
                <span class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center text-xs font-bold">
                    <i data-lucide="x-circle" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $rejectedCount }}</span>
                <span class="text-[11px] font-bold text-rose-700">Ditolak Manager</span>
            </div>
            <p class="text-[10px] text-slate-400 mt-1">Data awal dipertahankan tanpa perubahan</p>
        </a>
    </div>

    <!-- Filter Tab Bar -->
    <div class="flex items-center gap-2 border-b border-slate-200 pb-3 text-xs overflow-x-auto">
        <a href="{{ route('dashboard.admin.change-requests', ['status' => 'all']) }}" 
           class="px-3.5 py-1.5 rounded-lg font-semibold transition-colors {{ $status === 'all' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
            Semua Pengajuan ({{ $changeRequests->total() }})
        </a>
        <a href="{{ route('dashboard.admin.change-requests', ['status' => 'pending_admin']) }}" 
           class="px-3.5 py-1.5 rounded-lg font-semibold transition-colors flex items-center gap-1.5 {{ $status === 'pending_admin' ? 'bg-amber-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
            <span>Perlu Verifikasi Admin</span>
            @if($pendingAdminCount > 0)
                <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold {{ $status === 'pending_admin' ? 'bg-amber-800 text-amber-100' : 'bg-amber-100 text-amber-800' }}">
                    {{ $pendingAdminCount }}
                </span>
            @endif
        </a>
        <a href="{{ route('dashboard.admin.change-requests', ['status' => 'pending_manager']) }}" 
           class="px-3.5 py-1.5 rounded-lg font-semibold transition-colors flex items-center gap-1.5 {{ $status === 'pending_manager' ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
            <span>Menunggu Manager</span>
            @if($pendingManagerCount > 0)
                <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold {{ $status === 'pending_manager' ? 'bg-indigo-800 text-indigo-100' : 'bg-indigo-100 text-indigo-800' }}">
                    {{ $pendingManagerCount }}
                </span>
            @endif
        </a>
        <a href="{{ route('dashboard.admin.change-requests', ['status' => 'approved']) }}" 
           class="px-3.5 py-1.5 rounded-lg font-semibold transition-colors {{ $status === 'approved' ? 'bg-emerald-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
            Disetujui ({{ $approvedCount }})
        </a>
        <a href="{{ route('dashboard.admin.change-requests', ['status' => 'rejected']) }}" 
           class="px-3.5 py-1.5 rounded-lg font-semibold transition-colors {{ $status === 'rejected' ? 'bg-rose-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
            Ditolak ({{ $rejectedCount }})
        </a>
    </div>

    <!-- Tabel Daftar Pengajuan Perubahan CS -->
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-800 font-bold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th scope="col" class="py-3.5 px-4">Tiket & No. Resi</th>
                        <th scope="col" class="py-3.5 px-4">Pengirim / Pemohon CS</th>
                        <th scope="col" class="py-3.5 px-4">Pesan Rincian dari CS</th>
                        <th scope="col" class="py-3.5 px-4">Catatan Admin & Draft</th>
                        <th scope="col" class="py-3.5 px-4">Status Alur Kerja</th>
                        <th scope="col" class="py-3.5 px-4 text-center">Tindakan Admin</th>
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
                                    <span class="block text-[10px] text-slate-500 font-mono">
                                        Tarif: Rp {{ number_format($cr->shipment->total_tarif, 0, ',', '.') }} | {{ number_format($cr->shipment->total_berat, 1) }} Kg
                                    </span>
                                @else
                                    <span class="font-bold text-rose-600 italic">Kargo Telah Dihapus</span>
                                @endif
                            </td>

                            <!-- Pemohon CS -->
                            <td class="py-3.5 px-4">
                                <p class="font-bold text-slate-900">{{ optional($cr->requester)->name ?? 'Customer Service' }}</p>
                                <span class="text-[10px] text-slate-400 block">{{ $cr->created_at->format('d/m/Y H:i') }} WIB</span>
                                @if($cr->cs_request_type === 'delete')
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-bold bg-rose-50 text-rose-700 border border-rose-200 mt-1">
                                        Usul Pembatalan
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-bold bg-amber-50 text-amber-800 border border-amber-200 mt-1">
                                        Usul Perubahan
                                    </span>
                                @endif
                            </td>

                            <!-- Pesan Rincian dari CS (1 Baris Ellipsis) -->
                            <td class="py-3.5 px-3 max-w-[180px] xl:max-w-[210px]">
                                <p class="text-xs text-slate-800 font-medium bg-slate-50 px-2.5 py-1.5 rounded-lg border border-slate-200/80 truncate" title="{{ $cr->cs_message }}">
                                    "{{ $cr->cs_message }}"
                                </p>
                            </td>

                            <!-- Catatan Admin & Draft (1 Baris Ellipsis) -->
                            <td class="py-3.5 px-3 max-w-[180px] xl:max-w-[210px]">
                                @if($cr->admin_notes)
                                    <p class="text-xs text-slate-700 bg-slate-50 px-2.5 py-1.5 rounded-lg border border-slate-200/80 truncate" title="{{ $cr->admin_notes }}">
                                        {{ $cr->admin_notes }}
                                    </p>
                                    @if($cr->proposed_data)
                                        <span class="text-[10px] font-semibold text-indigo-700 block mt-1 truncate">
                                            &bull; Draft usulan tersimpan
                                        </span>
                                    @endif
                                @else
                                    <span class="text-[11px] text-amber-700 font-semibold flex items-center gap-1 whitespace-nowrap">
                                        <i data-lucide="alert-circle" class="w-3.5 h-3.5 shrink-0"></i>
                                        Belum diverifikasi Admin
                                    </span>
                                @endif
                            </td>

                            <!-- Status Alur Kerja -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($cr->status === 'approved')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i data-lucide="check-circle" class="w-3 h-3"></i> Disetujui Manager
                                    </span>
                                @elseif($cr->status === 'rejected')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        <i data-lucide="x-circle" class="w-3 h-3"></i> Ditolak Manager
                                    </span>
                                @elseif($cr->status === 'pending_manager')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        <i data-lucide="clock" class="w-3 h-3"></i> Menunggu Manager
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        <i data-lucide="clock" class="w-3 h-3"></i> Menunggu Admin
                                    </span>
                                @endif
                            </td>

                            <!-- Tindakan Admin (Ikon Responsif) -->
                            <td class="py-3.5 px-3 text-right whitespace-nowrap">
                                <script>window.dtsCr = window.dtsCr || {}; window.dtsCr[{{ $cr->id }}] = @json($cr);</script>
                                @if($cr->status === 'pending_admin' && $cr->shipment)
                                    <button type="button"
                                            @click="openProcessModal(window.dtsCr[{{ $cr->id }}])"
                                            title="Proses & Ajukan ke Manager"
                                            aria-label="Proses & Ajukan"
                                            class="w-8 h-8 inline-flex items-center justify-center rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white shadow-2xs transition-colors">
                                        <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                    </button>
                                @else
                                    <button type="button"
                                            @click="openDetailModal(window.dtsCr[{{ $cr->id }}])"
                                            title="Lihat Detail Draft & Riwayat"
                                            aria-label="Lihat Detail Draft"
                                            class="w-8 h-8 inline-flex items-center justify-center rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 transition-colors">
                                        <i data-lucide="info" class="w-3.5 h-3.5"></i>
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                <i data-lucide="inbox" class="w-8 h-8 mx-auto text-slate-300 mb-2"></i>
                                <p class="font-medium">Tidak ada permohonan perubahan data kargo yang ditemukan.</p>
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

    <!-- Modal Form: Proses & Eskalasi ke Manager (Alpine.js) -->
    <div x-show="processModalOpen" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs">
        <div class="bg-white rounded-2xl max-w-5xl w-full p-6 space-y-4 shadow-xl border border-slate-200 my-8"
             @click.outside="processModalOpen = false">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Verifikasi Draft Perubahan Data & Eskalasi ke Manager</h3>
                    <p class="text-xs text-slate-500" x-text="'Tiket #CR-' + (selectedItem ? String(selectedItem.id).padStart(4, '0') : '') + ' | Resi: ' + (selectedItem && selectedItem.shipment ? selectedItem.shipment.no_resi : '')"></p>
                </div>
                <button type="button" @click="processModalOpen = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <div class="max-h-[75vh] overflow-y-auto pr-1 space-y-4">
                <!-- Box Pesan Permintaan Asli dari CS -->
                <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-950 space-y-1">
                    <span class="font-bold block text-[10px] uppercase text-amber-800">Permintaan Customer Service:</span>
                    <p class="font-semibold italic leading-relaxed" x-text="'&ldquo;' + (selectedItem ? selectedItem.cs_message : '') + '&rdquo;'"></p>
                    <div class="text-[10px] text-amber-700 flex items-center gap-2 pt-1 border-t border-amber-200/80">
                        <span>Pemohon: <strong x-text="selectedItem && selectedItem.requester ? selectedItem.requester.name : 'CS'"></strong></span>
                        <span>&bull;</span>
                        <span>Tanggal Pengajuan: <strong x-text="selectedItem ? window.dtsFmtDateTime(selectedItem.created_at) : '-'"></strong></span>
                        <span>&bull;</span>
                        <span>Jenis: <strong x-text="selectedItem && selectedItem.cs_request_type === 'delete' ? 'Pembatalan Kargo' : 'Perubahan Data'"></strong></span>
                    </div>
                </div>

                <!-- DETAIL INFORMASI LENGKAP BOOKING YANG INGIN DIUBAH -->
                <div class="border border-blue-200 rounded-xl overflow-hidden bg-blue-50/20">
                    <button type="button" @click="showBookingDetail = !showBookingDetail"
                            class="w-full px-4 py-2.5 bg-blue-50 border-b border-blue-200 flex items-center justify-between text-xs font-bold text-blue-900">
                        <span class="flex items-center gap-1.5">
                            <i data-lucide="info" class="w-4 h-4 text-blue-600"></i>
                            Detail Informasi Lengkap Booking Saat Ini (Sebelum Perubahan)
                        </span>
                        <span class="text-[11px] font-semibold" x-text="showBookingDetail ? 'Sembunyikan ▲' : 'Tampilkan ▼'"></span>
                    </button>
                    <div x-show="showBookingDetail" class="p-4">
                        @include('partials.detail-booking', ['var' => 'activeBookingDetail'])
                    </div>
                </div>

                <form :action="'{{ url('dashboard/admin/change-requests') }}/' + (selectedItem ? selectedItem.id : '') + '/escalate'" 
                      method="POST" 
                      class="space-y-4">
                    @csrf
                    <input type="hidden" name="has_ftz_input" value="1">

                    <!-- Form Usulan Perubahan Data jika tipe UPDATE -->
                    <template x-if="selectedItem && selectedItem.cs_request_type === 'update' && selectedItem.shipment">
                        <div class="space-y-4 p-4 bg-slate-50 rounded-xl border border-slate-200 text-xs">
                            <span class="font-bold text-slate-900 block text-xs border-b border-slate-200 pb-2">Form Ubah / Revisi Data Booking (Sesuai Permintaan CS):</span>
                            
                            <!-- Keuangan Freight & PPJK -->
                            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Tarif Freight (Rp)</label>
                                    <input type="number" name="tarif_freight" :value="selectedItem.shipment.tarif_freight || 0" step="100" class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Jasa Dokumen PPJK (Rp)</label>
                                    <input type="number" name="jasa_dokumen" :value="selectedItem.shipment.jasa_dokumen || 0" step="100" class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Total Tagihan Invoice (Rp) *</label>
                                    <input type="number" name="total_tarif" :value="selectedItem.shipment.total_tarif || 0" step="100" required class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-blue-700 font-bold font-mono">
                                </div>
                                <div class="flex items-end pb-1">
                                    <label class="flex items-center gap-1.5 cursor-pointer">
                                        <input type="checkbox" name="fasilitas_ftz" value="1" :checked="selectedItem.shipment.fasilitas_ftz" class="w-4 h-4 text-blue-600 rounded border-slate-300">
                                        <span class="text-[11px] font-bold text-slate-700">Bebas PPN FTZ 070</span>
                                    </label>
                                </div>
                            </div>

                            <!-- Pajak Pabean BM, PPH, PPN -->
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-3 rounded-lg bg-amber-50/40 border border-amber-200">
                                <div>
                                    <label class="block font-semibold text-amber-900 mb-1">Total BM (Rp) / Persen (%)</label>
                                    <div class="grid grid-cols-2 gap-1.5">
                                        <input type="number" name="total_bm" :value="selectedItem.shipment.total_bm || 0" placeholder="Total BM" class="w-full px-2 py-1.5 text-xs bg-white border border-amber-300 rounded-lg font-mono">
                                        <input type="number" step="0.1" name="persen_bm" :value="selectedItem.shipment.persen_bm || 7.5" placeholder="%" class="w-full px-2 py-1.5 text-xs bg-white border border-amber-300 rounded-lg font-mono">
                                    </div>
                                </div>
                                <div>
                                    <label class="block font-semibold text-purple-900 mb-1">Total PPH (Rp) / Persen (%)</label>
                                    <div class="grid grid-cols-2 gap-1.5">
                                        <input type="number" name="total_pph" :value="selectedItem.shipment.total_pph || 0" placeholder="Total PPH" class="w-full px-2 py-1.5 text-xs bg-white border border-purple-300 rounded-lg font-mono">
                                        <input type="number" step="0.1" name="persen_pph" :value="selectedItem.shipment.persen_pph || 2.5" placeholder="%" class="w-full px-2 py-1.5 text-xs bg-white border border-purple-300 rounded-lg font-mono">
                                    </div>
                                </div>
                                <div>
                                    <label class="block font-semibold text-blue-900 mb-1">Total PPN Pabean (Rp) / Persen (%)</label>
                                    <div class="grid grid-cols-2 gap-1.5">
                                        <input type="number" name="total_ppn" :value="selectedItem.shipment.total_ppn || 0" placeholder="Total PPN" class="w-full px-2 py-1.5 text-xs bg-white border border-blue-300 rounded-lg font-mono">
                                        <input type="number" step="0.1" name="persen_ppn" :value="selectedItem.shipment.persen_ppn || 11" placeholder="%" class="w-full px-2 py-1.5 text-xs bg-white border border-blue-300 rounded-lg font-mono">
                                    </div>
                                </div>
                            </div>

                            <!-- Muatan -->
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Total Koli / Pcs *</label>
                                    <input type="number" name="total_pcs" :value="selectedItem.shipment.total_pcs || 1" required class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Total Berat (Kg) *</label>
                                    <input type="number" name="total_berat" :value="selectedItem.shipment.total_berat || 0" step="0.01" required class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Total Volume (CBM) *</label>
                                    <input type="number" name="total_volume" :value="selectedItem.shipment.total_volume || 0" step="0.001" required class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono">
                                </div>
                            </div>

                            <!-- Pengirim & Penerima & Vendor -->
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Nama Pengirim (Shipper)</label>
                                    <input type="text" name="pengirim_nama" :value="selectedItem.shipment.pengirim_nama || ''" class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Nama Penerima (Consignee)</label>
                                    <input type="text" name="penerima_nama" :value="selectedItem.shipment.penerima_nama || ''" class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Nama Vendor (Jika Pihak Ketiga)</label>
                                    <input type="text" name="vendor_nama" :value="selectedItem.shipment.vendor_nama || ''" class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                                </div>
                            </div>

                            <!-- Rute, Port & Kontainer -->
                            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Kota Asal</label>
                                    <input type="text" name="kota_asal" :value="selectedItem.shipment.kota_asal || ''" class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Kota Tujuan</label>
                                    <input type="text" name="kota_tujuan" :value="selectedItem.shipment.kota_tujuan || ''" class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Port of Loading</label>
                                    <input type="text" name="port_of_loading" :value="selectedItem.shipment.port_of_loading || ''" class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Port of Discharge</label>
                                    <input type="text" name="port_of_discharge" :value="selectedItem.shipment.port_of_discharge || ''" class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg">
                                </div>
                            </div>

                            <!-- PO, Kapal, Voyage, B/L & Kontainer -->
                            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">No. PO Pelanggan</label>
                                    <input type="text" name="no_po_pelanggan" :value="selectedItem.shipment.no_po_pelanggan || ''" class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Nama Kapal / Vessel</label>
                                    <input type="text" name="nama_kapal" :value="selectedItem.shipment.nama_kapal || ''" class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">No. Voyage</label>
                                    <input type="text" name="no_voyage" :value="selectedItem.shipment.no_voyage || ''" class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">No. Kontainer</label>
                                    <input type="text" name="no_kontainer" :value="selectedItem.shipment.no_kontainer || ''" class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg font-mono">
                                </div>
                            </div>
                        </div>
                    </template>

                    <!-- Box Khusus jika tipe DELETE -->
                    <template x-if="selectedItem && selectedItem.cs_request_type === 'delete'">
                        <div class="p-3.5 bg-rose-50 rounded-xl border border-rose-200 text-xs text-rose-900 space-y-1">
                            <span class="font-bold block">Konfirmasi Pengusulan Pembatalan Kargo:</span>
                            <p class="leading-relaxed">
                                Permohonan ini akan diteruskan ke Manager untuk menghapus nomor resi <strong x-text="selectedItem && selectedItem.shipment ? selectedItem.shipment.no_resi : ''"></strong> dari sistem secara permanen. Pastikan kargo belum dimuat ke armada.
                            </p>
                        </div>
                    </template>

                    <!-- Catatan / Konfirmasi dari Admin untuk Manager -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Verifikasi Admin untuk General Manager *</label>
                        <textarea name="admin_notes" 
                                  rows="2" 
                                  required 
                                  placeholder="Contoh: Sudah diverifikasi dengan PO terbaru pelanggan dan timbangan gudang Batu Ampar. Data draft di atas siap disetujui..." 
                                  class="w-full px-3.5 py-2 text-xs bg-white border border-slate-300 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600 leading-relaxed"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="processModalOpen = false" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-2xs flex items-center gap-1.5">
                            <i data-lucide="send" class="w-3.5 h-3.5"></i>
                            <span>Kirim Konfirmasi ke Manager</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Detail Draft & Detail Booking (Read-only View) -->
    <div x-show="detailModalOpen" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs">
        <div class="bg-white rounded-2xl max-w-4xl w-full p-6 space-y-4 shadow-xl border border-slate-200 my-8"
             @click.outside="detailModalOpen = false">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-sm font-bold text-slate-900">Rincian Tiket Pengajuan & Detail Booking</h3>
                <button type="button" @click="detailModalOpen = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <div class="max-h-[75vh] overflow-y-auto pr-1 space-y-4 text-xs">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <span class="text-slate-400 block text-[10px] font-bold uppercase">Pesan Asli CS:</span>
                        <p class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 font-medium italic mt-0.5" x-text="selectedItem ? selectedItem.cs_message : ''"></p>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[10px] font-bold uppercase">Catatan Verifikasi Admin:</span>
                        <p class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 mt-0.5" x-text="selectedItem && selectedItem.admin_notes ? selectedItem.admin_notes : 'Belum ada catatan admin.'"></p>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[10px] font-bold uppercase">Keputusan Manager:</span>
                        <p class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 mt-0.5" x-text="selectedItem && selectedItem.manager_notes ? selectedItem.manager_notes : 'Menunggu keputusan Manager.'"></p>
                    </div>
                </div>

                @include('partials.detail-booking', ['var' => 'activeBookingDetail'])
            </div>

            <div class="flex justify-end pt-2 border-t border-slate-100">
                <button type="button" @click="detailModalOpen = false" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 rounded-xl">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    @include('partials.modal-pengiriman')

</div>
@endsection
