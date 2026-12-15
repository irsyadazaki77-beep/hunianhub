<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class UnitController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(Auth::user()->role === 'admin', 403, 'Hanya pengelola/admin yang dapat mengakses halaman ini.');

        $search = $request->string('q')->toString();

        $units = Unit::withCount('users')
            ->when($search, fn ($q) => $q->where('nama_unit', 'like', "%{$search}%"))
            ->orderBy('nama_unit')
            ->get();

        return view('units.index', compact('units', 'search'));
    }

    public function show(Unit $unit): View
    {
        abort_unless(Auth::user()->role === 'admin', 403);

        $unit->load(['users' => fn ($q) => $q->orderBy('name')])
            ->loadCount(['tiketLaporans', 'tagihanIurans']);

        return view('units.show', compact('unit'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(Auth::user()->role === 'admin', 403);

        $validated = $request->validate([
            'nama_unit' => ['required', 'string', 'max:100', 'unique:units,nama_unit'],
            'tipe' => ['required', 'in:kamar,rumah'],
            'nominal_iuran' => ['required', 'integer', 'min:0'],
            'status' => ['required', 'in:terisi,kosong'],
        ]);

        Unit::create($validated);

        return redirect()->route('units.index')->with('success', 'Unit baru berhasil ditambahkan.');
    }

    public function update(Request $request, Unit $unit): RedirectResponse
    {
        abort_unless(Auth::user()->role === 'admin', 403);

        $validated = $request->validate([
            'nama_unit' => ['required', 'string', 'max:100', 'unique:units,nama_unit,' . $unit->id],
            'tipe' => ['required', 'in:kamar,rumah'],
            'nominal_iuran' => ['required', 'integer', 'min:0'],
            'status' => ['required', 'in:terisi,kosong'],
        ]);

        $unit->update($validated);

        return redirect()->route('units.index')->with('success', 'Data unit berhasil diperbarui.');
    }

    public function destroy(Unit $unit): RedirectResponse
    {
        abort_unless(Auth::user()->role === 'admin', 403);

        if ($unit->users()->exists() || $unit->tiketLaporans()->exists() || $unit->tagihanIurans()->exists()) {
            return redirect()->route('units.index')
                ->with('error', 'Unit tidak dapat dihapus karena masih memiliki data penghuni, laporan, atau tagihan.');
        }

        $unit->delete();

        return redirect()->route('units.index')->with('success', 'Unit berhasil dihapus.');
    }
}
