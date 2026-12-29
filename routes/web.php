<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PenghuniController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TerasAssistantController;
use App\Http\Controllers\UnitController;
use App\Models\TagihanIuran;
use App\Models\TiketLaporan;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $stats = [
        'units' => Unit::count(),
        'units_kosong' => Unit::where('status', 'kosong')->count(),
        'penghuni' => User::where('role', 'penghuni')->count(),
        'tercatat_rt' => User::where('role', 'penghuni')->where('status_lapor_rt', 'tercatat_rt')->count(),
        'tiket_total' => TiketLaporan::count(),
        'tiket_selesai' => TiketLaporan::where('status', 'selesai')->count(),
        'tiket_aktif' => TiketLaporan::whereIn('status', ['pending', 'proses'])->count(),
    ];

    $availableUnits = Unit::where('status', 'kosong')->orderBy('nama_unit')->take(6)->get();

    $kategoriStats = TiketLaporan::selectRaw('kategori, count(*) as total')
        ->groupBy('kategori')
        ->pluck('total', 'kategori');

    return view('welcome', compact('stats', 'availableUnits', 'kategoriStats'));
})->name('home');

Route::get('/verifikasi-lapor/{kode}', [PenghuniController::class, 'verifikasiPublik'])
    ->middleware('throttle:30,1')
    ->name('lapor.verifikasi');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        return auth()->user()->role === 'admin'
            ? redirect()->route('admin.dashboard')
            : redirect()->route('penghuni.dashboard');
    })->name('dashboard');

    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('/dashboard', function () {
            $stats = [
                'units' => Unit::count(),
                'units_terisi' => Unit::where('status', 'terisi')->count(),
                'tiket' => TiketLaporan::count(),
                'tiket_aktif' => TiketLaporan::whereIn('status', ['pending', 'proses'])->count(),
                'tiket_pending' => TiketLaporan::where('status', 'pending')->count(),
                'tiket_proses' => TiketLaporan::where('status', 'proses')->count(),
                'tiket_selesai' => TiketLaporan::where('status', 'selesai')->count(),
                'iuran_lunas' => TagihanIuran::where('status', 'lunas')->count(),
                'iuran_menunggu' => TagihanIuran::where('status', 'menunggu_verifikasi')->count(),
                'penghuni_total' => User::where('role', 'penghuni')->count(),
                'penghuni_menunggu' => User::where('role', 'penghuni')->where('status_lapor_rt', 'menunggu_verifikasi')->count(),
                'penghuni_belum' => User::where('role', 'penghuni')->where('status_lapor_rt', 'belum_lapor')->count(),
            ];

            $byKategori = TiketLaporan::selectRaw('kategori, count(*) as total')
                ->groupBy('kategori')
                ->pluck('total', 'kategori');

            $chartLabels = $byKategori->keys()->map(fn ($k) => strtoupper($k))->values();
            $chartValues = $byKategori->values();

            if ($chartLabels->isEmpty()) {
                $chartLabels = collect(['Belum ada data']);
                $chartValues = collect([0]);
            }

            $recentTikets = TiketLaporan::with(['unit', 'user'])->latest()->take(5)->get();

            return view('admin.dashboard', compact('stats', 'chartLabels', 'chartValues', 'recentTikets'));
        })->name('admin.dashboard');

        Route::resource('units', UnitController::class)->only(['index', 'show', 'store', 'update', 'destroy']);

        Route::get('/penghuni', [PenghuniController::class, 'index'])->name('admin.penghuni.index');
        Route::patch('/penghuni/{user}/verifikasi-rt', [PenghuniController::class, 'verifikasiRt'])->name('admin.penghuni.verifikasi');
        Route::patch('/penghuni/{user}/batal-verifikasi-rt', [PenghuniController::class, 'batalVerifikasiRt'])->name('admin.penghuni.batal-verifikasi');
        Route::patch('/penghuni/{user}/unit', [PenghuniController::class, 'assignUnit'])->name('admin.penghuni.assign-unit');
        Route::patch('/penghuni/{user}/checkout', [PenghuniController::class, 'checkout'])->name('admin.penghuni.checkout');
        Route::post('/penghuni/penyerahan-rt', [PenghuniController::class, 'catatPenyerahanRt'])->name('admin.penghuni.penyerahan.store');
        Route::get('/penghuni/rekap-pdf', [PenghuniController::class, 'cetakRekapPdf'])->name('admin.penghuni.pdf');
        Route::get('/penghuni/export-excel', [PenghuniController::class, 'exportExcel'])->name('admin.penghuni.excel');
        Route::get('/penghuni/export-csv', [PenghuniController::class, 'exportCsv'])->name('admin.penghuni.csv');
        Route::get('/penghuni/{user}/surat-lapor', [PenghuniController::class, 'cetakSuratLapor'])->name('admin.penghuni.surat-lapor');
    });

    Route::middleware('role:penghuni')->prefix('penghuni')->group(function () {
        Route::get('/dashboard', function () {
            $user = auth()->user()->loadMissing('penyerahanRt');
            $unit = $user->unit;

            $tiketBase = TiketLaporan::where('user_id', $user->id);
            $tagihanBase = TagihanIuran::where('user_id', $user->id);

            $stats = [
                'tiket' => (clone $tiketBase)->count(),
                'tiket_aktif' => (clone $tiketBase)->whereIn('status', ['pending', 'proses'])->count(),
                'tiket_selesai' => (clone $tiketBase)->where('status', 'selesai')->count(),
                'iuran_lunas' => (clone $tagihanBase)->where('status', 'lunas')->count(),
                'iuran_belum' => (clone $tagihanBase)->where('status', '!=', 'lunas')->count(),
            ];

            $recentTikets = (clone $tiketBase)->latest()->take(5)->get();
            $recentTagihans = (clone $tagihanBase)->latest()->take(5)->get();

            return view('penghuni.dashboard', compact('user', 'unit', 'stats', 'recentTikets', 'recentTagihans'));
        })->name('penghuni.dashboard');

        Route::get('/surat-lapor', [PenghuniController::class, 'cetakSuratLaporSaya'])->name('penghuni.surat-lapor');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::get('/ktp/{user}', [ProfileController::class, 'showKtp'])->name('ktp.show');

    Route::post('/teras/chat', [TerasAssistantController::class, 'chat'])->middleware('throttle:20,1')->name('teras.chat');
    Route::post('/teras/tickets', [TerasAssistantController::class, 'createTicket'])->middleware(['role:penghuni', 'throttle:10,1'])->name('teras.tickets.store');
    Route::post('/teras/drafts/cancel', [TerasAssistantController::class, 'cancelDraft'])->middleware('role:penghuni')->name('teras.drafts.cancel');
    Route::post('/teras/admin/riwayat', [TerasAssistantController::class, 'logPenanganan'])->middleware(['role:admin', 'throttle:15,1'])->name('teras.admin.riwayat');
    Route::patch('/teras/admin/verifikasi-rt/{user}', [TerasAssistantController::class, 'verifyRt'])->middleware(['role:admin', 'throttle:15,1'])->name('teras.admin.verifikasi-rt');
    Route::post('/teras/reset', [TerasAssistantController::class, 'reset'])->name('teras.reset');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

require __DIR__.'/tickets.php';
require __DIR__.'/penanganan.php';
require __DIR__.'/tagihan.php';
