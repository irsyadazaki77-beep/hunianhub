<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTagihanIuranRequest;
use App\Http\Requests\UpdateTagihanIuranRequest;
use App\Http\Requests\UploadBuktiBayarRequest;
use App\Models\TagihanIuran;
use App\Models\Unit;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TagihanIuranController extends Controller
{
    /**
     * Menampilkan daftar tagihan (Admin: semua, Penghuni: milik sendiri).
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $isAdmin = $user->role === 'admin';

        $query = TagihanIuran::with(['unit', 'user'])->latest();

        if (! $isAdmin) {
            $query->where('user_id', $user->id);
        }

        if ($request->filled('periode')) {
            $query->where('periode', $request->string('periode')->toString());
        }

        if ($request->filled('status')) {
            
            $query->where('status', $request->string('status')->toString());
        }
        
        if ($request->filled('search')) {
            $keyword = trim($request->string('search')->toString());
            $query->where(function ($q) use ($keyword) {
                $q->where('periode', 'like', "%{$keyword}%")
                    ->orWhereHas('unit', fn ($u) => $u->where('nama_unit', 'like', "%{$keyword}%"))
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$keyword}%"));
            });
        }

        // Hitung ringkasan sesuai filter aktif
        $ringkasanQuery = clone $query;
        $ringkasan = [
            'total_nominal' => (clone $ringkasanQuery)->sum('nominal'),
            'total_lunas' => (clone $ringkasanQuery)->where('status', 'lunas')->sum('nominal'),
            'total_belum_lunas' => (clone $ringkasanQuery)->where('status', '!=', 'lunas')->sum('nominal'),
            'menunggu_verifikasi' => (clone $ringkasanQuery)->where('status', 'menunggu_verifikasi')->count(),
        ];

        $tagihans = $query->paginate(10)->withQueryString();

        $daftarPeriode = TagihanIuran::query()
            ->when(! $isAdmin, fn ($q) => $q->where('user_id', $user->id))
            ->distinct()
            ->orderByDesc('periode')
            ->pluck('periode');

        return view('tagihan.index', compact('tagihans', 'daftarPeriode', 'ringkasan', 'isAdmin'));
    }

    /**
     * Form tambah tagihan satuan (khusus Admin).
     */
    public function create(): View
    {
        $this->ensureAdmin();

        $units = Unit::whereHas('users', fn ($q) => $q->where('role', 'penghuni'))
            ->with(['users' => fn ($q) => $q->where('role', 'penghuni')])
            ->orderBy('nama_unit')
            ->get();

        return view('tagihan.create', compact('units'));
    }

    /**
     * Simpan tagihan baru (khusus Admin).
     */
    public function store(StoreTagihanIuranRequest $request): RedirectResponse
    {
        $unit = Unit::with(['users' => fn ($q) => $q->where('role', 'penghuni')])
            ->findOrFail($request->validated('unit_id'));

        $penghuni = $unit->users->first();

        if (! $penghuni) {
            return back()
                ->withInput()
                ->with('error', 'Unit yang dipilih belum memiliki penghuni aktif.');
        }

        TagihanIuran::create([
            'unit_id' => $unit->id,
            'user_id' => $penghuni->id,
            'periode' => $request->validated('periode'),
            'nominal' => $request->validated('nominal'),
            'status' => 'belum_bayar',
        ]);

        return redirect()
            ->route('tagihan.index')
            ->with('success', "Tagihan {$unit->nama_unit} periode {$request->validated('periode')} berhasil dibuat.");
    }

    /**
     * Generate tagihan bulanan serentak untuk semua unit terisi (khusus Admin).
     */
    public function generateBulanan(Request $request): RedirectResponse
    {
        $this->ensureAdmin();

        $validated = $request->validate([
            'periode' => ['required', 'string', 'max:50'],
        ], [
            'periode.required' => 'Periode wajib diisi (contoh: Januari 2027).',
        ]);

        $periode = trim($validated['periode']);

        $penghunis = User::where('role', 'penghuni')
            ->whereNotNull('unit_id')
            ->with('unit')
            ->get();

        $dibuat = 0;
        $dilewati = 0;

        foreach ($penghunis as $penghuni) {
            if (! $penghuni->unit) {
                continue;
            }

            $sudahAda = TagihanIuran::where('unit_id', $penghuni->unit_id)
                ->where('periode', $periode)
                ->exists();

            if ($sudahAda) {
                $dilewati++;
                continue;
            }

            TagihanIuran::create([
                'unit_id' => $penghuni->unit_id,
                'user_id' => $penghuni->id,
                'periode' => $periode,
                'nominal' => $penghuni->unit->nominal_iuran,
                'status' => 'belum_bayar',
            ]);

            $dibuat++;
        }

        if ($dibuat === 0) {
            return redirect()
                ->route('tagihan.index', ['periode' => $periode])
                ->with('info', "Semua unit terisi sudah memiliki tagihan untuk periode {$periode}.");
        }

        return redirect()
            ->route('tagihan.index', ['periode' => $periode])
            ->with('success', "Berhasil membuat {$dibuat} tagihan periode {$periode} ({$dilewati} dilewati karena sudah ada).");
    }

    /**
     * Detail tagihan (Admin atau Penghuni pemilik tagihan).
     */
    public function show(TagihanIuran $tagihan): View
    {
        $this->ensureCanAccess($tagihan);

        $tagihan->load(['unit', 'user']);
        $isAdmin = auth()->user()->role === 'admin';

        return view('tagihan.show', compact('tagihan', 'isAdmin'));
    }

    /**
     * Form edit tagihan (khusus Admin).
     */
    public function edit(TagihanIuran $tagihan): View
    {
        $this->ensureAdmin();

        $tagihan->load(['unit', 'user']);

        return view('tagihan.edit', compact('tagihan'));
    }

    /**
     * Update data tagihan (khusus Admin).
     */
    public function update(UpdateTagihanIuranRequest $request, TagihanIuran $tagihan): RedirectResponse
    {
        $statusBaru = $request->validated('status');

        $tagihan->update([
            'periode' => $request->validated('periode'),
            'nominal' => $request->validated('nominal'),
            'status' => $statusBaru,
            'tanggal_bayar' => $statusBaru === 'lunas'
                ? ($tagihan->tanggal_bayar ?? now())
                : null,
        ]);

        return redirect()
            ->route('tagihan.index')
            ->with('success', 'Data tagihan berhasil diperbarui.');
    }

    /**
     * Hapus tagihan beserta file bukti bayar jika ada (khusus Admin).
     */
    public function destroy(TagihanIuran $tagihan): RedirectResponse
    {
        $this->ensureAdmin();

        if ($tagihan->bukti_bayar && Storage::disk('public')->exists($tagihan->bukti_bayar)) {
            Storage::disk('public')->delete($tagihan->bukti_bayar);
        }

        $tagihan->delete();

        return redirect()
            ->route('tagihan.index')
            ->with('success', 'Tagihan berhasil dihapus.');
    }

    /**
     * Upload bukti transfer pembayaran oleh Penghuni pemilik tagihan.
     */
    public function uploadBukti(UploadBuktiBayarRequest $request, TagihanIuran $tagihan): RedirectResponse
    {
        if ($tagihan->status === 'lunas') {
            return back()->with('error', 'Tagihan ini sudah lunas dan tidak dapat diubah.');
        }

        if ($tagihan->bukti_bayar && Storage::disk('public')->exists($tagihan->bukti_bayar)) {
            Storage::disk('public')->delete($tagihan->bukti_bayar);
        }

        $path = $request->file('bukti_bayar')->store('bukti-bayar', 'public');

        $tagihan->update([
            'bukti_bayar' => $path,
            'status' => 'menunggu_verifikasi',
        ]);

        return redirect()
            ->route('tagihan.show', $tagihan)
            ->with('success', 'Bukti transfer berhasil diunggah. Menunggu verifikasi Admin.');
    }

    /**
     * Verifikasi pembayaran menjadi Lunas (khusus Admin).
     */
    public function verifikasi(TagihanIuran $tagihan): RedirectResponse
    {
        $this->ensureAdmin();

        if ($tagihan->status === 'lunas') {
            return back()->with('info', 'Tagihan ini sudah berstatus Lunas.');
        }

        $tagihan->update([
            'status' => 'lunas',
            'tanggal_bayar' => now(),
        ]);

        return redirect()
            ->route('tagihan.show', $tagihan)
            ->with('success', 'Pembayaran berhasil diverifikasi. Status tagihan kini Lunas.');
    }

    /**
     * Tolak bukti bayar yang tidak valid dan kembalikan ke Belum Bayar (khusus Admin).
     */
    public function tolak(TagihanIuran $tagihan): RedirectResponse
    {
        $this->ensureAdmin();

        if ($tagihan->status !== 'menunggu_verifikasi') {
            return back()->with('error', 'Hanya tagihan berstatus Menunggu Verifikasi yang dapat ditolak.');
        }

        if ($tagihan->bukti_bayar && Storage::disk('public')->exists($tagihan->bukti_bayar)) {
            Storage::disk('public')->delete($tagihan->bukti_bayar);
        }

        $tagihan->update([
            'bukti_bayar' => null,
            'status' => 'belum_bayar',
            'tanggal_bayar' => null,
        ]);

        return redirect()
            ->route('tagihan.show', $tagihan)
            ->with('warning', 'Bukti bayar ditolak. Status dikembalikan ke Belum Bayar.');
    }

    /**
     * Cetak / unduh Kuitansi Pembayaran PDF (Admin & Penghuni pemilik, khusus status Lunas).
     */
    public function kuitansiPdf(Request $request, TagihanIuran $tagihan): Response|RedirectResponse
    {
        $this->ensureCanAccess($tagihan);

        if ($tagihan->status !== 'lunas') {
            return redirect()
                ->route('tagihan.show', $tagihan)
                ->with('error', 'Kuitansi hanya dapat dicetak untuk tagihan yang sudah Lunas.');
        }

        $tagihan->load(['unit', 'user']);

        $nomorKuitansi = 'KWT-'
            .$tagihan->created_at->format('Ym').'-'
            .str_pad((string) $tagihan->id, 4, '0', STR_PAD_LEFT);

        $pdf = Pdf::loadView('tagihan.pdf.kuitansi', [
            'tagihan' => $tagihan,
            'nomorKuitansi' => $nomorKuitansi,
            'dicetakPada' => now(),
        ])->setPaper('a5', 'landscape');

        $namaFile = 'kuitansi-'.Str::slug($tagihan->unit->nama_unit.'-'.$tagihan->periode).'.pdf';

        return $request->boolean('preview')
            ? $pdf->stream($namaFile)
            : $pdf->download($namaFile);
    }

    /**
     * Alias kompatibilitas dengan route lama / dashboard penghuni.
     */
    public function cetakPdf(Request $request, TagihanIuran $tagihan): Response|RedirectResponse
    {
        return $this->kuitansiPdf($request, $tagihan);
    }

    /**
     * Cetak / unduh Laporan Rekap Tagihan Bulanan PDF (khusus Admin).
     */
    public function laporanPdf(Request $request): Response
    {
        $this->ensureAdmin();

        $periode = $request->filled('periode') ? $request->string('periode')->toString() : null;
        $status = $request->filled('status') ? $request->string('status')->toString() : null;

        $tagihans = TagihanIuran::with(['unit', 'user'])
            ->when($periode, fn ($q) => $q->where('periode', $periode))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByDesc('periode')
            ->orderBy('unit_id')
            ->get();

        $totalNominal = $tagihans->sum('nominal');
        $totalLunas = $tagihans->where('status', 'lunas')->sum('nominal');
        $totalBelumLunas = $tagihans->where('status', '!=', 'lunas')->sum('nominal');

        $ringkasan = [
            'jumlah_tagihan' => $tagihans->count(),
            'jumlah_lunas' => $tagihans->where('status', 'lunas')->count(),
            'jumlah_menunggu' => $tagihans->where('status', 'menunggu_verifikasi')->count(),
            'jumlah_belum_bayar' => $tagihans->where('status', 'belum_bayar')->count(),
            'total_nominal' => $totalNominal,
            'total_lunas' => $totalLunas,
            'total_belum_lunas' => $totalBelumLunas,
            'persentase_lunas' => $totalNominal > 0 ? round(($totalLunas / $totalNominal) * 100, 1) : 0,
        ];

        $pdf = Pdf::loadView('tagihan.pdf.laporan', [
            'tagihans' => $tagihans,
            'periode' => $periode ?? 'Semua Periode',
            'statusFilter' => $status,
            'ringkasan' => $ringkasan,
            'dicetakOleh' => $request->user()->name,
            'dicetakPada' => now(),
        ])->setPaper('a4', 'portrait');

        $namaFile = 'laporan-tagihan-'.Str::slug($periode ?? 'semua-periode').'.pdf';

        return $request->boolean('preview')
            ? $pdf->stream($namaFile)
            : $pdf->download($namaFile);
    }

    /**
     * Pastikan user yang login adalah admin.
     */
    private function ensureAdmin(): void
    {
        abort_unless(auth()->user()?->role === 'admin', 403, 'Akses khusus Admin / Pengelola.');
    }

    /**
     * Pastikan user boleh mengakses tagihan (Admin atau pemilik tagihan).
     */
    private function ensureCanAccess(TagihanIuran $tagihan): void
    {
        $user = auth()->user();

        if ($user->role !== 'admin' && (int) $tagihan->user_id !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki akses ke tagihan ini.');
        }
    }
}