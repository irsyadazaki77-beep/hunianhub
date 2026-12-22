<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        $user = Auth::user()->load('unit');

        return view('profile.edit', compact('user'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'no_hp' => ['nullable', 'string', 'max:20'],
        ];

        if ($user->role === 'penghuni') {
            $rules['nik'] = ['nullable', 'digits:16', Rule::unique('users', 'nik')->ignore($user->id)];
            $rules['asal_daerah'] = ['nullable', 'string', 'max:100'];
            $rules['status_penghuni'] = ['nullable', 'in:mahasiswa,pekerja,lainnya'];
            $rules['kontak_darurat'] = ['nullable', 'string', 'max:50'];
        }

        $validated = $request->validate($rules, [
            'name.required' => 'Nama lengkap wajib diisi.',
            'nik.digits' => 'NIK harus tepat 16 digit angka.',
            'nik.unique' => 'NIK ini sudah terdaftar pada akun lain.',
        ]);

        $payload = [
            'name' => $validated['name'],
            'no_hp' => $validated['no_hp'] ?? null,
        ];

        $message = 'Profil berhasil diperbarui.';

        if ($user->role === 'penghuni') {
            $payload['nik'] = $validated['nik'] ?? null;
            $payload['asal_daerah'] = $validated['asal_daerah'] ?? null;
            $payload['status_penghuni'] = $validated['status_penghuni'] ?? null;
            $payload['kontak_darurat'] = $validated['kontak_darurat'] ?? null;

            $isComplete = ! empty($payload['nik']) && ! empty($payload['asal_daerah']);
            $identityChanged = $payload['nik'] !== $user->nik || $payload['asal_daerah'] !== $user->asal_daerah;

            if (! $isComplete) {
                $payload['status_lapor_rt'] = 'belum_lapor';
                if ($user->status_lapor_rt === 'tercatat_rt') {
                    $message = 'Profil diperbarui. Karena NIK/Asal Daerah dikosongkan, status lapor RT/RW direset ke Belum Lapor.';
                }
            } elseif ($identityChanged || $user->status_lapor_rt === 'belum_lapor') {
                $payload['status_lapor_rt'] = 'menunggu_verifikasi';
                if ($user->status_lapor_rt === 'tercatat_rt') {
                    $message = 'Profil diperbarui. Karena data NIK/Asal Daerah berubah, status kembali ke Menunggu Verifikasi RT/RW.';
                }
            }
        }

        $user->update($payload);

        return redirect()->route('profile.edit')->with('success', $message);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        Auth::user()->update([
            'password' => Hash::make($request->string('password')->toString()),
        ]);

        return redirect()->route('profile.edit')->with('success', 'Password berhasil diubah.');
    }
}
