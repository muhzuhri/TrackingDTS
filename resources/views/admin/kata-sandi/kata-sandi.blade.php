@extends('layouts.dashboard')

@section('title', 'Ganti Password - Admin DTS')
@section('page_title', 'Pengaturan Keamanan Akun Admin')
@section('page_subtitle', 'Perbarui kata sandi akun operasional & pabean Anda secara berkala')

@section('content')
@php
    $errors = $errors ?? new \Illuminate\Support\ViewErrorBag;
@endphp
<div class="max-w-xl mx-auto space-y-6">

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

    <div class="bg-white rounded-xl border border-slate-200 p-6 sm:p-8 shadow-2xs">
        <div class="border-b border-slate-200 pb-4 mb-6">
            <h3 class="text-base font-bold text-slate-900">Perbarui Kata Sandi</h3>
            <p class="text-xs text-slate-500">Gunakan kombinasi minimal 8 karakter dengan kombinasi huruf dan angka.</p>
        </div>

        <form action="{{ route('dashboard.admin.password.update') }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi Saat Ini</label>
                <input type="password"
                       name="current_password"
                       required
                       placeholder="Masukkan kata sandi saat ini"
                       class="w-full px-3.5 py-2 text-xs bg-white border @error('current_password') border-rose-400 @else border-slate-300 @enderror rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">
                @error('current_password')
                    <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi Baru</label>
                <input type="password"
                       name="password"
                       required
                       placeholder="Minimal 8 karakter"
                       class="w-full px-3.5 py-2 text-xs bg-white border @error('password') border-rose-400 @else border-slate-300 @enderror rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">
                @error('password')
                    <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Konfirmasi Kata Sandi Baru</label>
                <input type="password"
                       name="password_confirmation"
                       required
                       placeholder="Ulangi kata sandi baru"
                       class="w-full px-3.5 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600">
            </div>

            <div class="pt-4 border-t border-slate-200 flex items-center justify-end gap-3">
                <a href="{{ route('dashboard.admin') }}" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:text-slate-900 rounded-lg border border-slate-200">
                    Batal
                </a>
                <button type="submit" class="px-4 py-2 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-2xs transition-colors">
                    Simpan Password Baru
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
