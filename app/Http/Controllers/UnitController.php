<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class UnitController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(Auth::user()->role === 'admin', 403, 'Hanya pengelola/admin yang dapat mengakses halaman ini.');

        $search = $request->string('q')->trim()->toString();
        $tipe = $request->string('tipe')->toString();
        $status = $request->string('status')->toString();

        $units = Unit::withCount(['users', 'tiketLaporans', 'tagihanIurans'])
            ->when($search, fn ($q) => $q->where('nama_unit', 'like', "%{$search}%"))
            ->when(in_array($tipe, ['kamar', 'rumah'], true), fn ($q) => $q->where('tipe', $tipe))
            ->when(in_array($status, ['kosong', 'terisi'], true), fn ($q) => $q->where('status', $status))
            ->orderBy('nama_unit')
            ->get();

        return view('units.index', compact('units', 'search', 'tipe', 'status'));
    }

    public function show(Unit $unit): View
    {
        abort_unless(Auth::user()->role === 'admin', 403);

        $unit->load([
            'users' => fn ($q) => $q->orderBy('name'),
            'tiketLaporans' => fn ($q) => $q->with('user')->latest()->take(10),
            'tagihanIurans' => fn ($q) => $q->with('user')->latest()->take(10),
            'riwayatHunians' => fn ($q) => $q->with('user')->latest('tanggal_masuk')->take(10),
        ])->loadCount(['tiketLaporans', 'tagihanIurans']);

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
            'luas_m2' => ['nullable', 'integer', 'min:1', 'max:2000'],
            'kapasitas' => ['nullable', 'integer', 'min:1', 'max:20'],
            'fasilitas' => ['nullable', 'string', 'max:500'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'nama_unit.required' => 'Nama unit wajib diisi.',
            'nama_unit.unique' => 'Nama unit sudah digunakan.',
            'nominal_iuran.required' => 'Nominal iuran wajib diisi.',
            'nominal_iuran.integer' => 'Nominal iuran harus berupa angka bulat.',
            'nominal_iuran.min' => 'Nominal iuran tidak boleh negatif.',
            'foto.image' => 'Foto unit harus berupa gambar.',
            'foto.max' => 'Ukuran foto unit maksimal 2 MB.',
        ]);

        if ($request->hasFile('foto')) {
            $validated['foto_path'] = $request->file('foto')->store('units', 'public');
        }
        unset($validated['foto']);
        $validated['kapasitas'] = $validated['kapasitas'] ?? 1;

        Unit::create($validated);

        return redirect()->route('units.index')->with('success', 'Unit baru berhasil ditambahkan.');
    }

    public function update(Request $request, Unit $unit): RedirectResponse
    {
        abort_unless(Auth::user()->role === 'admin', 403);

        $validated = $request->validate([
            'nama_unit' => ['required', 'string', 'max:100', 'unique:units,nama_unit,'.$unit->id],
            'tipe' => ['required', 'in:kamar,rumah'],
            'nominal_iuran' => ['required', 'integer', 'min:0'],
            'status' => ['required', 'in:terisi,kosong'],
            'luas_m2' => ['nullable', 'integer', 'min:1', 'max:2000'],
            'kapasitas' => ['nullable', 'integer', 'min:1', 'max:20'],
            'fasilitas' => ['nullable', 'string', 'max:500'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'nama_unit.required' => 'Nama unit wajib diisi.',
            'nama_unit.unique' => 'Nama unit sudah digunakan.',
            'nominal_iuran.required' => 'Nominal iuran wajib diisi.',
            'nominal_iuran.integer' => 'Nominal iuran harus berupa angka bulat.',
            'nominal_iuran.min' => 'Nominal iuran tidak boleh negatif.',
            'foto.image' => 'Foto unit harus berupa gambar.',
            'foto.max' => 'Ukuran foto unit maksimal 2 MB.',
        ]);

        if ($validated['status'] === 'kosong' && $unit->users()->exists()) {
            return redirect()->route('units.index')
                ->with('error', "Status {$unit->nama_unit} tidak dapat diubah menjadi kosong karena masih dihuni.");
        }

        if ($request->hasFile('foto')) {
            if ($unit->foto_path && Storage::disk('public')->exists($unit->foto_path)) {
                Storage::disk('public')->delete($unit->foto_path);
            }
            $validated['foto_path'] = $request->file('foto')->store('units', 'public');
        }
        unset($validated['foto']);
        $validated['kapasitas'] = $validated['kapasitas'] ?? 1;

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

        if ($unit->foto_path && Storage::disk('public')->exists($unit->foto_path)) {
            Storage::disk('public')->delete($unit->foto_path);
        }

        $unit->delete();

        return redirect()->route('units.index')->with('success', 'Unit berhasil dihapus.');
    }
}
