<?php

use App\Http\Controllers\Penanganan\DashboardController;
use App\Http\Controllers\Penanganan\RiwayatPenangananController;
use App\Http\Controllers\Penanganan\TiketPenangananController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::middleware('role:admin')->group(function () {
        Route::patch('/tiket/{tiket}/status', [TiketPenangananController::class, 'updateStatus'])
            ->name('penanganan.tiket.status');

        Route::prefix('penanganan')->name('penanganan.')->group(function () {
            Route::get('/tiket/export-excel', [DashboardController::class, 'exportExcel'])->name('tiket.export-excel');
            Route::get('/tiket/export-pdf', [DashboardController::class, 'exportPdf'])->name('tiket.export-list-pdf');
            Route::get('/riwayat/export-excel', [RiwayatPenangananController::class, 'exportExcel'])->name('riwayat.export-excel');
            Route::get('/riwayat/export-pdf', [RiwayatPenangananController::class, 'exportPdf'])->name('riwayat.export-pdf');
            Route::get('/riwayat/create', [RiwayatPenangananController::class, 'create'])->name('riwayat.create');
            Route::post('/riwayat', [RiwayatPenangananController::class, 'store'])->name('riwayat.store');
            Route::get('/riwayat/{riwayat}/edit', [RiwayatPenangananController::class, 'edit'])->name('riwayat.edit');
            Route::put('/riwayat/{riwayat}', [RiwayatPenangananController::class, 'update'])->name('riwayat.update');
            Route::patch('/riwayat/{riwayat}', [RiwayatPenangananController::class, 'update']);
            Route::delete('/riwayat/{riwayat}', [RiwayatPenangananController::class, 'destroy'])->name('riwayat.destroy');
        });
    });

    Route::prefix('penanganan')->name('penanganan.')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/chart-data', [DashboardController::class, 'chartData'])->name('chart-data');
        Route::get('/tiket-data', [DashboardController::class, 'tiketData'])->name('tiket.data');
        Route::get('/tiket/{tiket}/export-pdf', [TiketPenangananController::class, 'exportPdf'])->name('tiket.export-pdf');
        Route::get('/tiket/{tiket}', [TiketPenangananController::class, 'show'])->name('tiket.show');

        Route::get('/riwayat', [RiwayatPenangananController::class, 'index'])->name('riwayat.index');
        Route::get('/riwayat/data', [RiwayatPenangananController::class, 'data'])->name('riwayat.data');
        Route::get('/riwayat/{riwayat}', [RiwayatPenangananController::class, 'show'])->name('riwayat.show');
    });
});
