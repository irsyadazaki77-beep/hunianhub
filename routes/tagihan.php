<?php

use App\Http\Controllers\TagihanIuranController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->prefix('tagihan')->name('tagihan.')->group(function () {
    Route::get('/', [TagihanIuranController::class, 'index'])->name('index');
    Route::get('/create', [TagihanIuranController::class, 'create'])->name('create');
    Route::post('/', [TagihanIuranController::class, 'store'])->name('store');
    Route::post('/generate', [TagihanIuranController::class, 'generateBulanan'])->name('generate');

    // Cetak Laporan Bulanan PDF (harus di atas /{tagihan})
    Route::get('/laporan/pdf', [TagihanIuranController::class, 'laporanPdf'])->name('laporan-pdf');

    Route::get('/{tagihan}', [TagihanIuranController::class, 'show'])->name('show');
    Route::get('/{tagihan}/edit', [TagihanIuranController::class, 'edit'])->name('edit');
    Route::put('/{tagihan}', [TagihanIuranController::class, 'update'])->name('update');
    Route::delete('/{tagihan}', [TagihanIuranController::class, 'destroy'])->name('destroy');

    // Alur pembayaran, verifikasi & cetak kuitansi PDF
    Route::post('/{tagihan}/upload-bukti', [TagihanIuranController::class, 'uploadBukti'])->name('upload-bukti');
    Route::patch('/{tagihan}/verifikasi', [TagihanIuranController::class, 'verifikasi'])->name('verifikasi');
    Route::patch('/{tagihan}/tolak', [TagihanIuranController::class, 'tolak'])->name('tolak');
    Route::get('/{tagihan}/kuitansi-pdf', [TagihanIuranController::class, 'kuitansiPdf'])->name('kuitansi-pdf');
});

// [SEMENTARA] Login minimal untuk uji coba sebelum branch zaki-auth-unit di-merge.
// Hapus blok ini setelah fitur Auth dari Zaki masuk ke main/develop.
Route::middleware('guest')->group(function () {
    Route::get('/login', fn () => view('tagihan.auth.login'))->name('login');
    Route::post('/login', function (Request $request) {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            return redirect()->intended(route('tagihan.index'));
        }

        return back()->withErrors([
            'email' => 'Email atau password tidak sesuai.',
        ])->onlyInput('email');
    })->name('login.post');
});

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login')->with('success', 'Anda telah keluar.');
})->middleware('auth')->name('logout');