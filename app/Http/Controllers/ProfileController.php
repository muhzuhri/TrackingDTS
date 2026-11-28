<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Tampilkan formulir Ganti Password sesuai peran rute aktif (CS, Admin, Manager).
     */
    public function edit(Request $request): View
    {
        $viewMap = [
            'dashboard.cs.*'      => 'cs.kata-sandi.kata-sandi',
            'dashboard.admin.*'   => 'admin.kata-sandi.kata-sandi',
            'dashboard.manager.*' => 'manager.kata-sandi.kata-sandi',
        ];

        foreach ($viewMap as $pattern => $view) {
            if ($request->routeIs($pattern)) {
                return view($view);
            }
        }

        $role = strtolower((string) (Auth::user()?->role ?? session('auth_user.role', 'cs')));
        $roleViews = [
            'cs'      => 'cs.kata-sandi.kata-sandi',
            'admin'   => 'admin.kata-sandi.kata-sandi',
            'manager' => 'manager.kata-sandi.kata-sandi',
        ];

        return view($roleViews[$role] ?? 'cs.kata-sandi.kata-sandi');
    }

    /**
     * Perbarui kata sandi pengguna terotentikasi atau sesi demo aktif.
     */
    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = Auth::user();

        if (!$user && session('auth_user.username')) {
            $user = User::where('username', session('auth_user.username'))->first();
        }

        if (!$user) {
            return redirect()->back()->with('error', 'Sesi login tidak valid. Silakan login kembali.');
        }

        if (!Hash::check((string) $request->input('current_password'), $user->password)) {
            return redirect()->back()
                ->withErrors(['current_password' => 'Password saat ini salah.'])
                ->with('error', 'Kata sandi saat ini tidak cocok.');
        }

        $user->update([
            'password' => Hash::make($request->newPassword()),
        ]);

        return redirect()->back()->with('success', 'Password Anda berhasil diperbarui!');
    }
}
