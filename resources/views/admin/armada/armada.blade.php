@extends('layouts.dashboard')

@section('title', 'Manajemen Armada - Admin DTS')
@section('page_title', 'Manajemen Armada & Transportasi')
@section('page_subtitle', 'Monitoring status truk penyeberangan Ro-Ro, kapal kontainer Batu Ampar, tongkang kabil & slot air cargo')

@section('content')
<div class="space-y-6" x-data="{
    createModalOpen: false,
    editStatusModalOpen: false,
    selectedFleet: null,
    newStatus: 'Tersedia',
    openEditStatus(fleet) {
        this.selectedFleet = fleet;
        this.newStatus = fleet.status_armada;
        this.editStatusModalOpen = true;
    }
}">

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

    <!-- 4 KPI Cards Armada -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Total Armada -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Armada</span>
                <div class="w-9 h-9 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <i data-lucide="truck" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $stats['total'] }}</span>
                <span class="text-xs font-semibold text-slate-500">Unit Terdaftar</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Darat, Laut (Kontainer/Tongkang) & Udara</p>
        </div>

        <!-- Tersedia -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Armada Tersedia</span>
                <div class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i data-lucide="check-circle" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $stats['tersedia'] }}</span>
                <span class="text-xs font-semibold text-emerald-600">Siap Muat</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Standby di pool Batam & pelabuhan</p>
        </div>

        <!-- Bertugas -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Sedang Bertugas</span>
                <div class="w-9 h-9 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center">
                    <i data-lucide="navigation" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $stats['bertugas'] }}</span>
                <span class="text-xs font-semibold text-sky-600">On The Move</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Dalam pelayaran atau perjalanan darat</p>
        </div>

        <!-- Maintenance -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Maintenance / Docking</span>
                <div class="w-9 h-9 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i data-lucide="wrench" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $stats['maintenance'] }}</span>
                <span class="text-xs font-semibold text-amber-600">Perbaikan</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Galangan kapal Batam / bengkel darat</p>
        </div>
    </div>

    <!-- Filter & Add Button Bar -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <form method="GET" action="{{ route('dashboard.admin.fleet') }}" class="flex-1 grid grid-cols-1 sm:grid-cols-3 gap-3">
                <!-- Search -->
                <div>
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Cari armada, plat nomor, kapal..."
                           class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">
                </div>

                <!-- Filter Layanan -->
                <div>
                    <select name="jenis_layanan" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">
                        <option value="">Semua Moda Layanan</option>
                        <option value="Darat" {{ request('jenis_layanan') == 'Darat' ? 'selected' : '' }}>Darat</option>
                        <option value="Laut" {{ request('jenis_layanan') == 'Laut' ? 'selected' : '' }}>Laut</option>
                        <option value="Udara" {{ request('jenis_layanan') == 'Udara' ? 'selected' : '' }}>Udara</option>
                    </select>
                </div>

                <!-- Filter Status -->
                <div class="flex gap-2">
                    <select name="status_armada" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">
                        <option value="">Semua Status Armada</option>
                        <option value="Tersedia" {{ request('status_armada') == 'Tersedia' ? 'selected' : '' }}>Tersedia</option>
                        <option value="Bertugas" {{ request('status_armada') == 'Bertugas' ? 'selected' : '' }}>Bertugas</option>
                        <option value="Maintenance" {{ request('status_armada') == 'Maintenance' ? 'selected' : '' }}>Maintenance</option>
                    </select>
                    <button type="submit" class="px-3.5 py-2 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-2xs">
                        Filter
                    </button>
                </div>
            </form>

            <button type="button"
                    @click="createModalOpen = true"
                    class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-2xs transition-colors shrink-0">
                <i data-lucide="plus" class="w-4 h-4"></i>
                Tambah Armada Baru
            </button>
        </div>
    </div>

    <!-- Table Fleet -->
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-2xs">
        <div class="p-5 border-b border-slate-200">
            <h3 class="text-base font-bold text-slate-900">Daftar Armada Operasional DTS Batam</h3>
            <p class="text-xs text-slate-500">Unit kendaraan darat, kapal liner reguler, tongkang, dan charter pesawat cargo.</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th scope="col" class="py-3 px-4">Moda & Jenis Armada</th>
                        <th scope="col" class="py-3 px-4">Identitas (Plat / Kapal)</th>
                        <th scope="col" class="py-3 px-4">Rute Tetap</th>
                        <th scope="col" class="py-3 px-4">Kapasitas Muat</th>
                        <th scope="col" class="py-3 px-4">Status Armada</th>
                        <th scope="col" class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse($fleets as $fleet)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <!-- Moda & Jenis -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="font-bold text-slate-900 block">{{ $fleet->jenis_armada }}</span>
                                <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded text-[10px] font-semibold
                                    {{ $fleet->jenis_layanan === 'Laut' ? 'bg-blue-50 text-blue-700 border border-blue-200' :
                                       ($fleet->jenis_layanan === 'Udara' ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200') }}">
                                    @if($fleet->jenis_layanan === 'Laut')
                                        <i data-lucide="anchor" class="w-3 h-3"></i>
                                    @elseif($fleet->jenis_layanan === 'Udara')
                                        <i data-lucide="plane" class="w-3 h-3"></i>
                                    @else
                                        <i data-lucide="truck" class="w-3 h-3"></i>
                                    @endif
                                    {{ $fleet->jenis_layanan }}
                                </span>
                            </td>

                            <!-- Identitas -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($fleet->plat_nomor)
                                    <span class="font-mono font-bold text-slate-800 bg-slate-100 px-2 py-1 rounded border border-slate-200 text-[11px]">
                                        {{ $fleet->plat_nomor }}
                                    </span>
                                @endif
                                @if($fleet->nama_kapal_maskapai)
                                    <span class="block text-xs font-semibold text-slate-700 {{ $fleet->plat_nomor ? 'mt-1' : '' }}">
                                        {{ $fleet->nama_kapal_maskapai }}
                                    </span>
                                @endif
                            </td>

                            <!-- Rute -->
                            <td class="py-3.5 px-4">
                                <span class="font-semibold text-slate-800">{{ $fleet->rute }}</span>
                            </td>

                            <!-- Kapasitas -->
                            <td class="py-3.5 px-4 whitespace-nowrap font-mono text-slate-700">
                                {{ $fleet->kapasitas }}
                            </td>

                            <!-- Status -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($fleet->status_armada === 'Tersedia')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Tersedia
                                    </span>
                                @elseif($fleet->status_armada === 'Bertugas')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-sky-50 text-sky-700 border border-sky-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-sky-500"></span>
                                        Bertugas
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        Maintenance
                                    </span>
                                @endif
                            </td>

                            <!-- Aksi -->
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                            @click="openEditStatus({{ json_encode($fleet) }})"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border border-indigo-200 transition-colors shadow-2xs"
                                            title="Ubah Status Armada">
                                        <i data-lucide="refresh-cw" class="w-3 h-3"></i>
                                        Ubah Status
                                    </button>

                                    <form action="{{ route('dashboard.admin.fleet.destroy', $fleet->id) }}"
                                          method="POST"
                                          onsubmit="return confirm('Apakah Anda yakin ingin menghapus armada ini dari daftar?');"
                                          class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="inline-flex items-center gap-1 px-2 py-1 rounded-md text-xs font-semibold bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200 transition-colors shadow-2xs"
                                                title="Hapus Armada">
                                            <i data-lucide="trash-2" class="w-3 h-3"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-400">
                                <i data-lucide="truck" class="w-8 h-8 mx-auto mb-2 text-slate-300"></i>
                                Belum ada data armada yang sesuai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($fleets->hasPages())
            <div class="p-4 border-t border-slate-200">
                {{ $fleets->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Tambah Armada Baru (Alpine.js) -->
    <div x-show="createModalOpen"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="createModalOpen = false"
             class="bg-white rounded-xl border border-slate-200 shadow-xl max-w-lg w-full p-6 space-y-4">

            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <h3 class="text-sm font-bold text-slate-900">Tambah Unit Armada Operasional</h3>
                <button type="button" @click="createModalOpen = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form action="{{ route('dashboard.admin.fleet.store') }}" method="POST" class="space-y-3.5">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Moda Layanan</label>
                        <select name="jenis_layanan" required class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">
                            <option value="Darat">Darat (Truk / Trailer)</option>
                            <option value="Laut">Laut (Kontainer / Tongkang / Ro-Ro)</option>
                            <option value="Udara">Udara (Air Cargo Flight)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Armada</label>
                        <input type="text" name="jenis_armada" required placeholder="Contoh: Wingbox 24ft / Kapal Kargo" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Plat Nomor (Darat)</label>
                        <input type="text" name="plat_nomor" placeholder="Contoh: BP 9122 UY" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Kapal / Maskapai</label>
                        <input type="text" name="nama_kapal_maskapai" placeholder="Contoh: KM. Meratus Batam / GA-142" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Rute Trayek Utama</label>
                    <input type="text" name="rute" required placeholder="Contoh: Batam (Batu Ampar) - Jakarta (Tanjung Priok)" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kapasitas Maksimal</label>
                        <input type="text" name="kapasitas" required placeholder="Contoh: 25 Ton / 45 CBM / 300 TEUs" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Status Operasional Awal</label>
                        <select name="status_armada" required class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">
                            <option value="Tersedia">Tersedia (Siap Muat)</option>
                            <option value="Bertugas">Bertugas (Dalam Perjalanan)</option>
                            <option value="Maintenance">Maintenance (Perbaikan)</option>
                        </select>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="createModalOpen = false" class="px-3.5 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-800 border border-slate-200 rounded-lg">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-1.5 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-2xs">
                        Simpan Armada
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Ubah Status Armada (Alpine.js) -->
    <div x-show="editStatusModalOpen"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="editStatusModalOpen = false"
             class="bg-white rounded-xl border border-slate-200 shadow-xl max-w-sm w-full p-6 space-y-4">

            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <h3 class="text-sm font-bold text-slate-900">Ubah Status Armada</h3>
                <button type="button" @click="editStatusModalOpen = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form :action="'{{ url('dashboard/admin/fleet') }}/' + (selectedFleet ? selectedFleet.id : '') + '/status'"
                  method="POST"
                  class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <p class="text-xs text-slate-500 mb-2" x-text="'Armada: ' + (selectedFleet ? (selectedFleet.jenis_armada + ' - ' + (selectedFleet.plat_nomor || selectedFleet.nama_kapal_maskapai || '')) : '')"></p>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih Status Baru</label>
                    <select name="status_armada" x-model="newStatus" required class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">
                        <option value="Tersedia">Tersedia (Siap Muat)</option>
                        <option value="Bertugas">Bertugas (Dalam Perjalanan)</option>
                        <option value="Maintenance">Maintenance (Perbaikan)</option>
                    </select>
                </div>

                <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="editStatusModalOpen = false" class="px-3.5 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-800 border border-slate-200 rounded-lg">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-1.5 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-2xs">
                        Update Status
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
