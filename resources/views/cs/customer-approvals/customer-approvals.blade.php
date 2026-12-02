@extends('layouts.dashboard')

@section('title', 'Verifikasi Pendaftaran Akun Pelanggan - Customer Service')

@section('content')
<div class="space-y-6">

    <!-- Header & Breadcrumb -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                <span>Customer Service</span>
                <span>/</span>
                <span class="text-slate-800 font-medium">Persetujuan Pelanggan</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Verifikasi Pendaftaran Akun Pelanggan</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Periksa kelengkapan data pendaftaran akun mitra pelanggan baru, lalu ajukan ke General Manager untuk konfirmasi persetujuan akhir.
            </p>
        </div>
    </div>

    <!-- Alert Notifikasi -->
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
        <!-- Menunggu Verifikasi CS -->
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-slate-500">Menunggu Review CS</p>
                    <p class="text-2xl font-bold text-amber-600 mt-1 tabular-nums">{{ $pendingCsCount }}</p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i data-lucide="clock" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="text-[11px] text-slate-400 mt-2">Pendaftar baru perlu diverifikasi</p>
        </div>

        <!-- Sudah Diajukan ke Manager -->
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-slate-500">Diajukan ke Manager</p>
                    <p class="text-2xl font-bold text-blue-600 mt-1 tabular-nums">{{ $pendingManagerCount }}</p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                    <i data-lucide="arrow-up-right" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="text-[11px] text-slate-400 mt-2">Menunggu konfirmasi GM</p>
        </div>

        <!-- Disetujui (Aktif) -->
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-slate-500">Disetujui &amp; Aktif</p>
                    <p class="text-2xl font-bold text-emerald-600 mt-1 tabular-nums">{{ $approvedCount }}</p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i data-lucide="user-check" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="text-[11px] text-slate-400 mt-2">Pelanggan dapat login &amp; order</p>
        </div>

        <!-- Total Pelanggan -->
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-slate-500">Total Akun Pelanggan</p>
                    <p class="text-2xl font-bold text-slate-800 mt-1 tabular-nums">{{ $totalCount }}</p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center">
                    <i data-lucide="building-2" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="text-[11px] text-slate-400 mt-2">Total akun terdaftar</p>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <!-- Tabs Status -->
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 md:pb-0">
            <a href="{{ route('dashboard.cs.customer-approvals', ['status' => 'pending', 'search' => $search]) }}"
               class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors flex items-center gap-1.5 {{ $status === 'pending' ? 'bg-amber-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                <span>Perlu Review CS</span>
                @if($pendingCsCount > 0)
                    <span class="px-1.5 py-0.2 text-[10px] rounded-full {{ $status === 'pending' ? 'bg-white text-amber-700' : 'bg-amber-100 text-amber-800' }}">
                        {{ $pendingCsCount }}
                    </span>
                @endif
            </a>
            <a href="{{ route('dashboard.cs.customer-approvals', ['status' => 'pending_manager', 'search' => $search]) }}"
               class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors {{ $status === 'pending_manager' ? 'bg-blue-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Diajukan ke Manager ({{ $pendingManagerCount }})
            </a>
            <a href="{{ route('dashboard.cs.customer-approvals', ['status' => 'approved', 'search' => $search]) }}"
               class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors {{ $status === 'approved' ? 'bg-emerald-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Disetujui ({{ $approvedCount }})
            </a>
            <a href="{{ route('dashboard.cs.customer-approvals', ['status' => 'rejected', 'search' => $search]) }}"
               class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors {{ $status === 'rejected' ? 'bg-rose-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Ditolak ({{ $rejectedCount }})
            </a>
            <a href="{{ route('dashboard.cs.customer-approvals', ['status' => 'all', 'search' => $search]) }}"
               class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors {{ $status === 'all' ? 'bg-slate-800 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Semua
            </a>
        </div>

        <!-- Search Bar -->
        <form action="{{ route('dashboard.cs.customer-approvals') }}" method="GET" class="flex items-center gap-2">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="relative w-full md:w-64">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </span>
                <input type="text" name="search" value="{{ $search }}"
                       placeholder="Cari Nama / Email / User..."
                       class="w-full pl-9 pr-3.5 py-1.5 text-xs bg-slate-50 border border-slate-300 rounded-lg text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent">
            </div>
            <button type="submit" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-lg cursor-pointer">
                Cari
            </button>
        </form>
    </div>

    <!-- Tabel Pendaftaran Akun Pelanggan -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold uppercase tracking-wider text-[11px]">
                        <th class="py-3 px-4">Nama Perusahaan / Akun</th>
                        <th class="py-3 px-4">Email &amp; Kontak</th>
                        <th class="py-3 px-4">Waktu Pendaftaran</th>
                        <th class="py-3 px-4 text-center">Status Akun</th>
                        <th class="py-3 px-4 text-center">Tindakan CS</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($customers as $c)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 font-bold flex items-center justify-center shrink-0 uppercase text-xs">
                                        {{ substr($c->name, 0, 2) }}
                                    </div>
                                    <div>
                                        <p class="font-bold text-slate-900 text-xs">{{ $c->name }}</p>
                                        <p class="text-[11px] text-slate-400 font-mono">{{ $c->username }}</p>
                                    </div>
                                </div>
                            </td>

                            <td class="py-3.5 px-4">
                                <div class="space-y-0.5">
                                    <span class="text-slate-700 font-medium block">{{ $c->email }}</span>
                                    <span class="text-[10px] text-emerald-700 bg-emerald-50 px-1.5 py-0.2 rounded border border-emerald-200 inline-block">Role: Customer</span>
                                </div>
                            </td>

                            <td class="py-3.5 px-4 text-slate-600">
                                <span class="font-semibold block text-slate-800">{{ $c->created_at->format('d M Y') }}</span>
                                <span class="text-[11px] text-slate-400">{{ $c->created_at->format('H:i') }} WIB</span>
                            </td>

                            <td class="py-3.5 px-4 text-center">
                                @if($c->status === 'pending')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                        Menunggu Review CS
                                    </span>
                                @elseif($c->status === 'pending_manager')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                        <i data-lucide="clock" class="w-3.5 h-3.5 text-blue-600"></i>
                                        Diajukan ke Manager
                                    </span>
                                @elseif($c->status === 'approved')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i data-lucide="check-circle" class="w-3.5 h-3.5 text-emerald-600"></i>
                                        Disetujui (Aktif)
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        <i data-lucide="x-circle" class="w-3.5 h-3.5 text-rose-600"></i>
                                        Ditolak
                                    </span>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    @if($c->status === 'pending')
                                        <!-- Tombol Ajukan ke Manager -->
                                        <form action="{{ route('dashboard.cs.customer-approvals.forward', $c->id) }}" method="POST" onsubmit="return confirm('Verifikasi data pelanggan ini dan teruskan ke General Manager untuk persetujuan akhir?')">
                                            @csrf
                                            <button type="submit" 
                                                    class="inline-flex items-center gap-1 px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold shadow-2xs transition-colors cursor-pointer">
                                                <i data-lucide="send" class="w-3.5 h-3.5"></i>
                                                <span>Ajukan ke Manager</span>
                                            </button>
                                        </form>

                                        <!-- Tombol Tolak oleh CS -->
                                        <form action="{{ route('dashboard.cs.customer-approvals.reject', $c->id) }}" method="POST" onsubmit="return confirm('Tolak pendaftaran akun pelanggan ini?')">
                                            @csrf
                                            <button type="submit" 
                                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-300 rounded-lg text-xs font-semibold transition-colors cursor-pointer">
                                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                                <span>Tolak</span>
                                            </button>
                                        </form>
                                    @elseif($c->status === 'pending_manager')
                                        <span class="text-xs text-blue-600 font-medium italic">
                                            Menunggu keputusan GM
                                        </span>
                                    @elseif($c->status === 'approved')
                                        <span class="text-xs text-emerald-600 font-semibold inline-flex items-center gap-1">
                                            <i data-lucide="check" class="w-3.5 h-3.5"></i> Aktif
                                        </span>
                                    @else
                                        <span class="text-xs text-slate-400 italic">Tidak aktif</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-slate-400">
                                <i data-lucide="users" class="w-8 h-8 mx-auto mb-2 text-slate-300"></i>
                                <p class="font-medium text-slate-600">Tidak ada data pendaftaran pelanggan</p>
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
