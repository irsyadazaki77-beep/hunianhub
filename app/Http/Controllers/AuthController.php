<?php

namespace App\Http\Controllers;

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
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'));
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
            'no_hp' => ['nullable', 'string', 'max:20'],
            'unit_id' => [
                'nullable',
                Rule::exists('units', 'id')->where('status', 'kosong'),
            ],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'unit_id.exists' => 'Unit yang dipilih sudah terisi atau tidak tersedia.',
        ]);

        $user = DB::transaction(function () use ($validated) {
            if (! empty($validated['unit_id'])) {
                $unit = Unit::query()->lockForUpdate()->find($validated['unit_id']);
                abort_if(! $unit || $unit->status !== 'kosong', 422, 'Unit yang dipilih sudah terisi.');
                $unit->update(['status' => 'terisi']);
            }

            return User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'no_hp' => $validated['no_hp'] ?? null,
                'unit_id' => $validated['unit_id'] ?? null,
                'role' => 'penghuni',
                'password' => $validated['password'],
            ]);
        });

        Auth::login($user);

        return redirect()->route('dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
