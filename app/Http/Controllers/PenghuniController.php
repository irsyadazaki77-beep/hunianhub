<?php

namespace App\Http\Controllers;

use App\Exports\PendudukNonpermanenExport;
use App\Models\PenyerahanRt;
use App\Models\RiwayatHunian;
use App\Models\Unit;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PenghuniController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('status_lapor_rt')->toString();
        $search = $request->string('q')->trim()->toString();
        $masaTinggal = $request->string('masa_tinggal')->toString();

        $penghunis = $this->filteredQuery($status, $search)->get();

        if (in_array($masaTinggal, ['segera', 'lewat'], true)) {
            $penghunis = $penghunis
                ->filter(fn (User $u) => $u->masaTinggalStatus() === $masaTinggal)
                ->values();
        }

        $availableUnits = Unit::where('status', 'kosong')->orderBy('nama_unit')->get();
        $allPenghunis = User::where('role', 'penghuni')->get();

        $summary = [
            'total' => $allPenghunis->count(),
            'tercatat' => $allPenghunis->where('status_lapor_rt', 'tercatat_rt')->count(),
            'menunggu' => $allPenghunis->where('status_lapor_rt', 'menunggu_verifikasi')->count(),
            'belum' => $allPenghunis->where('status_lapor_rt', 'belum_lapor')->count(),
        ];

        $overdueCount = $allPenghunis
            ->filter(fn (User $u) => $u->isOverdueLaporRt())
            ->count();

        $masaTinggalCounts = [
            'segera' => $allPenghunis->filter(fn (User $u) => $u->masaTinggalStatus() === 'segera')->count(),
            'lewat' => $allPenghunis->filter(fn (User $u) => $u->masaTinggalStatus() === 'lewat')->count(),
        ];

        $siapSetorCount = $allPenghunis
            ->filter(fn (User $u) => $u->status_lapor_rt === 'tercatat_rt' && is_null($u->penyerahan_rt_id))
            ->count();

        $riwayatPenyerahan = PenyerahanRt::with('creator')
            ->latest('tanggal_setor')
            ->latest('id')
            ->take(5)
            ->get();

        // Prioritas 3: Mini Dashboard Demografi Nonpermanen (untuk RT/RW & SDG 11)
        $patuhCount = $allPenghunis->filter(fn (User $u) => ! $u->isOverdueLaporRt())->count();
        $kepatuhanPct = $summary['total'] > 0 ? (int) round(($patuhCount / $summary['total']) * 100) : 100;

        $komposisi = [
            'mahasiswa' => 0,
            'pekerja' => 0,
            'lainnya' => 0,
        ];
        foreach ($allPenghunis as $u) {
            $key = strtolower(trim((string) $u->status_penghuni));
            if ($key === 'mahasiswa') {
                $komposisi['mahasiswa']++;
            } elseif ($key === 'pekerja') {
                $komposisi['pekerja']++;
            } else {
                $komposisi['lainnya']++;
            }
        }

        $topAsal = $allPenghunis
            ->filter(fn (User $u) => filled($u->asal_daerah))
            ->groupBy(fn (User $u) => trim((string) $u->asal_daerah))
            ->map(fn ($group, $asal) => ['asal' => $asal, 'total' => $group->count()])
            ->sortByDesc('total')
            ->take(3)
            ->values();

        $demografi = [
            'kepatuhan_pct' => $kepatuhanPct,
            'patuh_count' => $patuhCount,
            'komposisi' => $komposisi,
            'top_asal' => $topAsal,
        ];

        return view('admin.penghuni.index', compact(
            'penghunis',
            'summary',
            'status',
            'search',
            'masaTinggal',
            'masaTinggalCounts',
            'availableUnits',
            'overdueCount',
            'siapSetorCount',
            'riwayatPenyerahan',
            'demografi'
        ));
    }

    public function catatPenyerahanRt(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tanggal_setor' => ['required', 'date'],
            'tujuan_rt' => ['required', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'tanggal_setor.required' => 'Tanggal penyerahan wajib diisi.',
            'tujuan_rt.required' => 'Tujuan RT/RW wajib diisi.',
        ]);

        $batch = DB::transaction(function () use ($validated, $request) {
            $readyUsers = User::where('role', 'penghuni')
                ->where('status_lapor_rt', 'tercatat_rt')
                ->whereNull('penyerahan_rt_id')
                ->lockForUpdate()
                ->get();

            if ($readyUsers->isEmpty()) {
                return null;
            }

            $tgl = \Illuminate\Support\Carbon::parse($validated['tanggal_setor']);
            $prefixCode = 'RT';
            if (preg_match('/RT\s*0?(\d+)/i', $validated['tujuan_rt'], $matches)) {
                $prefixCode = 'RT'.str_pad($matches[1], 2, '0', STR_PAD_LEFT);
            }

            $basePrefix = sprintf('%s/%s/%s/', $prefixCode, $tgl->format('Y'), $tgl->format('m'));
            $countInMonth = PenyerahanRt::where('nomor_surat', 'like', $basePrefix.'%')->count() + 1;
            $nomorSurat = $basePrefix.str_pad((string) $countInMonth, 3, '0', STR_PAD_LEFT);

            while (PenyerahanRt::where('nomor_surat', $nomorSurat)->exists()) {
                $countInMonth++;
                $nomorSurat = $basePrefix.str_pad((string) $countInMonth, 3, '0', STR_PAD_LEFT);
            }

            $penyerahan = PenyerahanRt::create([
                'nomor_surat' => $nomorSurat,
                'tanggal_setor' => $validated['tanggal_setor'],
                'tujuan_rt' => $validated['tujuan_rt'],
                'jumlah_penghuni' => $readyUsers->count(),
                'catatan' => $validated['catatan'] ?? null,
                'created_by' => $request->user()?->id,
            ]);

            User::whereIn('id', $readyUsers->pluck('id'))
                ->update(['penyerahan_rt_id' => $penyerahan->id]);

            return $penyerahan;
        });

        if (! $batch) {
            return back()->with('warning', 'Tidak ada penghuni berstatus Tercatat RT baru yang siap disetor ke RT/RW.');
        }

        return back()->with('success', "Penyerahan {$batch->jumlah_penghuni} data penghuni berhasil dicatat ({$batch->nomor_surat}).");
    }

    public function verifikasiRt(User $user): RedirectResponse
    {
        abort_if($user->role !== 'penghuni', 404);

        if (empty($user->nik) || empty($user->asal_daerah)) {
            return back()->with('error', 'Penghuni belum melengkapi NIK dan Asal Daerah.');
        }

        $user->update(['status_lapor_rt' => 'tercatat_rt']);

        return back()->with('success', "{$user->name} ditandai sudah tercatat di laporan RT/RW.");
    }

    public function batalVerifikasiRt(User $user): RedirectResponse
    {
        abort_if($user->role !== 'penghuni', 404);

        $newStatus = (! empty($user->nik) && ! empty($user->asal_daerah))
            ? 'menunggu_verifikasi'
            : 'belum_lapor';

        $user->update([
            'status_lapor_rt' => $newStatus,
            'penyerahan_rt_id' => null,
        ]);

        return back()->with('success', "Status verifikasi RT/RW {$user->name} berhasil dibatalkan.");
    }

    public function assignUnit(Request $request, User $user): RedirectResponse
    {
        abort_if($user->role !== 'penghuni', 404);

        $validated = $request->validate([
            'unit_id' => [
                'required',
                Rule::exists('units', 'id')->where('status', 'kosong'),
            ],
            'tanggal_masuk' => ['nullable', 'date'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'unit_id.required' => 'Pilih unit tujuan terlebih dahulu.',
            'unit_id.exists' => 'Unit tujuan sudah terisi atau tidak tersedia.',
        ]);

        $tanggal = $validated['tanggal_masuk'] ?? now()->toDateString();

        DB::transaction(function () use ($user, $validated, $tanggal) {
            $newUnit = Unit::query()->lockForUpdate()->findOrFail($validated['unit_id']);
            abort_if($newUnit->status !== 'kosong', 422, 'Unit tujuan sudah terisi.');

            $oldUnitId = $user->unit_id;
            if ($oldUnitId && $oldUnitId !== $newUnit->id) {
                RiwayatHunian::where('user_id', $user->id)
                    ->where('unit_id', $oldUnitId)
                    ->where('status', 'aktif')
                    ->update([
                        'status' => 'pindah',
                        'tanggal_keluar' => $tanggal,
                        'catatan' => $validated['catatan'] ?? "Pindah ke {$newUnit->nama_unit}",
                    ]);

                $oldUnit = Unit::query()->lockForUpdate()->find($oldUnitId);
                if ($oldUnit && ! User::where('unit_id', $oldUnitId)->where('id', '!=', $user->id)->exists()) {
                    $oldUnit->update(['status' => 'kosong']);
                }
            }

            $newUnit->update(['status' => 'terisi']);
            $user->update([
                'unit_id' => $newUnit->id,
                'tanggal_masuk' => $user->tanggal_masuk ?? $tanggal,
            ]);

            RiwayatHunian::create([
                'unit_id' => $newUnit->id,
                'user_id' => $user->id,
                'tanggal_masuk' => $tanggal,
                'status' => 'aktif',
                'catatan' => $validated['catatan'] ?? ($oldUnitId ? 'Pindah unit oleh admin' : 'Penempatan unit oleh admin'),
            ]);
        });

        return back()->with('success', "Unit {$user->name} berhasil diperbarui.");
    }

    public function checkout(Request $request, User $user): RedirectResponse
    {
        abort_if($user->role !== 'penghuni', 404);

        if (! $user->unit_id) {
            return back()->with('error', "{$user->name} saat ini tidak menempati unit manapun.");
        }

        $validated = $request->validate([
            'tanggal_keluar' => ['nullable', 'date'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $tanggalKeluar = $validated['tanggal_keluar'] ?? now()->toDateString();

        DB::transaction(function () use ($user, $validated, $tanggalKeluar) {
            $oldUnitId = $user->unit_id;

            $updated = RiwayatHunian::where('user_id', $user->id)
                ->where('unit_id', $oldUnitId)
                ->where('status', 'aktif')
                ->update([
                    'status' => 'keluar',
                    'tanggal_keluar' => $tanggalKeluar,
                    'catatan' => $validated['catatan'] ?? 'Check-out oleh admin',
                ]);

            if ($updated === 0) {
                RiwayatHunian::create([
                    'unit_id' => $oldUnitId,
                    'user_id' => $user->id,
                    'tanggal_masuk' => $user->tanggal_masuk?->toDateString() ?? $tanggalKeluar,
                    'tanggal_keluar' => $tanggalKeluar,
                    'status' => 'keluar',
                    'catatan' => $validated['catatan'] ?? 'Check-out oleh admin',
                ]);
            }

            $user->update(['unit_id' => null]);

            $unit = Unit::query()->lockForUpdate()->find($oldUnitId);
            if ($unit && ! User::where('unit_id', $oldUnitId)->exists()) {
                $unit->update(['status' => 'kosong']);
            }
        });

        return back()->with('success', "{$user->name} berhasil di-checkout dan status unit diperbarui.");
    }

    public function cetakRekapPdf(Request $request): Response
    {
        $status = $request->string('status_lapor_rt')->toString();
        $search = $request->string('q')->trim()->toString();

        $penghunis = $this->filteredQuery($status, $search)->get();

        $pdf = Pdf::loadView('admin.penghuni.pdf', compact('penghunis', 'status'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('rekap-penduduk-nonpermanen-rtrw.pdf');
    }

    public function cetakSuratLapor(User $user): Response|RedirectResponse
    {
        abort_if($user->role !== 'penghuni', 404);

        if ($user->status_lapor_rt !== 'tercatat_rt') {
            return back()->with('error', "Surat bukti lapor diri hanya dapat dicetak untuk penghuni yang sudah tercatat di RT/RW.");
        }

        return $this->buildSuratLaporPdf($user);
    }

    public function cetakSuratLaporSaya(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        abort_if(! $user || $user->role !== 'penghuni', 403);

        if ($user->status_lapor_rt !== 'tercatat_rt') {
            return back()->with('warning', 'Surat bukti lapor diri baru tersedia setelah data Anda diverifikasi pengelola.');
        }

        return $this->buildSuratLaporPdf($user);
    }

    public function verifikasiPublik(string $kode): Response
    {
        $cleanKode = trim($kode);
        $user = strlen($cleanKode) >= 16
            ? User::with(['unit', 'penyerahanRt'])
                ->where('role', 'penghuni')
                ->where('kode_verifikasi_lapor', $cleanKode)
                ->first()
            : null;

        if (! $user) {
            return response()->view('public.verifikasi_lapor', [
                'valid' => false,
                'user' => null,
            ], 404);
        }

        return response()->view('public.verifikasi_lapor', [
            'valid' => true,
            'user' => $user,
        ]);
    }

    private function buildSuratLaporPdf(User $user): Response
    {
        $user->load(['unit', 'penyerahanRt']);
        $kode = $user->ensureKodeVerifikasiLapor();
        $qrUrl = route('lapor.verifikasi', $kode);
        $shortCode = 'HH-'.strtoupper(substr($kode, 0, 8));
        $qrDataUri = $this->fetchQrDataUri($qrUrl);

        $pdf = Pdf::loadView('admin.penghuni.surat_lapor_pdf', compact('user', 'qrUrl', 'shortCode', 'qrDataUri'))
            ->setPaper('a4', 'portrait');

        $slug = \Illuminate\Support\Str::slug($user->name) ?: 'penghuni-'.$user->id;

        return $pdf->download("bukti-lapor-rt-{$slug}.pdf");
    }

    private function fetchQrDataUri(string $url): ?string
    {
        if (app()->environment('testing')) {
            return null;
        }

        $cachePath = 'qr/'.sha1($url).'.png';

        try {
            if (Storage::disk('local')->exists($cachePath)) {
                return 'data:image/png;base64,'.base64_encode(Storage::disk('local')->get($cachePath));
            }

            $response = Http::timeout(4)->get('https://api.qrserver.com/v1/create-qr-code/', [
                'size' => '180x180',
                'margin' => 1,
                'data' => $url,
            ]);

            if ($response->successful() && str_starts_with((string) $response->header('Content-Type'), 'image/')) {
                $png = $response->body();
                Storage::disk('local')->put($cachePath, $png);

                return 'data:image/png;base64,'.base64_encode($png);
            }
        } catch (\Throwable) {
            // Fallback ke URL & kode verifikasi teks bila layanan QR sedang tidak terjangkau
        }

        return null;
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $status = $request->string('status_lapor_rt')->toString();
        $search = $request->string('q')->trim()->toString();

        $penghunis = $this->filteredQuery($status, $search)->get();

        return Excel::download(
            new PendudukNonpermanenExport($penghunis),
            'rekap-penduduk-nonpermanen-rtrw.xlsx'
        );
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $status = $request->string('status_lapor_rt')->toString();
        $search = $request->string('q')->trim()->toString();

        $penghunis = $this->filteredQuery($status, $search)->get();

        return response()->streamDownload(function () use ($penghunis) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM + sep=; agar Excel (semua locale termasuk Indonesia) memisah kolom otomatis
            fwrite($handle, "\xEF\xBB\xBFsep=;\r\n");

            fputcsv($handle, [
                'No',
                'Nama Lengkap',
                'Email',
                'No. HP',
                'Unit / Kamar',
                'NIK',
                'Asal Daerah',
                'Status Penghuni',
                'Kontak Darurat',
                'Tanggal Masuk',
                'Estimasi Selesai',
                'Status Lapor RT/RW',
            ], ';');

            foreach ($penghunis as $i => $p) {
                fputcsv($handle, [
                    $i + 1,
                    $this->csvSafe($p->name),
                    $this->csvSafe($p->email),
                    $this->csvSafe($p->no_hp ?? '-'),
                    $this->csvSafe($p->unit->nama_unit ?? '-'),
                    $p->nik ? "'".$p->nik : '-',
                    $this->csvSafe($p->asal_daerah ?? '-'),
                    $this->csvSafe($p->status_penghuni ? ucfirst($p->status_penghuni) : '-'),
                    $this->csvSafe($p->kontak_darurat ?? '-'),
                    $p->tanggal_masuk?->format('Y-m-d') ?? '-',
                    $p->estimasi_selesai?->format('Y-m-d') ?? '-',
                    strtoupper(str_replace('_', ' ', $p->status_lapor_rt)),
                ], ';');
            }

            fclose($handle);
        }, 'rekap-penduduk-nonpermanen-rtrw.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function csvSafe(string $value): string
    {
        if ($value === '-') {
            return $value;
        }

        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    private function filteredQuery(string $status, string $search)
    {
        return User::with(['unit', 'riwayatHunians.unit', 'penyerahanRt'])
            ->where('role', 'penghuni')
            ->when(
                in_array($status, ['tercatat_rt', 'menunggu_verifikasi', 'belum_lapor'], true),
                fn ($q) => $q->where('status_lapor_rt', $status)
            )
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%")
                        ->orWhere('asal_daerah', 'like', "%{$search}%")
                        ->orWhereHas('unit', fn ($u) => $u->where('nama_unit', 'like', "%{$search}%"));
                });
            })
            ->orderBy('name');
    }
}
