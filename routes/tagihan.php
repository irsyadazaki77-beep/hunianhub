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
    Route::get('/{tagihan}', [TagihanIuranController::class, 'show'])->name('show');
    Route::get('/{tagihan}/edit', [TagihanIuranController::class, 'edit'])->name('edit');
    Route::put('/{tagihan}', [TagihanIuranController::class, 'update'])->name('update');
    Route::delete('/{tagihan}', [TagihanIuranController::class, 'destroy'])->name('destroy');

    // Alur pembayaran, verifikasi & cetak PDF
    Route::post('/{tagihan}/upload-bukti', [TagihanIuranController::class, 'uploadBukti'])->name('upload-bukti');
    Route::patch('/{tagihan}/verifikasi', [TagihanIuranController::class, 'verifikasi'])->name('verifikasi');
    Route::patch('/{tagihan}/tolak', [TagihanIuranController::class, 'tolak'])->name('tolak');
    Route::get('/{tagihan}/pdf', [TagihanIuranController::class, 'cetakPdf'])->name('pdf');
});