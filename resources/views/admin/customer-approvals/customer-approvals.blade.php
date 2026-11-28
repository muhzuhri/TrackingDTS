@extends('layouts.dashboard')

@section('title', 'Persetujuan Akun Pelanggan')

@section('content')
<div class="space-y-6">

    <!-- Header & Breadcrumb -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                <span>Admin Operasional</span>
                <span>/</span>
                <span class="text-slate-800 font-medium">Persetujuan Pelanggan</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Persetujuan Pendaftaran Akun Pelanggan</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Verifikasi pendaftaran akun perusahaan/mitra pelanggan baru sebelum diizinkan login dan mengajukan pengiriman.
            </p>
        </div>
    </div>

    <!-- Alert Success / Info -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm flex items-start gap-2.5 shadow-2xs">
            <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5"></i>
            <div>
                <p class="font-semibold text-emerald-900">Operasi Berhasil</p>
                <p class="text-emerald-700 mt-0.5">{{ session('success') }}</p>
            </div>
        </div>
    @endif

    <!-- KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Pending Approval -->
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-slate-500">Menunggu Persetujuan</p>
                    <p class="text-2xl font-bold text-amber-600 mt-1 tabular-nums">{{ $pendingCount }}</p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i data-lucide="clock" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="text-[11px] text-slate-400 mt-2">Perlu tindakan review Admin</p>
        </div>

        <!-- Approved -->
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-slate-500">Disetujui (Aktif)</p>
                    <p class="text-2xl font-bold text-emerald-600 mt-1 tabular-nums">{{ $approvedCount }}</p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i data-lucide="user-check" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="text-[11px] text-slate-400 mt-2">Dapat login dan input booking</p>
        </div>

        <!-- Rejected -->
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-slate-500">Ditolak</p>
                    <p class="text-2xl font-bold text-rose-600 mt-1 tabular-nums">{{ $rejectedCount }}</p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center">
                    <i data-lucide="user-x" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="text-[11px] text-slate-400 mt-2">Akses ditolak sistem</p>
        </div>

        <!-- Total Pelanggan -->
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-slate-500">Total Akun Pelanggan</p>
                    <p class="text-2xl font-bold text-slate-800 mt-1 tabular-nums">{{ $totalCount }}</p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                    <i data-lucide="building-2" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="text-[11px] text-slate-400 mt-2">Terdaftar di sistem DTS</p>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <!-- Tabs Status -->
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 md:pb-0">
            <a href="{{ route('dashboard.admin.customer-approvals', ['status' => 'all', 'search' => $search]) }}"
               class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors {{ $status === 'all' ? 'bg-indigo-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Semua ({{ $totalCount }})
            </a>
            <a href="{{ route('dashboard.admin.customer-approvals', ['status' => 'pending', 'search' => $search]) }}"
               class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors flex items-center gap-1.5 {{ $status === 'pending' ? 'bg-amber-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                <span>Menunggu Approval</span>
                @if($pendingCount > 0)
                    <span class="px-1.5 py-0.2 text-[10px] rounded-full {{ $status === 'pending' ? 'bg-white text-amber-700' : 'bg-amber-100 text-amber-800' }}">
                        {{ $pendingCount }}
                    </span>
                @endif
            </a>
            <a href="{{ route('dashboard.admin.customer-approvals', ['status' => 'approved', 'search' => $search]) }}"
               class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors {{ $status === 'approved' ? 'bg-emerald-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Disetujui ({{ $approvedCount }})
            </a>
            <a href="{{ route('dashboard.admin.customer-approvals', ['status' => 'rejected', 'search' => $search]) }}"
               class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors {{ $status === 'rejected' ? 'bg-rose-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Ditolak ({{ $rejectedCount }})
            </a>
        </div>

        <!-- Search Bar -->
        <form action="{{ route('dashboard.admin.customer-approvals') }}" method="GET" class="flex items-center gap-2">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="relative w-full md:w-64">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </span>
                <input type="text" name="search" value="{{ $search }}"
                       placeholder="Cari nama / email..."
                       class="w-full pl-9 pr-3.5 py-1.5 text-xs bg-slate-50 border border-slate-300 rounded-lg text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:border-transparent">
            </div>
            <button type="submit" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-lg cursor-pointer">
                Cari
            </button>
            @if($search)
                <a href="{{ route('dashboard.admin.customer-approvals', ['status' => $status]) }}" class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-medium rounded-lg">
                    Reset
                </a>
            @endif
        </form>
    </div>

    <!-- Tabel Data Pelanggan -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold uppercase tracking-wider text-[11px]">
                        <th class="py-3 px-4">Nama Pelanggan / Perusahaan</th>
                        <th class="py-3 px-4">Kontak / Email</th>
                        <th class="py-3 px-4">Waktu Pendaftaran</th>
                        <th class="py-3 px-4 text-center">Status Akun</th>
                        <th class="py-3 px-4 text-center">Aksi / Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($customers as $customer)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-700 font-bold flex items-center justify-center shrink-0 border border-blue-200">
                                        {{ strtoupper(substr($customer->name, 0, 2)) }}
                                    </div>
                                    <div>
                                        <p class="font-bold text-slate-900 text-xs">{{ $customer->name }}</p>
                                        <p class="text-[11px] text-slate-500">ID #CUST-{{ str_pad($customer->id, 4, '0', STR_PAD_LEFT) }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-4">
                                <p class="text-slate-800 font-medium">{{ $customer->email }}</p>
                                <p class="text-[11px] text-slate-500">Username: {{ $customer->username }}</p>
                            </td>
                            <td class="py-3 px-4 text-slate-600">
                                <p>{{ $customer->created_at->format('d M Y') }}</p>
                                <p class="text-[11px] text-slate-400">{{ $customer->created_at->format('H:i') }} WIB</p>
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if($customer->status === 'pending')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                        Menunggu Persetujuan
                                    </span>
                                @elseif($customer->status === 'approved')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i data-lucide="check" class="w-3.5 h-3.5 text-emerald-600"></i>
                                        Disetujui (Aktif)
                                    </span>
                                @elseif($customer->status === 'rejected')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        <i data-lucide="x" class="w-3.5 h-3.5 text-rose-600"></i>
                                        Ditolak
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700">
                                        {{ ucfirst($customer->status) }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    @if($customer->status === 'pending')
                                        <!-- Tombol Setujui -->
                                        <form action="{{ route('dashboard.admin.customer-approvals.approve', $customer->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin MENYETUJUI akun pelanggan {{ $customer->name }}?')">
                                            @csrf
                                            <button type="submit" 
                                                    class="inline-flex items-center gap-1 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg text-xs shadow-2xs transition-colors cursor-pointer">
                                                <i data-lucide="check" class="w-3.5 h-3.5"></i>
                                                <span>Setujui</span>
                                            </button>
                                        </form>

                                        <!-- Tombol Tolak -->
                                        <form action="{{ route('dashboard.admin.customer-approvals.reject', $customer->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin MENOLAK akun pelanggan {{ $customer->name }}?')">
                                            @csrf
                                            <button type="submit" 
                                                    class="inline-flex items-center gap-1 px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-300 font-semibold rounded-lg text-xs transition-colors cursor-pointer">
                                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                                <span>Tolak</span>
                                            </button>
                                        </form>
                                    @elseif($customer->status === 'rejected')
                                        <!-- Tombol Pulihkan / Setujui Ulang -->
                                        <form action="{{ route('dashboard.admin.customer-approvals.approve', $customer->id) }}" method="POST" onsubmit="return confirm('Aktifkan kembali dan setujui akun pelanggan {{ $customer->name }}?')">
                                            @csrf
                                            <button type="submit" 
                                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-lg text-xs transition-colors cursor-pointer">
                                                <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                                                <span>Setujui Ulang</span>
                                            </button>
                                        </form>
                                    @else
                                        <!-- Nonaktifkan / Tolak jika perlu -->
                                        <form action="{{ route('dashboard.admin.customer-approvals.reject', $customer->id) }}" method="POST" onsubmit="return confirm('Nonaktifkan / tolak akses akun pelanggan {{ $customer->name }}?')">
                                            @csrf
                                            <button type="submit" 
                                                    class="inline-flex items-center gap-1 px-2.5 py-1 text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-lg text-[11px] font-medium transition-colors cursor-pointer">
                                                <i data-lucide="ban" class="w-3.5 h-3.5"></i>
                                                <span>Nonaktifkan</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-slate-400">
                                <i data-lucide="inbox" class="w-8 h-8 mx-auto mb-2 text-slate-300"></i>
                                <p class="font-medium text-slate-600">Tidak ada data pendaftaran pelanggan</p>
                                <p class="text-xs text-slate-400 mt-1">Data pendaftar baru dari halaman register akan muncul di sini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($customers->hasPages())
            <div class="p-4 border-t border-slate-200">
                {{ $customers->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
