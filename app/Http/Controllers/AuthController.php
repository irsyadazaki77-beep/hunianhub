<?php

namespace App\Http\Controllers;

use App\Models\RiwayatHunian;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            $request->session()->forget('url.intended');

            return redirect()->route(
                Auth::user()->role === 'admin' ? 'admin.dashboard' : 'penghuni.dashboard'
            );
        }

        return back()->withErrors([
            'email' => 'Email atau password tidak sesuai.',
        ])->onlyInput('email');
    }

    public function showRegister(Request $request): View
    {
        $units = Unit::where('status', 'kosong')->orderBy('nama_unit')->get();
        $selectedUnitId = $request->query('unit_id');

        return view('auth.register', compact('units', 'selectedUnitId'));
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'no_hp' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{8,20}$/'],
            'nik' => ['nullable', 'digits:16', 'unique:users,nik'],
            'asal_daerah' => ['nullable', 'string', 'max:100'],
            'status_penghuni' => ['nullable', 'in:mahasiswa,pekerja,lainnya'],
            'kontak_darurat' => ['nullable', 'string', 'max:50'],
            'tanggal_masuk' => ['nullable', 'date'],
            'estimasi_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_masuk'],
            'unit_id' => [
                'nullable',
                Rule::exists('units', 'id')->where('status', 'kosong'),
            ],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk atau gunakan email lain.',
            'no_hp.regex' => 'Format nomor HP tidak valid (8–20 karakter angka).',
            'nik.digits' => 'NIK harus tepat 16 digit angka.',
            'nik.unique' => 'NIK ini sudah terdaftar pada akun lain.',
            'estimasi_selesai.after_or_equal' => 'Estimasi selesai harus sama atau setelah tanggal masuk.',
            'unit_id.exists' => 'Unit yang dipilih sudah terisi atau tidak tersedia.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $hasNik = ! empty($validated['nik']);
        $hasAsal = ! empty($validated['asal_daerah']);
        $sudahLapor = $hasNik && $hasAsal;
        $tanggalMasuk = $validated['tanggal_masuk'] ?? now()->toDateString();

        $user = DB::transaction(function () use ($validated, $sudahLapor, $tanggalMasuk) {
            if (! empty($validated['unit_id'])) {
                $unit = Unit::query()->lockForUpdate()->find($validated['unit_id']);
                abort_if(! $unit || $unit->status !== 'kosong', 422, 'Unit yang dipilih sudah terisi.');
                $unit->update(['status' => 'terisi']);
            }

            $createdUser = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'no_hp' => $validated['no_hp'] ?? null,
                'nik' => $validated['nik'] ?? null,
                'asal_daerah' => $validated['asal_daerah'] ?? null,
                'status_penghuni' => $validated['status_penghuni'] ?? null,
                'kontak_darurat' => $validated['kontak_darurat'] ?? null,
                'tanggal_masuk' => $tanggalMasuk,
                'estimasi_selesai' => $validated['estimasi_selesai'] ?? null,
                'status_lapor_rt' => $sudahLapor ? 'menunggu_verifikasi' : 'belum_lapor',
                'unit_id' => $validated['unit_id'] ?? null,
                'role' => 'penghuni',
                'password' => $validated['password'],
            ]);

            if (! empty($validated['unit_id'])) {
                RiwayatHunian::create([
                    'unit_id' => $validated['unit_id'],
                    'user_id' => $createdUser->id,
                    'tanggal_masuk' => $tanggalMasuk,
                    'status' => 'aktif',
                    'catatan' => 'Registrasi awal penghuni',
                ]);
            }

            return $createdUser;
        });

        Auth::login($user);

        $redirect = redirect()->route('penghuni.dashboard');
        if ($hasNik xor $hasAsal) {
            return $redirect->with('warning', 'Akun berhasil dibuat, namun data lapor diri RT/RW belum lengkap. Lengkapi NIK dan Asal Daerah di Profil Saya.');
        }

        return $redirect->with('success', 'Registrasi berhasil! Selamat datang di HunianHub.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
