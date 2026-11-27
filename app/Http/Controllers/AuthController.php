<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $role = $request->input('role', 'cs');
        $username = $request->input('username', 'cs_sarah');

        $validRoles = ['cs', 'admin', 'manager'];
        if (!in_array($role, $validRoles)) {
            $role = 'cs';
        }

        $names = [
            'cs' => 'Sarah Amanda',
            'admin' => 'Bambang Triyono',
            'manager' => 'Ir. Hendra Gunawan',
        ];

        // Temukan atau buat user di DB
        $user = User::firstOrCreate(
            ['username' => $username],
            [
                'name' => $names[$role] ?? 'Pegawai DTS',
                'email' => $username . '@dtslogistics.co.id',
                'password' => Hash::make('password123'),
                'role' => $role,
                'is_active' => true,
            ]
        );

        // Validasi status aktif akun pegawai
        if (!$user->is_active) {
            return redirect()->back()->withErrors([
                'username' => 'Akun pegawai ini dinonaktifkan oleh Manager. Silakan hubungi General Manager DTS.',
            ]);
        }

        Auth::login($user);

        session([
            'auth_user' => [
                'id' => $user->id,
                'username' => $user->username,
                'name' => $user->name,
                'role' => $user->role,
                'email' => $user->email,
                'logged_in_at' => now()->format('d M Y, H:i') . ' WIB',
            ]
        ]);

        return redirect()->route('dashboard.' . $role)->with('success', 'Selamat datang kembali, ' . $user->name);
    }

    public function demoLogin(string $role)
    {
        $validRoles = ['cs', 'admin', 'manager'];
        if (!in_array($role, $validRoles)) {
            $role = 'cs';
        }

        $demos = [
            'cs' => ['username' => 'cs_sarah', 'name' => 'Sarah Amanda'],
            'admin' => ['username' => 'admin_bambang', 'name' => 'Bambang Triyono'],
            'manager' => ['username' => 'mgr_hendra', 'name' => 'Ir. Hendra Gunawan'],
        ];

        $target = $demos[$role];

        $user = User::firstOrCreate(
            ['username' => $target['username']],
            [
                'name' => $target['name'],
                'email' => $target['username'] . '@dtslogistics.co.id',
                'password' => Hash::make('password123'),
                'role' => $role,
            ]
        );

        Auth::login($user);

        session([
            'auth_user' => [
                'id' => $user->id,
                'username' => $user->username,
                'name' => $user->name,
                'role' => $user->role,
                'email' => $user->email,
                'logged_in_at' => now()->format('d M Y, H:i') . ' WIB',
            ]
        ]);

        return redirect()->route('dashboard.' . $role)->with('success', 'Berhasil login sebagai demo ' . strtoupper($role));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        session()->forget('auth_user');
        return redirect()->route('public.home')->with('info', 'Anda telah berhasil logout.');
    }
}
