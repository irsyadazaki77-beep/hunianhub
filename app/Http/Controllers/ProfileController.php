<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        $user = Auth::user();
        $units = Unit::orderBy('nama_unit')->get();

        return view('profile.edit', compact('user', 'units'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'no_hp' => ['nullable', 'string', 'max:20'],
        ];

        if ($user->role === 'penghuni') {
            $rules['nik'] = ['nullable', 'digits:16'];
            $rules['asal_daerah'] = ['nullable', 'string', 'max:100'];
            $rules['status_penghuni'] = ['nullable', 'in:mahasiswa,pekerja,lainnya'];
            $rules['kontak_darurat'] = ['nullable', 'string', 'max:50'];
        }

        $validated = $request->validate($rules, [
            'nik.digits' => 'NIK harus tepat 16 digit angka.',
        ]);

        $payload = [
            'name' => $validated['name'],
            'no_hp' => $validated['no_hp'] ?? null,
        ];

        if ($user->role === 'penghuni') {
            $payload['nik'] = $validated['nik'] ?? null;
            $payload['asal_daerah'] = $validated['asal_daerah'] ?? null;
            $payload['status_penghuni'] = $validated['status_penghuni'] ?? null;
            $payload['kontak_darurat'] = $validated['kontak_darurat'] ?? null;

            if (! empty($payload['nik']) && ! empty($payload['asal_daerah']) && $user->status_lapor_rt === 'belum_lapor') {
                $payload['status_lapor_rt'] = 'menunggu_verifikasi';
            }
        }

        $user->update($payload);

        return redirect()->route('profile.edit')->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        Auth::user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('profile.edit')->with('success', 'Password berhasil diubah.');
    }
}
