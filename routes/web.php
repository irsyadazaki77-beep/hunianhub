<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;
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
        'tiket_selesai' => TiketLaporan::where('status', 'selesai')->count(),
        'tiket_aktif' => TiketLaporan::whereIn('status', ['pending', 'proses'])->count(),
    ];

    $availableUnits = Unit::where('status', 'kosong')->orderBy('nama_unit')->take(6)->get();
    $recentPublicTikets = TiketLaporan::with('unit')->latest()->take(4)->get();

    return view('welcome', compact('stats', 'availableUnits', 'recentPublicTikets'));
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        $user = auth()->user();
        $isAdmin = $user->role === 'admin';

        $tiketBase = TiketLaporan::query()
            ->when(! $isAdmin, fn ($q) => $q->where('user_id', $user->id));

        $tagihanBase = TagihanIuran::query()
            ->when(! $isAdmin, fn ($q) => $q->where('user_id', $user->id));

        $stats = [
            'units' => $isAdmin ? Unit::count() : ($user->unit_id ? 1 : 0),
            'units_terisi' => $isAdmin ? Unit::where('status', 'terisi')->count() : ($user->unit_id ? 1 : 0),
            'tiket' => (clone $tiketBase)->count(),
            'tiket_aktif' => (clone $tiketBase)->whereIn('status', ['pending', 'proses'])->count(),
            'tiket_pending' => (clone $tiketBase)->where('status', 'pending')->count(),
            'tiket_proses' => (clone $tiketBase)->where('status', 'proses')->count(),
            'tiket_selesai' => (clone $tiketBase)->where('status', 'selesai')->count(),
            'iuran_lunas' => (clone $tagihanBase)->where('status', 'lunas')->count(),
            'iuran_belum' => (clone $tagihanBase)->where('status', '!=', 'lunas')->count(),
        ];

        $byKategori = (clone $tiketBase)
            ->selectRaw('kategori, count(*) as total')
            ->groupBy('kategori')
            ->pluck('total', 'kategori');

        $chartLabels = $byKategori->keys()->map(fn ($k) => strtoupper($k))->values();
        $chartValues = $byKategori->values();

        if ($chartLabels->isEmpty()) {
            $chartLabels = collect(['Belum ada data']);
            $chartValues = collect([0]);
        }

        $recentTikets = (clone $tiketBase)->with('unit')->latest()->take(5)->get();

        return view('dashboard', compact('stats', 'chartLabels', 'chartValues', 'recentTikets'));
    })->name('dashboard');

    Route::resource('units', UnitController::class)->only(['index', 'show', 'store', 'update', 'destroy']);

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

require __DIR__.'/tickets.php';
require __DIR__.'/penanganan.php';
require __DIR__.'/tagihan.php';
