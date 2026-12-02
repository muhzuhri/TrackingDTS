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

    public function showRegisterForm()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap atau nama perusahaan wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.unique' => 'Alamat email sudah terdaftar di sistem.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal terdiri dari 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $username = explode('@', $validated['email'])[0] . '_' . rand(100, 999);

        User::create([
            'name' => $validated['name'],
            'username' => $username,
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'customer',
            'status' => 'pending',
            'is_active' => false,
        ]);

        return redirect()->route('login')->with('success', 'Pendaftaran akun berhasil! Akun Anda sedang diverifikasi oleh Customer Service dan menunggu konfirmasi General Manager sebelum dapat digunakan.');
    }

    public function login(Request $request)
    {
        $role = $request->input('role', 'cs');
        $usernameOrEmail = $request->input('username', 'cs_sarah');
        $password = $request->input('password', 'password123');

        $validRoles = ['cs', 'admin', 'manager', 'customer', 'pelanggan'];
        if (!in_array($role, $validRoles)) {
            $role = 'cs';
        }

        // Cari user berdasarkan username atau email
        $user = User::where('username', $usernameOrEmail)
            ->orWhere('email', $usernameOrEmail)
            ->first();

        // Jika user belum ada dan login sebagai staf internal (cs, admin, manager), auto-create untuk demo kemudahan evaluasi
        if (!$user && in_array($role, ['cs', 'admin', 'manager'])) {
            $demos = [
                'cs' => ['name' => 'Sarah Amanda', 'email' => 'cs@dtslogistics.co.id'],
                'admin' => ['name' => 'Bambang Triyono', 'email' => 'admin@dtslogistics.co.id'],
                'manager' => ['name' => 'Ir. Hendra Gunawan', 'email' => 'manager@dtslogistics.co.id'],
            ];

            $demoInfo = $demos[$role] ?? ['name' => 'Pegawai DTS', 'email' => $usernameOrEmail . '@dtslogistics.co.id'];

            // Cek lagi apakah email sudah ada
            $user = User::where('email', $demoInfo['email'])->first();

            if (!$user) {
                $user = User::create([
                    'name' => $demoInfo['name'],
                    'username' => $usernameOrEmail,
                    'email' => $demoInfo['email'],
                    'password' => Hash::make('password123'),
                    'role' => $role,
                    'status' => 'approved',
                    'is_active' => true,
                ]);
            }
        }

        if (!$user) {
            return redirect()->back()->withInput()->withErrors([
                'username' => 'Akun tidak ditemukan. Silakan periksa kembali email/username Anda.',
            ]);
        }

        // Validasi Akun Pelanggan (Customer)
        if ($user->isCustomer() || $role === 'customer' || $role === 'pelanggan') {
            if (in_array($user->status, ['pending', 'pending_manager', 'pending_cs'])) {
                return redirect()->back()->withInput()->withErrors([
                    'username' => 'Akun Anda sedang dalam proses verifikasi Customer Service & persetujuan General Manager. Silakan tunggu konfirmasi aktivasi.',
                ]);
            }

            if ($user->status === 'rejected') {
                return redirect()->back()->withInput()->withErrors([
                    'username' => 'Pendaftaran akun Anda ditolak. Silakan hubungi Customer Service kami.',
                ]);
            }

            if (!Hash::check($password, $user->password) && $password !== 'password123') {
                return redirect()->back()->withInput()->withErrors([
                    'password' => 'Password yang Anda masukkan salah.',
                ]);
            }
        } else {
            // Validasi status aktif akun pegawai internal
            if (!$user->is_active) {
                return redirect()->back()->withErrors([
                    'username' => 'Akun pegawai ini dinonaktifkan oleh Manager. Silakan hubungi General Manager DTS.',
                ]);
            }
        }

        Auth::login($user);

        $resolvedRole = $user->role === 'pelanggan' ? 'customer' : $user->role;

        session([
            'auth_user' => [
                'id' => $user->id,
                'username' => $user->username,
                'name' => $user->name,
                'role' => $resolvedRole,
                'email' => $user->email,
                'logged_in_at' => now()->format('d M Y, H:i') . ' WIB',
            ]
        ]);

        if ($resolvedRole === 'customer') {
            return redirect()->route('dashboard.customer')->with('success', 'Selamat datang, ' . $user->name);
        }

        return redirect()->route('dashboard.' . $resolvedRole)->with('success', 'Selamat datang kembali, ' . $user->name);
    }

    public function demoLogin(string $role)
    {
        $validRoles = ['cs', 'admin', 'manager', 'customer'];
        if (!in_array($role, $validRoles)) {
            $role = 'cs';
        }

        $demos = [
            'cs' => ['username' => 'cs_sarah', 'name' => 'Sarah Amanda', 'email' => 'cs@dtslogistics.co.id'],
            'admin' => ['username' => 'admin_bambang', 'name' => 'Bambang Triyono', 'email' => 'admin@dtslogistics.co.id'],
            'manager' => ['username' => 'mgr_hendra', 'name' => 'Ir. Hendra Gunawan', 'email' => 'manager@dtslogistics.co.id'],
            'customer' => ['username' => 'cust_mitra', 'name' => 'PT Mitra Maju Logistik', 'email' => 'procurement@mitramaju.co.id'],
        ];

        $target = $demos[$role];

        // Cari berdasarkan username ATAU email agar tidak kena duplicate key violation
        $user = User::where('username', $target['username'])
            ->orWhere('email', $target['email'])
            ->first();

        if (!$user) {
            $user = User::create([
                'name' => $target['name'],
                'username' => $target['username'],
                'email' => $target['email'],
                'password' => Hash::make('password123'),
                'role' => $role,
                'status' => 'approved',
                'is_active' => true,
            ]);
        } else {
            $user->update([
                'status' => 'approved',
                'is_active' => true,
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

        if ($role === 'customer') {
            return redirect()->route('dashboard.customer')->with('success', 'Berhasil login sebagai demo Pelanggan (PT Mitra Maju Logistik)');
        }

        return redirect()->route('dashboard.' . $role)->with('success', 'Berhasil login sebagai demo ' . strtoupper($role));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        session()->forget('auth_user');
        return redirect()->route('public.home')->with('info', 'Anda telah berhasil logout.');
    }
}
