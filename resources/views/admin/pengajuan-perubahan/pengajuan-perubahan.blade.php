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

    /* ── Alpine state untuk form ubah data ── */
    modaLayanan: 'Darat (Land Freight) - Min. 100 Kg',
    isVendor: false,
    withContainer: false,
    tarifFreight: 0,
    jasaDokumen: 0,
    fasilitasFtz: true,
    persenPpn: 11,
    pengirimAlamat: '',
    penerimaAlamat: '',

    get isFcl() { return this.modaLayanan === 'Laut FCL (Full Container)'; },

    getChangedFields(item) {
        if (!item || !item.changed_fields) return [];
        let cf = item.changed_fields;
        if (typeof cf === 'string') {
            try { cf = JSON.parse(cf); } catch (e) { cf = []; }
        }
        return Array.isArray(cf) ? cf : [];
    },

    normalizeItem(item) {
        if (!item) return null;
        let cf = item.changed_fields;
        if (typeof cf === 'string') {
            try { cf = JSON.parse(cf); } catch (e) { cf = []; }
        }
        item.changed_fields = Array.isArray(cf) ? cf : [];

        let prev = item.previous_data;
        if (typeof prev === 'string') {
            try { prev = JSON.parse(prev); } catch (e) { prev = null; }
        }
        item.previous_data = prev && typeof prev === 'object' ? prev : null;

        let prop = item.proposed_data;
        if (typeof prop === 'string') {
            try { prop = JSON.parse(prop); } catch (e) { prop = null; }
        }
        item.proposed_data = prop && typeof prop === 'object' ? prop : null;

        return item;
    },

    openProcessModal(rawItem) {
        const item = this.normalizeItem(rawItem);
        this.selectedItem = item;
        this.activeBookingDetail = item ? item.shipment : null;
        this.showBookingDetail = true;
        this.processModalOpen = true;
        if (item && item.shipment) {
            this.modaLayanan = item.shipment.moda_layanan || 'Darat (Land Freight) - Min. 100 Kg';
            this.isVendor = !!item.shipment.is_vendor;
            this.withContainer = !!item.shipment.ukuran_kontainer || this.isFcl;
            this.tarifFreight = parseFloat(item.shipment.tarif_freight) || 0;
            this.jasaDokumen = parseFloat(item.shipment.jasa_dokumen) || 0;
            this.fasilitasFtz = !!item.shipment.fasilitas_ftz;
            this.persenPpn = parseFloat(item.shipment.persen_ppn) || 11;
            this.pengirimAlamat = item.shipment.pengirim_alamat || '';
            this.penerimaAlamat = item.shipment.penerima_alamat || '';
        } else {
            this.pengirimAlamat = '';
            this.penerimaAlamat = '';
        }
        this.$nextTick(() => { if (window.lucide) lucide.createIcons(); });
    },
    openDetailModal(rawItem) {
        const item = this.normalizeItem(rawItem);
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

                            <td class="py-3.5 px-3 max-w-[180px] xl:max-w-[210px]">
                                <p class="text-xs text-slate-800 font-medium bg-slate-50 px-2.5 py-1.5 rounded-lg border border-slate-200/80 truncate" title="{{ $cr->cs_message }}">
                                    "{{ $cr->cs_message }}"
                                </p>
                            </td>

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

    <!-- â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
         MODAL PROSES: FORM LENGKAP UBAH DATA (Seperti Input Booking)
         â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• -->
    <div x-show="processModalOpen"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto flex items-start justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
        <div class="bg-white rounded-2xl max-w-6xl w-full shadow-2xl border border-slate-200 my-6"
             @click.outside="processModalOpen = false">

            <!-- Header Modal -->
            <div class="flex items-center justify-between border-b border-slate-100 p-5 sticky top-0 bg-white z-10 rounded-t-2xl">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                        <i data-lucide="edit-3" class="w-4 h-4 text-indigo-600"></i>
                        Verifikasi & Draft Perubahan Data â€” Eskalasi ke Manager
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5" x-text="'Tiket #CR-' + (selectedItem ? String(selectedItem.id).padStart(4, '0') : '') + ' | Resi: ' + (selectedItem && selectedItem.shipment ? selectedItem.shipment.no_resi : '')"></p>
                </div>
                <button type="button" @click="processModalOpen = false" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg hover:bg-slate-100">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="p-5 space-y-5 max-h-[85vh] overflow-y-auto">

                <!-- Box Pesan CS -->
                <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-950 space-y-1">
                    <span class="font-bold block text-[10px] uppercase text-amber-800">Permintaan Customer Service:</span>
                    <p class="font-semibold italic leading-relaxed" x-text="'&ldquo;' + (selectedItem ? selectedItem.cs_message : '') + '&rdquo;'"></p>
                    <div class="text-[10px] text-amber-700 flex items-center gap-2 pt-1 border-t border-amber-200/80">
                        <span>Pemohon: <strong x-text="selectedItem && selectedItem.requester ? selectedItem.requester.name : 'CS'"></strong></span>
                        <span>&bull;</span>
                        <span>Tanggal: <strong x-text="selectedItem ? window.dtsFmtDateTime(selectedItem.created_at) : '-'"></strong></span>
                        <span>&bull;</span>
                        <span>Jenis: <strong x-text="selectedItem && selectedItem.cs_request_type === 'delete' ? 'Pembatalan Kargo' : 'Perubahan Data'"></strong></span>
                    </div>
                </div>

                <!-- Detail Booking Existing (Collapsible) -->
                <div class="border border-blue-200 rounded-xl overflow-hidden">
                    <button type="button" @click="showBookingDetail = !showBookingDetail"
                            class="w-full px-4 py-2.5 bg-blue-50 border-b border-blue-200 flex items-center justify-between text-xs font-bold text-blue-900">
                        <span class="flex items-center gap-1.5">
                            <i data-lucide="info" class="w-4 h-4 text-blue-600"></i>
                            Data Booking Saat Ini (Sebelum Perubahan)
                        </span>
                        <span class="text-[11px] font-semibold" x-text="showBookingDetail ? 'Sembunyikan â–²' : 'Tampilkan â–¼'"></span>
                    </button>
                    <div x-show="showBookingDetail" class="p-4">
                @include('partials.detail-booking', ['var' => 'activeBookingDetail'])
                    </div>
                </div>

                <!-- FORM UBAH DATA (Hanya untuk tipe UPDATE) -->
                <template x-if="selectedItem && selectedItem.cs_request_type === 'update' && selectedItem.shipment">
                    <div>
                        <form :action="'{{ url('dashboard/admin/change-requests') }}/' + (selectedItem ? selectedItem.id : '') + '/escalate'"
                              method="POST"
                              class="space-y-5">
                            @csrf
                            <input type="hidden" name="has_ftz_input" value="1">
                            <input type="hidden" name="has_vendor_input" value="1">

                            <div class="p-3.5 rounded-xl bg-indigo-50 border border-indigo-200 flex items-center gap-2 text-xs text-indigo-900">
                                <i data-lucide="pencil-line" class="w-4 h-4 text-indigo-600 shrink-0"></i>
                                <span class="font-semibold">Isi form di bawah sesuai data terbaru yang disetujui. Semua field yang tidak diubah akan tetap memakai nilai lama.</span>
                            </div>

                            {{-- â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
                                 SECTION 1: DATA PENGIRIM & PENERIMA
                                 â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• --}}
                            <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-5">
                                <h4 class="text-xs font-bold text-slate-900 border-b border-slate-100 pb-2 flex items-center gap-1.5">
                                    <i data-lucide="users" class="w-4 h-4 text-blue-600"></i> 1. Data Pengirim & Penerima (Shipper & Consignee)
                                </h4>

                                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                                    <!-- PENGIRIM -->
                                    <div class="bg-slate-50 p-4 rounded-xl border border-slate-200 space-y-3">
                                        <h5 class="text-[11px] font-bold uppercase tracking-wider text-blue-700 flex items-center gap-1.5 border-b border-slate-200 pb-2">
                                            <i data-lucide="building-2" class="w-3.5 h-3.5"></i> Pengirim / Shipper (Origin)
                                        </h5>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                            <div class="sm:col-span-2">
                                                <label class="block text-xs font-bold text-slate-700 mb-1">Nama Perusahaan Pengirim *</label>
                                                <input type="text" name="pengirim_nama" :value="selectedItem.shipment.pengirim_nama || ''" required
                                                       class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-slate-700 mb-1">Nama PIC Pengirim</label>
                                                <input type="text" name="pengirim_pic" :value="selectedItem.shipment.pengirim_pic || ''"
                                                       class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-slate-700 mb-1">No. WhatsApp / Telepon</label>
                                                <input type="text" name="pengirim_telepon" :value="selectedItem.shipment.pengirim_telepon || ''"
                                                       class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-slate-700 mb-1">NPWP Pengirim</label>
                                                <input type="text" name="pengirim_npwp" :value="selectedItem.shipment.pengirim_npwp || ''"
                                                       class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono">
                                            </div>
                                            <div class="sm:col-span-2">
                                                <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Lengkap Pengirim</label>
                                                <textarea name="pengirim_alamat" rows="2"
                                                           x-model="pengirimAlamat"
                                                           class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600"></textarea>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-slate-700 mb-1">Provinsi Pengirim</label>
                                                <select name="pengirim_provinsi" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                                                    <option value="">-- Pilih Provinsi --</option>
                                                    @foreach($provincesList as $prov)
                                                        <option value="{{ $prov }}" x-bind:selected="selectedItem.shipment.pengirim_provinsi === '{{ $prov }}'">{{ $prov }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Kabupaten</label>
                                                <input type="text" name="pengirim_kota" :value="selectedItem.shipment.pengirim_kota || ''"
                                                       class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-slate-700 mb-1">Kecamatan</label>
                                                <input type="text" name="pengirim_kecamatan" :value="selectedItem.shipment.pengirim_kecamatan || ''"
                                                       class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-slate-700 mb-1">Kelurahan</label>
                                                <input type="text" name="pengirim_kelurahan" :value="selectedItem.shipment.pengirim_kelurahan || ''"
                                                       class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-slate-700 mb-1">Kode Pos</label>
                                                <input type="text" name="pengirim_kodepos" :value="selectedItem.shipment.pengirim_kodepos || ''"
                                                       class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- PENERIMA -->
                                    <div class="bg-slate-50 p-4 rounded-xl border border-slate-200 space-y-3">
                                        <h5 class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 flex items-center gap-1.5 border-b border-slate-200 pb-2">
                                            <i data-lucide="map-pin" class="w-3.5 h-3.5"></i> Penerima / Consignee (Destination)
                                        </h5>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                            <div class="sm:col-span-2">
                                                <label class="block text-xs font-bold text-slate-700 mb-1">Nama Perusahaan Penerima *</label>
                                                <input type="text" name="penerima_nama" :value="selectedItem.shipment.penerima_nama || ''" required
                                                       class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-slate-700 mb-1">Nama PIC Penerima</label>
                                                <input type="text" name="penerima_pic" :value="selectedItem.shipment.penerima_pic || ''"
                                                       class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-slate-700 mb-1">No. WhatsApp / Telepon</label>
                                                <input type="text" name="penerima_telepon" :value="selectedItem.shipment.penerima_telepon || ''"
                                                       class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-slate-700 mb-1">NPWP Penerima</label>
                                                <input type="text" name="penerima_npwp" :value="selectedItem.shipment.penerima_npwp || ''"
                                                       class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono">
                                            </div>
                                            <div class="sm:col-span-2">
                                                <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Lengkap Penerima</label>
                                                <textarea name="penerima_alamat" rows="2"
                                                           x-model="penerimaAlamat"
                                                           class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600"></textarea>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-slate-700 mb-1">Provinsi Penerima</label>
                                                <select name="penerima_provinsi" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                                                    <option value="">-- Pilih Provinsi --</option>
                                                    @foreach($provincesList as $prov)
                                                        <option value="{{ $prov }}" x-bind:selected="selectedItem.shipment.penerima_provinsi === '{{ $prov }}'">{{ $prov }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Kabupaten</label>
                                                <input type="text" name="penerima_kota" :value="selectedItem.shipment.penerima_kota || ''"
                                                       class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-slate-700 mb-1">Kecamatan</label>
                                                <input type="text" name="penerima_kecamatan" :value="selectedItem.shipment.penerima_kecamatan || ''"
                                                       class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-slate-700 mb-1">Kelurahan</label>
                                                <input type="text" name="penerima_kelurahan" :value="selectedItem.shipment.penerima_kelurahan || ''"
                                                       class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-slate-700 mb-1">Kode Pos</label>
                                                <input type="text" name="penerima_kodepos" :value="selectedItem.shipment.penerima_kodepos || ''"
                                                       class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Vendor (Third-Party Billing) -->
                                <div class="pt-2 border-t border-slate-100">
                                    <div class="flex items-center gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200">
                                        <input type="checkbox" id="adm_is_vendor" name="is_vendor" value="1"
                                               x-model="isVendor"
                                               class="w-4 h-4 text-blue-600 rounded border-slate-300 focus:ring-blue-500 cursor-pointer">
                                        <label for="adm_is_vendor" class="text-xs font-bold text-slate-800 cursor-pointer select-none flex items-center gap-1.5">
                                            <i data-lucide="briefcase" class="w-4 h-4 text-slate-500"></i>
                                            Pengiriman diwakilkan / dibayar melalui Vendor (Pihak Ketiga)?
                                        </label>
                                    </div>
                                    <div x-show="isVendor" x-cloak class="mt-3 bg-slate-50 border border-slate-300 rounded-xl p-4 space-y-3">
                                        <h5 class="text-[11px] font-bold uppercase tracking-wider text-blue-800 flex items-center gap-1.5 border-b border-slate-200 pb-2">
                                            <i data-lucide="building" class="w-3.5 h-3.5"></i> Data Vendor / Bill To (Pihak Ketiga)
                                        </h5>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <div>
                                                <label class="block text-xs font-bold text-slate-700 mb-1">Nama Perusahaan Vendor</label>
                                                <input type="text" name="vendor_nama" :value="selectedItem.shipment.vendor_nama || ''"
                                                       class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-slate-700 mb-1">NPWP Vendor</label>
                                                <input type="text" name="vendor_npwp" :value="selectedItem.shipment.vendor_npwp || ''"
                                                       class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-slate-700 mb-1">Nama PIC Vendor</label>
                                                <input type="text" name="vendor_pic" :value="selectedItem.shipment.vendor_pic || ''"
                                                       class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-slate-700 mb-1">No. Telepon / WA Vendor</label>
                                                <input type="text" name="vendor_telepon" :value="selectedItem.shipment.vendor_telepon || ''"
                                                       class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-slate-700 mb-1">Kota Vendor</label>
                                                <input type="text" name="vendor_kota" :value="selectedItem.shipment.vendor_kota || ''"
                                                       class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Vendor</label>
                                                <input type="text" name="vendor_alamat" :value="selectedItem.shipment.vendor_alamat || ''"
                                                       class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Dokumen Referensi -->
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-3.5 bg-slate-50 rounded-xl border border-slate-200">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">No. PO Pelanggan</label>
                                        <input type="text" name="no_po_pelanggan" :value="selectedItem.shipment.no_po_pelanggan || ''"
                                               class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">No. Invoice Pelanggan</label>
                                        <input type="text" name="no_invoice_pelanggan" :value="selectedItem.shipment.no_invoice_pelanggan || ''"
                                               class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">No. B/L (Bill of Lading)</label>
                                        <input type="text" name="no_bl" :value="selectedItem.shipment.no_bl || ''"
                                               class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono">
                                    </div>
                                </div>
                            </div>

                            {{-- â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
                                 SECTION 2: FREIGHT, RUTE & KONTAINER
                                 â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• --}}
                            <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-5">
                                <h4 class="text-xs font-bold text-slate-900 border-b border-slate-100 pb-2 flex items-center gap-1.5">
                                    <i data-lucide="ship" class="w-4 h-4 text-blue-600"></i> 2. Layanan Freight, Rute & Spesifikasi Kontainer
                                </h4>

                                <!-- Moda Layanan, Port, Hub -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Moda Layanan *</label>
                                        <select name="moda_layanan" x-model="modaLayanan" required
                                                class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-bold focus:outline-none focus:ring-2 focus:ring-blue-600">
                                            <option value="Darat (Land Freight) - Min. 100 Kg">Darat (Land Freight) - Min. 100 Kg</option>
                                            <option value="Laut LCL (Sea Freight) - Min. 2 CBM">Laut LCL (Sea Freight) - Min. 2 CBM</option>
                                            <option value="Laut FCL (Full Container)">Laut FCL (Full Container)</option>
                                            <option value="Udara (Air Freight) - Min. 10 Kg">Udara (Air Freight) - Min. 10 Kg</option>
                                            <option value="Darat + Laut (Kombinasi)">Darat + Laut (Kombinasi)</option>
                                            <option value="Darat + Udara (Kombinasi)">Darat + Udara (Kombinasi)</option>
                                            <option value="Laut + Udara (Kombinasi)">Laut + Udara (Kombinasi)</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Port of Loading (Pelabuhan Asal) *</label>
                                        <input type="text" name="port_of_loading" :value="selectedItem.shipment.port_of_loading || ''" required
                                               class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Port of Discharge (Pelabuhan Tujuan) *</label>
                                        <input type="text" name="port_of_discharge" :value="selectedItem.shipment.port_of_discharge || ''" required
                                               class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-600">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Hub Asal *</label>
                                        <input type="text" name="kota_asal" :value="selectedItem.shipment.kota_asal || ''" required
                                               class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-bold uppercase focus:outline-none focus:ring-2 focus:ring-blue-600">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Hub Tujuan *</label>
                                        <input type="text" name="kota_tujuan" :value="selectedItem.shipment.kota_tujuan || ''" required
                                               class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-bold uppercase focus:outline-none focus:ring-2 focus:ring-blue-600">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Kapal / Vessel</label>
                                        <input type="text" name="nama_kapal" :value="selectedItem.shipment.nama_kapal || ''"
                                               class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">No. Voyage</label>
                                        <input type="text" name="no_voyage" :value="selectedItem.shipment.no_voyage || ''"
                                               class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-semibold">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">No. Faktur Pajak</label>
                                        <input type="text" name="no_faktur_pajak" :value="selectedItem.shipment.no_faktur_pajak || ''"
                                               class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono">
                                    </div>
                                </div>

                                <!-- Tanggal -->
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Berangkat (ETD)</label>
                                        <input type="date" name="etd"
                                               :value="selectedItem.shipment.etd ? selectedItem.shipment.etd.substring(0,10) : ''"
                                               class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Tiba (ETA)</label>
                                        <input type="date" name="eta"
                                               :value="selectedItem.shipment.eta ? selectedItem.shipment.eta.substring(0,10) : ''"
                                               class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Jatuh Tempo Pembayaran (Due Date)</label>
                                        <input type="date" name="tanggal_jatuh_tempo"
                                               :value="selectedItem.shipment.tanggal_jatuh_tempo ? selectedItem.shipment.tanggal_jatuh_tempo.substring(0,10) : ''"
                                               class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                                    </div>
                                </div>

                                <!-- Kontainer -->
                                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                                    <div class="flex items-center gap-2.5 mb-3">
                                        <input type="checkbox" id="adm_with_container" x-model="withContainer"
                                               class="w-4 h-4 text-blue-600 rounded border-slate-300 focus:ring-blue-500 cursor-pointer">
                                        <label for="adm_with_container" class="text-xs font-bold text-slate-800 cursor-pointer select-none">
                                            Sertakan / Ubah Spesifikasi & Nomor Kontainer
                                        </label>
                                        <span class="text-[11px] font-semibold px-2 py-0.5 rounded ml-auto"
                                              :class="withContainer ? 'bg-blue-100 text-blue-700' : 'bg-slate-200 text-slate-500'"
                                              x-text="withContainer ? 'FCL / Kontainer Aktif' : 'Non-Kontainer'"></span>
                                    </div>
                                    <div x-show="withContainer" x-cloak class="space-y-3">
                                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                            <div>
                                                <label class="block text-xs font-bold text-slate-700 mb-1">Ukuran Kontainer</label>
                                                <select name="ukuran_kontainer" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-bold focus:outline-none focus:ring-2 focus:ring-blue-600">
                                                    <option value="Container 20 Feet" x-bind:selected="selectedItem.shipment.ukuran_kontainer === 'Container 20 Feet'">Container 20 Feet</option>
                                                    <option value="Container 40 Feet" x-bind:selected="selectedItem.shipment.ukuran_kontainer === 'Container 40 Feet'">Container 40 Feet</option>
                                                    <option value="Container 40 Feet HC" x-bind:selected="selectedItem.shipment.ukuran_kontainer === 'Container 40 Feet HC'">Container 40 Feet HC</option>
                                                    <option value="Other" x-bind:selected="selectedItem.shipment.ukuran_kontainer === 'Other'">Other</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-slate-700 mb-1">Jumlah Kontainer (Unit)</label>
                                                <input type="number" name="jumlah_kontainer" :value="selectedItem.shipment.jumlah_kontainer || 1" min="1"
                                                       class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono font-bold focus:outline-none focus:ring-2 focus:ring-blue-600">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-slate-700 mb-1">No. Kontainer</label>
                                                <input type="text" name="no_kontainer" :value="selectedItem.shipment.no_kontainer || ''"
                                                       placeholder="Contoh: SPIL8821904"
                                                       class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono font-bold uppercase focus:outline-none focus:ring-2 focus:ring-blue-600">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
                                 SECTION 3: RINCIAN BARANG & MUATAN
                                 â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• --}}
                            <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
                                <h4 class="text-xs font-bold text-slate-900 border-b border-slate-100 pb-2 flex items-center gap-1.5">
                                    <i data-lucide="package" class="w-4 h-4 text-blue-600"></i> 3. Muatan & Bobot Kargo
                                </h4>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Total Koli / Pcs *</label>
                                        <input type="number" name="total_pcs" :value="selectedItem.shipment.total_pcs || 1" min="1" required
                                               class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono font-bold focus:outline-none focus:ring-2 focus:ring-blue-600">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Total Berat (Kg) *</label>
                                        <input type="number" name="total_berat" :value="selectedItem.shipment.total_berat || 0" step="0.01" min="0" required
                                               class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono font-bold focus:outline-none focus:ring-2 focus:ring-blue-600">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Total Volume (CBM)</label>
                                        <input type="number" name="total_volume" :value="selectedItem.shipment.total_volume || 0" step="0.001" min="0"
                                               class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 font-mono font-bold focus:outline-none focus:ring-2 focus:ring-blue-600">
                                    </div>
                                </div>
                            </div>

                            {{-- â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
                                 SECTION 4: TARIF & PAJAK KEPABEANAN
                                 â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• --}}
                            <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
                                <h4 class="text-xs font-bold text-slate-900 border-b border-slate-100 pb-2 flex items-center gap-1.5">
                                    <i data-lucide="receipt" class="w-4 h-4 text-blue-600"></i> 4. Tarif, Pajak Kepabeanan & Rincian Invoice
                                </h4>

                                <!-- Pajak Kepabeanan (BM, PPH, PPN) -->
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <!-- BEA MASUK -->
                                    <div class="bg-amber-50/40 border border-amber-200 rounded-xl p-3.5 space-y-2.5">
                                        <span class="text-xs font-bold text-amber-900 flex items-center gap-1.5">
                                            <i data-lucide="anchor" class="w-3.5 h-3.5 text-amber-600"></i> Bea Masuk (BM)
                                        </span>
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Harga Satuan Barang BM (Rp)</label>
                                            <input type="number" name="harga_bm" :value="selectedItem.shipment.harga_bm || 0" min="0"
                                                   class="w-full px-2.5 py-1.5 text-xs bg-white border border-amber-300 rounded-lg font-mono font-bold focus:outline-none focus:ring-2 focus:ring-amber-500">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tarif BM (%)</label>
                                            <input type="number" step="0.1" name="persen_bm" :value="selectedItem.shipment.persen_bm ?? 5" min="0" max="100"
                                                   class="w-full px-2.5 py-1.5 text-xs bg-white border border-amber-300 rounded-lg font-mono font-bold focus:outline-none focus:ring-2 focus:ring-amber-500">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Total BM (Rp)</label>
                                            <input type="number" name="total_bm" :value="selectedItem.shipment.total_bm || 0" min="0"
                                                   class="w-full px-2.5 py-1.5 text-xs bg-white border border-amber-300 rounded-lg font-mono font-bold focus:outline-none focus:ring-2 focus:ring-amber-500">
                                        </div>
                                    </div>

                                    <!-- PPH -->
                                    <div class="bg-purple-50/40 border border-purple-200 rounded-xl p-3.5 space-y-2.5">
                                        <span class="text-xs font-bold text-purple-900 flex items-center gap-1.5">
                                            <i data-lucide="percent" class="w-3.5 h-3.5 text-purple-600"></i> PPH (Pajak Penghasilan)
                                        </span>
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Harga Satuan Barang PPH (Rp)</label>
                                            <input type="number" name="harga_pph" :value="selectedItem.shipment.harga_pph || 0" min="0"
                                                   class="w-full px-2.5 py-1.5 text-xs bg-white border border-purple-300 rounded-lg font-mono font-bold focus:outline-none focus:ring-2 focus:ring-purple-500">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tarif PPH (%)</label>
                                            <input type="number" step="0.1" name="persen_pph" :value="selectedItem.shipment.persen_pph ?? 2.5" min="0" max="100"
                                                   class="w-full px-2.5 py-1.5 text-xs bg-white border border-purple-300 rounded-lg font-mono font-bold focus:outline-none focus:ring-2 focus:ring-purple-500">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Total PPH (Rp)</label>
                                            <input type="number" name="total_pph" :value="selectedItem.shipment.total_pph || 0" min="0"
                                                   class="w-full px-2.5 py-1.5 text-xs bg-white border border-purple-300 rounded-lg font-mono font-bold focus:outline-none focus:ring-2 focus:ring-purple-500">
                                        </div>
                                    </div>

                                    <!-- PPN -->
                                    <div class="bg-blue-50/40 border border-blue-200 rounded-xl p-3.5 space-y-2.5">
                                        <span class="text-xs font-bold text-blue-900 flex items-center gap-1.5">
                                            <i data-lucide="receipt" class="w-3.5 h-3.5 text-blue-600"></i> PPN (Faktur Pajak)
                                        </span>
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Harga Satuan Barang PPN (Rp)</label>
                                            <input type="number" name="harga_ppn" :value="selectedItem.shipment.harga_ppn || 0" min="0"
                                                   class="w-full px-2.5 py-1.5 text-xs bg-white border border-blue-300 rounded-lg font-mono font-bold focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tarif PPN (%)</label>
                                            <input type="number" step="0.1" name="persen_ppn" x-model.number="persenPpn" min="0" max="100"
                                                   class="w-full px-2.5 py-1.5 text-xs bg-white border border-blue-300 rounded-lg font-mono font-bold focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Total PPN (Rp)</label>
                                            <input type="number" name="total_ppn" :value="selectedItem.shipment.total_ppn || 0" min="0"
                                                   class="w-full px-2.5 py-1.5 text-xs bg-white border border-blue-300 rounded-lg font-mono font-bold focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        </div>
                                        <div class="pt-1">
                                            <label class="flex items-center gap-1.5 cursor-pointer">
                                                <input type="checkbox" name="fasilitas_ftz" value="1" x-model="fasilitasFtz"
                                                       class="w-3.5 h-3.5 text-blue-600 rounded border-slate-300 focus:ring-blue-500">
                                                <span class="text-[11px] font-bold text-blue-900">Bebas PPN (FTZ Batam PP 41/2021)</span>
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <!-- Tarif Freight & Invoice Summary -->
                                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 pt-3 border-t border-slate-200">
                                    <div class="space-y-3">
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <div>
                                                <label class="block text-xs font-bold text-slate-700 mb-1">Tarif Dasar / Freight / DPP (Rp)</label>
                                                <div class="relative">
                                                    <span class="absolute left-3 top-2.5 text-xs font-bold text-slate-400">Rp</span>
                                                    <input type="number" name="tarif_freight" x-model.number="tarifFreight" min="0"
                                                           class="w-full pl-9 pr-3 py-2 text-xs bg-white border border-slate-300 rounded-lg font-mono font-bold focus:outline-none focus:ring-2 focus:ring-blue-600">
                                                </div>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-slate-700 mb-1">Jasa Dokumen (PPJK / Handling) (Rp)</label>
                                                <div class="relative">
                                                    <span class="absolute left-3 top-2.5 text-xs font-bold text-slate-400">Rp</span>
                                                    <input type="number" name="jasa_dokumen" x-model.number="jasaDokumen" min="0"
                                                           class="w-full pl-9 pr-3 py-2 text-xs bg-white border border-slate-300 rounded-lg font-mono font-bold focus:outline-none focus:ring-2 focus:ring-blue-600">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="p-3 rounded-xl bg-blue-50/70 border border-blue-200 flex items-center justify-between">
                                            <span class="text-xs font-bold text-blue-900">Total Jasa Ekspedisi & Dokumen:</span>
                                            <span class="text-base font-black text-blue-900 font-mono tabular-nums" x-text="'Rp ' + (tarifFreight + jasaDokumen).toLocaleString('id-ID')">Rp 0</span>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-slate-700 mb-1">Total Tagihan Invoice (Rp) *</label>
                                            <div class="relative">
                                                <span class="absolute left-3 top-2.5 text-xs font-bold text-slate-400">Rp</span>
                                                <input type="number" name="total_tarif" :value="selectedItem.shipment.total_tarif || 0" min="0" required
                                                       class="w-full pl-9 pr-3 py-2 text-xs bg-white border border-blue-300 rounded-lg text-blue-700 font-black font-mono focus:outline-none focus:ring-2 focus:ring-blue-600">
                                            </div>
                                            <span class="text-[10px] text-slate-400">Nilai akhir yang tercantum pada Commercial Invoice (Grand Total).</span>
                                        </div>
                                    </div>

                                    <!-- Ringkasan Invoice -->
                                    <div class="bg-slate-50 p-4 rounded-xl border border-slate-200 space-y-2.5">
                                        <h5 class="text-xs font-bold text-slate-700 uppercase tracking-wider border-b border-slate-200 pb-2 flex items-center justify-between">
                                            <span>Ringkasan Tagihan (Invoice Summary)</span>
                                            <span class="text-[10px] font-semibold text-slate-500 normal-case">b2b commercial invoice</span>
                                        </h5>
                                        <div class="space-y-1.5 text-xs">
                                            <div class="flex items-center justify-between text-slate-600">
                                                <span>1. Tarif Jasa Ekspedisi / Freight:</span>
                                                <span class="font-bold font-mono" x-text="'Rp ' + tarifFreight.toLocaleString('id-ID')"></span>
                                            </div>
                                            <div class="flex items-center justify-between text-slate-600">
                                                <span>2. Jasa Dokumen (PPJK / Handling):</span>
                                                <span class="font-bold font-mono" x-text="'Rp ' + jasaDokumen.toLocaleString('id-ID')"></span>
                                            </div>
                                            <div class="flex items-center justify-between text-slate-700 font-semibold bg-slate-100/80 p-1.5 rounded">
                                                <span>Total Jasa / DPP:</span>
                                                <span class="font-bold font-mono" x-text="'Rp ' + (tarifFreight + jasaDokumen).toLocaleString('id-ID')"></span>
                                            </div>
                                            <div class="flex items-center justify-between text-slate-600">
                                                <span>3. PPN / Fasilitas FTZ 070:</span>
                                                <span class="font-bold font-mono"
                                                      :class="fasilitasFtz ? 'text-emerald-700' : 'text-slate-900'"
                                                      x-text="fasilitasFtz ? 'Rp 0 (Bebas PPN FTZ 070)' : 'Rp ' + Math.round((tarifFreight + jasaDokumen) * persenPpn / 100).toLocaleString('id-ID')"></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Catatan Admin --}}
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Verifikasi Admin untuk General Manager *</label>
                                <textarea name="admin_notes"
                                          rows="3"
                                          required
                                          placeholder="Contoh: Sudah diverifikasi dengan PO terbaru pelanggan dan timbangan gudang Batu Ampar. Data draft di atas siap disetujui..."
                                          class="w-full px-3.5 py-2 text-xs bg-white border border-slate-300 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600 leading-relaxed"></textarea>
                            </div>

                            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 sticky bottom-0 bg-white pb-1">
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
                </template>

                <!-- Box Khusus jika tipe DELETE -->
                <template x-if="selectedItem && selectedItem.cs_request_type === 'delete'">
                    <div>
                        <div class="p-3.5 bg-rose-50 rounded-xl border border-rose-200 text-xs text-rose-900 space-y-1">
                            <span class="font-bold block">Konfirmasi Pengusulan Pembatalan Kargo:</span>
                            <p class="leading-relaxed">
                                Permohonan ini akan diteruskan ke Manager untuk menghapus nomor resi <strong x-text="selectedItem && selectedItem.shipment ? selectedItem.shipment.no_resi : ''"></strong> dari sistem secara permanen. Pastikan kargo belum dimuat ke armada.
                            </p>
                        </div>
                        <form :action="'{{ url('dashboard/admin/change-requests') }}/' + (selectedItem ? selectedItem.id : '') + '/escalate'"
                              method="POST"
                              class="mt-4 space-y-3">
                            @csrf
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Verifikasi Admin untuk General Manager *</label>
                                <textarea name="admin_notes"
                                          rows="3"
                                          required
                                          placeholder="Contoh: Sudah konfirmasi dengan CS bahwa kargo belum dimuat. Layak dibatalkan..."
                                          class="w-full px-3.5 py-2 text-xs bg-white border border-slate-300 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600"></textarea>
                            </div>
                            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                                <button type="button" @click="processModalOpen = false" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl">
                                    Batal
                                </button>
                                <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 rounded-xl shadow-2xs flex items-center gap-1.5">
                                    <i data-lucide="send" class="w-3.5 h-3.5"></i>
                                    <span>Usulkan Pembatalan ke Manager</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </template>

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

                <!-- Tabel Perubahan Data (changed_fields) jika ada -->
                <template x-if="selectedItem && Array.isArray(getChangedFields(selectedItem)) && getChangedFields(selectedItem).length > 0">
                    <div class="space-y-1.5 pt-2">
                        <h4 class="text-[11px] font-bold uppercase tracking-wider text-slate-700 flex items-center gap-1.5">
                            <i data-lucide="list" class="w-3.5 h-3.5 text-indigo-600"></i>
                            Rincian Parameter Yang Diusulkan / Diubah:
                        </h4>
                        <div class="border border-slate-200 rounded-xl overflow-hidden bg-white">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-50 text-slate-700 border-b border-slate-200 uppercase text-[10px]">
                                    <tr>
                                        <th class="py-2 px-3">Parameter</th>
                                        <th class="py-2 px-3 text-rose-700">Data Sebelumnya</th>
                                        <th class="py-2 px-3 text-emerald-700">Data Baru / Usulan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <template x-for="(df, idx) in getChangedFields(selectedItem)" :key="idx">
                                        <tr>
                                            <td class="py-2 px-3 font-semibold text-slate-800" x-text="df.label || df.field || '-'"></td>
                                            <td class="py-2 px-3 text-rose-700 font-mono" x-text="df.old ?? '-'"></td>
                                            <td class="py-2 px-3 text-emerald-700 font-bold font-mono" x-text="df.new ?? '-'"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </template>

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
