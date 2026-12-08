<?php

use App\Http\Controllers\Penanganan\DashboardController;
use App\Http\Controllers\Penanganan\RiwayatPenangananController;
use App\Http\Controllers\Penanganan\TiketPenangananController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    // Update status tiket khusus Admin/Pengelola + catat otomatis ke riwayat_penanganans
    Route::patch('/tiket/{tiket}/status', [TiketPenangananController::class, 'updateStatus'])
        ->name('penanganan.tiket.status');

    Route::prefix('penanganan')->name('penanganan.')->group(function () {
        // Dashboard ringkasan & DataTables daftar tiket
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/tiket-data', [DashboardController::class, 'tiketData'])->name('tiket.data');
        Route::get('/tiket/{tiket}', [TiketPenangananController::class, 'show'])->name('tiket.show');

        // DataTables & CRUD Riwayat Penanganan
        Route::get('/riwayat/data', [RiwayatPenangananController::class, 'data'])->name('riwayat.data');
        Route::resource('riwayat', RiwayatPenangananController::class);
    });
});

// [SEMENTARA] Login minimal untuk uji coba sebelum branch zaki-auth-unit di-merge.
// Guard Route::has() mencegah bentrok jika auth resmi sudah tersedia.
if (! Route::has('login')) {
    Route::middleware('guest')->group(function () {
        Route::get('/login', fn () => view('penanganan.auth.login'))->name('login');
        Route::post('/login', function (Request $request) {
            $credentials = $request->validate([
                'email' => ['required', 'email'],
                'password' => ['required'],
            ]);

            if (Auth::attempt($credentials)) {
                $request->session()->regenerate();

                return redirect()->intended(route('penanganan.dashboard'));
            }

            return back()->withErrors([
                'email' => 'Email atau password tidak sesuai.',
            ])->onlyInput('email');
        })->name('login.post');
    });
}

if (! Route::has('logout')) {
    Route::post('/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah keluar.');
    })->middleware('auth')->name('logout');
}
