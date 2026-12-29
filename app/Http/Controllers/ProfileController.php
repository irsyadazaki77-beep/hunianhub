<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
            'no_hp' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{8,20}$/'],
        ];

        if ($user->role === 'penghuni') {
            $rules['nik'] = ['nullable', 'digits:16', Rule::unique('users', 'nik')->ignore($user->id)];
            $rules['asal_daerah'] = ['nullable', 'string', 'max:100'];
            $rules['status_penghuni'] = ['nullable', 'in:mahasiswa,pekerja,lainnya'];
            $rules['kontak_darurat'] = ['nullable', 'string', 'max:50'];
            $rules['tanggal_masuk'] = ['nullable', 'date'];
            $minTanggalSelesai = $request->filled('tanggal_masuk')
                ? 'after_or_equal:tanggal_masuk'
                : ($user->tanggal_masuk ? 'after_or_equal:'.$user->tanggal_masuk->toDateString() : null);
            $rules['estimasi_selesai'] = array_values(array_filter(['nullable', 'date', $minTanggalSelesai]));
            $rules['foto_ktp'] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];
        }

        $validated = $request->validate($rules, [
            'name.required' => 'Nama lengkap wajib diisi.',
            'no_hp.regex' => 'Format nomor HP tidak valid (8–20 karakter angka).',
            'nik.digits' => 'NIK harus tepat 16 digit angka.',
            'nik.unique' => 'NIK ini sudah terdaftar pada akun lain.',
            'estimasi_selesai.after_or_equal' => 'Estimasi selesai harus sama atau setelah tanggal masuk.',
            'foto_ktp.image' => 'File KTP harus berupa gambar.',
            'foto_ktp.mimes' => 'Format foto KTP harus JPG, JPEG, PNG, atau WEBP.',
            'foto_ktp.max' => 'Ukuran foto KTP maksimal 2 MB.',
        ]);

        $payload = [
            'name' => trim($validated['name']),
            'no_hp' => isset($validated['no_hp']) ? trim($validated['no_hp']) : null,
        ];

        $message = 'Profil berhasil diperbarui.';

        if ($user->role === 'penghuni') {
            $nik = isset($validated['nik']) ? trim($validated['nik']) : null;
            $asalDaerah = isset($validated['asal_daerah']) ? trim($validated['asal_daerah']) : null;
            $payload['nik'] = $nik !== '' ? $nik : null;
            $payload['asal_daerah'] = $asalDaerah !== '' ? $asalDaerah : null;
            $payload['status_penghuni'] = $validated['status_penghuni'] ?? null;
            $payload['kontak_darurat'] = isset($validated['kontak_darurat']) ? trim($validated['kontak_darurat']) : null;
            $payload['tanggal_masuk'] = $validated['tanggal_masuk'] ?? $user->tanggal_masuk;
            $payload['estimasi_selesai'] = $validated['estimasi_selesai'] ?? null;

            if ($request->hasFile('foto_ktp')) {
                if ($user->foto_ktp_path && Storage::disk('local')->exists($user->foto_ktp_path)) {
                    Storage::disk('local')->delete($user->foto_ktp_path);
                }
                $payload['foto_ktp_path'] = $request->file('foto_ktp')->store('ktp', 'local');
            }

            $isComplete = ! empty($payload['nik']) && ! empty($payload['asal_daerah']);
            $identityChanged = $payload['nik'] !== ($user->nik !== null ? trim($user->nik) : null)
                || $payload['asal_daerah'] !== ($user->asal_daerah !== null ? trim($user->asal_daerah) : null);

            if (! $isComplete) {
                $payload['status_lapor_rt'] = 'belum_lapor';
                $payload['penyerahan_rt_id'] = null;
                if ($user->status_lapor_rt === 'tercatat_rt') {
                    $message = 'Profil diperbarui. Karena NIK/Asal Daerah dikosongkan, status lapor RT/RW direset ke Belum Lapor.';
                }
            } elseif ($identityChanged || $user->status_lapor_rt === 'belum_lapor') {
                $payload['status_lapor_rt'] = 'menunggu_verifikasi';
                $payload['penyerahan_rt_id'] = null;
                if ($user->status_lapor_rt === 'tercatat_rt') {
                    $message = 'Profil diperbarui. Karena data NIK/Asal Daerah berubah, status kembali ke Menunggu Verifikasi RT/RW.';
                }
            }
        }

        $user->update($payload);

        return redirect()->route('profile.edit')->with('success', $message);
    }

    public function showKtp(User $user): StreamedResponse
    {
        $auth = Auth::user();
        abort_unless($auth->role === 'admin' || $auth->id === $user->id, 403, 'Anda tidak memiliki izin mengakses foto KTP ini.');
        abort_if(empty($user->foto_ktp_path) || ! Storage::disk('local')->exists($user->foto_ktp_path), 404, 'Foto KTP belum diunggah.');

        return Storage::disk('local')->response($user->foto_ktp_path);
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
