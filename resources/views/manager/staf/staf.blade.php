@extends('layouts.dashboard')

@section('title', 'Manajemen Pegawai - General Manager DTS')
@section('page_title', 'Manajemen Akun Staf & Hak Akses')
@section('page_subtitle', 'Pendaftaran pegawai baru, pengaturan peran akses (CS, Admin, Manager), dan kontrol status akun')

@section('content')
<div class="space-y-6" x-data="{
    createModalOpen: false,
    resetModalOpen: false,
    selectedUser: null,
    newPassword: 'password123',
    openResetModal(user) {
        this.selectedUser = user;
        this.newPassword = 'password123';
        this.resetModalOpen = true;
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

    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 flex items-start gap-3 shadow-2xs">
            <i data-lucide="alert-circle" class="w-5 h-5 text-rose-600 shrink-0 mt-0.5"></i>
            <div>
                <p class="text-xs font-bold text-rose-900">Terjadi Kesalahan</p>
                <p class="text-xs text-rose-700 mt-0.5">{{ session('error') }}</p>
            </div>
        </div>
    @endif

    <!-- 4 KPI Cards Pegawai -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Total Pegawai -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Pegawai</span>
                <div class="w-9 h-9 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <i data-lucide="users" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $counts['total'] }}</span>
                <span class="text-xs font-semibold text-emerald-600">{{ $counts['active'] }} Aktif</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Akun staf terdaftar di database</p>
        </div>

        <!-- Customer Service (CS) -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Customer Service</span>
                <div class="w-9 h-9 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center">
                    <i data-lucide="headphones" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $counts['cs'] }}</span>
                <span class="text-xs font-semibold text-sky-600">Front Office</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Booking kargo & pelacakan resi</p>
        </div>

        <!-- Admin Operasional -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Admin Operasional</span>
                <div class="w-9 h-9 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <i data-lucide="box" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $counts['admin'] }}</span>
                <span class="text-xs font-semibold text-indigo-600">Pelabuhan & BC</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Armada, dokumen B/L & bea cukai</p>
        </div>

        <!-- General Manager -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">General Manager</span>
                <div class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i data-lucide="shield" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $counts['manager'] }}</span>
                <span class="text-xs font-semibold text-emerald-600">Executive</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Pengendali sistem & analitik</p>
        </div>
    </div>

    <!-- Filter & Action Bar -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <form method="GET" action="{{ route('dashboard.manager.staff') }}" class="flex-1 grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="sm:col-span-2">
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Cari nama, username, email pegawai..."
                           class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-600">
                </div>

                <div class="flex gap-2">
                    <select name="role" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-600">
                        <option value="">Semua Peran (Role)</option>
                        <option value="cs" {{ request('role') == 'cs' ? 'selected' : '' }}>Customer Service</option>
                        <option value="admin" {{ request('role') == 'admin' ? 'selected' : '' }}>Admin Operasional</option>
                        <option value="manager" {{ request('role') == 'manager' ? 'selected' : '' }}>General Manager</option>
                    </select>
                    <button type="submit" class="px-3.5 py-2 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-2xs">
                        Filter
                    </button>
                </div>
            </form>

            <button type="button"
                    @click="createModalOpen = true"
                    class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-2xs transition-colors shrink-0">
                <i data-lucide="user-plus" class="w-4 h-4"></i>
                + Daftarkan Pegawai Baru
            </button>
        </div>
    </div>

    <!-- Tabel Daftar Pegawai -->
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-2xs">
        <div class="p-5 border-b border-slate-200">
            <h3 class="text-base font-bold text-slate-900">Daftar Akun Pegawai PT DTS Batam</h3>
            <p class="text-xs text-slate-500">Seluruh staf dengan hak akses ke portal Customer Service, Admin Operasional, atau Manajerial.</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th scope="col" class="py-3 px-4">Nama Lengkap & Email</th>
                        <th scope="col" class="py-3 px-4">Username Login</th>
                        <th scope="col" class="py-3 px-4">Hak Akses (Role)</th>
                        <th scope="col" class="py-3 px-4">Status Akun</th>
                        <th scope="col" class="py-3 px-4">Terdaftar Pada</th>
                        <th scope="col" class="py-3 px-4 text-center">Aksi Manajemen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse($users as $user)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="font-bold text-slate-900">{{ $user->name }}</span>
                                @if(Auth::id() === $user->id)
                                    <span class="ml-1.5 px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">Akun Anda</span>
                                @endif
                                <span class="block text-[10px] text-slate-400">{{ $user->email }}</span>
                            </td>

                            <td class="py-3.5 px-4 whitespace-nowrap font-mono text-slate-800">
                                {{ $user->username }}
                            </td>

                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($user->role === 'manager')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i data-lucide="shield" class="w-3 h-3"></i> General Manager
                                    </span>
                                @elseif($user->role === 'admin')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        <i data-lucide="box" class="w-3 h-3"></i> Admin Operasional
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-sky-50 text-sky-700 border border-sky-200">
                                        <i data-lucide="headphones" class="w-3 h-3"></i> Customer Service
                                    </span>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($user->is_active)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Nonaktif
                                    </span>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 whitespace-nowrap text-slate-500">
                                {{ $user->created_at->format('d M Y') }}
                            </td>

                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <!-- Toggle Aktif/Nonaktif -->
                                    @if(Auth::id() !== $user->id)
                                        <form action="{{ route('dashboard.manager.staff.toggleStatus', $user->id) }}" method="POST" class="inline">
                                            @csrf
                                            @method('PUT')
                                            <button type="submit"
                                                    onclick="return confirm('Apakah Anda yakin ingin {{ $user->is_active ? 'menonaktifkan' : 'mengaktifkan' }} akun {{ $user->name }}?');"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold
                                                        {{ $user->is_active ? 'bg-amber-50 text-amber-700 hover:bg-amber-100 border border-amber-200' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200' }}"
                                                    title="{{ $user->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}">
                                                <i data-lucide="{{ $user->is_active ? 'user-x' : 'user-check' }}" class="w-3.5 h-3.5"></i>
                                                {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>

                                        <!-- Reset Password -->
                                        <button type="button"
                                                @click="openResetModal({{ json_encode($user) }})"
                                                class="inline-flex items-center gap-1 px-2 py-1 rounded-md text-xs font-semibold bg-slate-50 text-slate-700 hover:bg-slate-100 border border-slate-200"
                                                title="Reset Kata Sandi">
                                            <i data-lucide="key" class="w-3.5 h-3.5"></i>
                                        </button>

                                        <!-- Hapus Akun -->
                                        <form action="{{ route('dashboard.manager.staff.destroy', $user->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus permanen akun pegawai {{ $user->name }}?');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-1 rounded text-rose-600 hover:text-rose-800 hover:bg-rose-50 border border-rose-200" title="Hapus Akun">
                                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-[11px] text-slate-400 italic">Sedang Digunakan</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-400">
                                Tidak ada data pegawai yang sesuai pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
            <div class="p-4 border-t border-slate-200">
                {{ $users->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Tambah Pegawai Baru (Alpine.js) -->
    <div x-show="createModalOpen"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="createModalOpen = false"
             class="bg-white rounded-xl border border-slate-200 shadow-xl max-w-lg w-full p-6 space-y-4">

            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Daftarkan Akun Pegawai Baru</h3>
                    <p class="text-xs text-slate-500">Akses resmi portal internal DTS Batam</p>
                </div>
                <button type="button" @click="createModalOpen = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form action="{{ route('dashboard.manager.staff.store') }}" method="POST" class="space-y-3.5">
                @csrf

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap Pegawai</label>
                    <input type="text" name="name" required placeholder="Contoh: Rian Pratama" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-600">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Username Login</label>
                        <input type="text" name="username" required placeholder="Contoh: cs_rian / admin_rian" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-600">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Email Perusahaan</label>
                        <input type="email" name="email" required placeholder="rian@dtslogistics.co.id" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-600">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Peran Akses (Role)</label>
                        <select name="role" required class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-600">
                            <option value="cs">Customer Service (CS)</option>
                            <option value="admin">Admin Operasional & BC</option>
                            <option value="manager">General Manager</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Password Awal</label>
                        <input type="password" name="password" required placeholder="Minimal 8 karakter" class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-600">
                    </div>
                </div>

                <div class="p-3 rounded-lg bg-emerald-50/70 border border-emerald-200 text-[11px] text-emerald-800">
                    <span class="font-bold">Kode Akses Pendaftaran:</span> <code class="font-mono bg-white px-1.5 py-0.5 rounded text-emerald-900 border border-emerald-300">DTS-INTERNAL-2026</code> (Tervalidasi aman oleh General Manager).
                </div>

                <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="createModalOpen = false" class="px-3.5 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-800 border border-slate-200 rounded-lg">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-1.5 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-2xs">
                        Simpan & Daftarkan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Reset Password Pegawai (Alpine.js) -->
    <div x-show="resetModalOpen"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="resetModalOpen = false"
             class="bg-white rounded-xl border border-slate-200 shadow-xl max-w-sm w-full p-6 space-y-4">

            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <h3 class="text-sm font-bold text-slate-900">Reset Kata Sandi Pegawai</h3>
                <button type="button" @click="resetModalOpen = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form :action="'{{ url('dashboard/manager/staff') }}/' + (selectedUser ? selectedUser.id : '') + '/reset-password'"
                  method="POST"
                  class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <p class="text-xs text-slate-500 mb-2" x-text="'Reset password untuk: ' + (selectedUser ? selectedUser.name : '')"></p>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Password Baru Pegawai</label>
                    <input type="text" name="new_password" x-model="newPassword" required class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-600">
                    <p class="text-[10px] text-slate-400 mt-1">Default: password123</p>
                </div>

                <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="resetModalOpen = false" class="px-3.5 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-800 border border-slate-200 rounded-lg">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-1.5 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-2xs">
                        Konfirmasi Reset
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
