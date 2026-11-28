@extends('layouts.dashboard')

@section('title', 'Ganti Password - CS DTS')
@section('page_title', 'Pengaturan Kata Sandi')
@section('page_subtitle', 'Perbarui kata sandi akun Customer Service secara berkala untuk menjaga keamanan data')

@section('content')
<div class="max-w-xl mx-auto space-y-6">

    <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs">
        <div class="border-b border-slate-100 pb-4 mb-6">
            <h3 class="text-base font-bold text-slate-900">Perbarui Kata Sandi Akun</h3>
            <p class="text-xs text-slate-500 mt-0.5">Gunakan kombinasi minimal 6 karakter dengan huruf dan angka.</p>
        </div>

        <form action="{{ route('dashboard.cs.password.update') }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <!-- Current Password -->
            <div>
                <label for="current_password" class="block text-xs font-bold text-slate-700 mb-1.5">Kata Sandi Saat Ini *</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <i data-lucide="lock" class="w-4 h-4"></i>
                    </span>
                    <input type="password" 
                           name="current_password" 
                           id="current_password" 
                           required 
                           placeholder="Ketik password saat ini..." 
                           class="w-full pl-9 pr-3.5 py-2.5 text-xs bg-white border border-slate-300 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>
            </div>

            <!-- New Password -->
            <div>
                <label for="new_password" class="block text-xs font-bold text-slate-700 mb-1.5">Kata Sandi Baru *</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <i data-lucide="key-round" class="w-4 h-4"></i>
                    </span>
                    <input type="password" 
                           name="new_password" 
                           id="new_password" 
                           required 
                           minlength="6"
                           placeholder="Ketik password baru (min 6 karakter)..." 
                           class="w-full pl-9 pr-3.5 py-2.5 text-xs bg-white border border-slate-300 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>
            </div>

            <!-- Confirm New Password -->
            <div>
                <label for="new_password_confirmation" class="block text-xs font-bold text-slate-700 mb-1.5">Konfirmasi Kata Sandi Baru *</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <i data-lucide="check" class="w-4 h-4"></i>
                    </span>
                    <input type="password" 
                           name="new_password_confirmation" 
                           id="new_password_confirmation" 
                           required 
                           placeholder="Ulangi kata sandi baru..." 
                           class="w-full pl-9 pr-3.5 py-2.5 text-xs bg-white border border-slate-300 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('dashboard.cs') }}" class="px-4 py-2.5 text-xs font-bold text-slate-600 hover:text-slate-900 bg-slate-100 rounded-xl">
                    Batal
                </a>
                <button type="submit" class="px-5 py-2.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-sm transition-colors">
                    Simpan Kata Sandi Baru
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
