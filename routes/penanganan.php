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
