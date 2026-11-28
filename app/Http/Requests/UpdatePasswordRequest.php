<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePasswordRequest extends FormRequest
{
    /**
     * Izinkan pegawai aktif / sesi dashboard mengganti kata sandinya.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validasi pembaruan kata sandi (mendukung field `password` maupun `new_password` di modul CS).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        if ($this->has('new_password') && !$this->has('password')) {
            return [
                'current_password' => 'required',
                'new_password'     => 'required|string|min:6|confirmed',
            ];
        }

        return [
            'current_password' => 'required',
            'password'         => 'required|string|min:8|confirmed',
        ];
    }

    /**
     * Pesan kesalahan validasi berbahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'password.required'         => 'Password baru wajib diisi.',
            'password.min'              => 'Password baru minimal 8 karakter.',
            'password.confirmed'        => 'Konfirmasi password baru tidak cocok.',
            'new_password.required'     => 'Kata sandi baru wajib diisi.',
            'new_password.min'          => 'Kata sandi baru minimal 6 karakter.',
            'new_password.confirmed'    => 'Konfirmasi kata sandi baru tidak cocok.',
        ];
    }

    /**
     * Ambil nilai password baru yang divalidasi secara seragam.
     */
    public function newPassword(): string
    {
        return (string) ($this->input('password') ?? $this->input('new_password'));
    }
}
