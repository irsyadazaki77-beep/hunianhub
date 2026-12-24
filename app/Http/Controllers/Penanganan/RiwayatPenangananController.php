<?php

namespace App\Http\Controllers\Penanganan;

use App\Exports\RiwayatPenangananExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRiwayatPenangananRequest;
use App\Http\Requests\UpdateRiwayatPenangananRequest;
use App\Models\RiwayatPenanganan;
use App\Models\TiketLaporan;
use App\Models\Unit;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Yajra\DataTables\Facades\DataTables;

class RiwayatPenangananController extends Controller
{
    public function index(): View
    {
        $units = auth()->user()->role === 'admin'
            ? Unit::query()->orderBy('nama_unit')->get()
            : collect();

        return view('penanganan.riwayat.index', compact('units'));
    }

    public function data(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = RiwayatPenanganan::query()
            ->with(['tiketLaporan.unit', 'admin'])
            ->select('riwayat_penanganans.*')
            ->when($user->role !== 'admin', function ($q) use ($user) {
                $q->whereHas('tiketLaporan', fn ($t) => $t->where('user_id', $user->id));
            })
            ->when($request->filled('status_update'), fn ($q) => $q->where('riwayat_penanganans.status_update', $request->string('status_update')))
            ->when($request->filled('unit_id'), function ($q) use ($request) {
                $unitId = $request->integer('unit_id');
                $q->whereHas('tiketLaporan', fn ($t) => $t->where('unit_id', $unitId));
            })
            ->when($request->filled('tanggal_mulai'), fn ($q) => $q->whereDate('riwayat_penanganans.created_at', '>=', $request->string('tanggal_mulai')))
            ->when($request->filled('tanggal_selesai'), fn ($q) => $q->whereDate('riwayat_penanganans.created_at', '<=', $request->string('tanggal_selesai')));

        return DataTables::eloquent($query)
            ->addIndexColumn()
            ->addColumn('tiket_judul', function (RiwayatPenanganan $riwayat) {
                $tiket = $riwayat->tiketLaporan;
                if (! $tiket) {
                    return '-';
                }

                $url = route('penanganan.tiket.show', $tiket);

                return '<a href="'.$url.'" class="fw-semibold text-decoration-none">'.e($tiket->judul).'</a>';
            })
            ->filterColumn('tiket_judul', function ($q, string $keyword) {
                $q->whereHas('tiketLaporan', fn ($t) => $t->where('judul', 'like', "%{$keyword}%"));
            })
            ->orderColumn('tiket_judul', function ($q, string $order) {
                $q->orderBy(
                    TiketLaporan::select('judul')->whereColumn('tiket_laporans.id', 'riwayat_penanganans.tiket_laporan_id')->limit(1),
                    $order
                );
            })
            ->addColumn('unit_nama', fn (RiwayatPenanganan $riwayat) => e($riwayat->tiketLaporan?->unit?->nama_unit ?? '-'))
            ->filterColumn('unit_nama', function ($q, string $keyword) {
                $q->whereHas('tiketLaporan.unit', fn ($u) => $u->where('nama_unit', 'like', "%{$keyword}%"));
            })
            ->orderColumn('unit_nama', function ($q, string $order) {
                $q->orderBy(
                    Unit::select('units.nama_unit')
                        ->join('tiket_laporans', 'tiket_laporans.unit_id', '=', 'units.id')
                        ->whereColumn('tiket_laporans.id', 'riwayat_penanganans.tiket_laporan_id')
                        ->limit(1),
                    $order
                );
            })
            ->addColumn('admin_nama', fn (RiwayatPenanganan $riwayat) => e($riwayat->admin?->name ?? '-'))
            ->filterColumn('admin_nama', function ($q, string $keyword) {
                $q->whereHas('admin', fn ($a) => $a->where('name', 'like', "%{$keyword}%"));
            })
            ->orderColumn('admin_nama', function ($q, string $order) {
                $q->orderBy(
                    User::select('name')->whereColumn('users.id', 'riwayat_penanganans.admin_id')->limit(1),
                    $order
                );
            })
            ->editColumn('status_update', fn (RiwayatPenanganan $riwayat) => $this->badgeStatus($riwayat->status_update))
            ->editColumn('catatan', fn (RiwayatPenanganan $riwayat) => e(Str::limit($riwayat->catatan, 65)))
            ->editColumn('created_at', fn (RiwayatPenanganan $riwayat) => $riwayat->created_at?->format('d M Y H:i') ?? '-')
            ->addColumn('aksi', function (RiwayatPenanganan $riwayat) use ($user) {
                $showUrl = route('penanganan.riwayat.show', $riwayat);
                $buttons = '<div class="btn-group btn-group-sm" role="group">';
                $buttons .= '<a href="'.$showUrl.'" class="btn btn-outline-info" title="Detail"><i class="bi bi-eye"></i></a>';

                if ($user->role === 'admin') {
                    $editUrl = route('penanganan.riwayat.edit', $riwayat);
                    $deleteUrl = route('penanganan.riwayat.destroy', $riwayat);
                    $buttons .= '<a href="'.$editUrl.'" class="btn btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a>';
                    $buttons .= '<form action="'.$deleteUrl.'" method="POST" class="d-inline form-confirm" data-title="Hapus Riwayat?" data-text="Catatan riwayat penanganan ini akan dihapus permanen." data-confirm-text="Ya, Hapus">'
                        .csrf_field()
                        .method_field('DELETE')
                        .'<button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus"><i class="bi bi-trash"></i></button>'
                        .'</form>';
                }

                $buttons .= '</div>';

                return $buttons;
            })
            ->rawColumns(['tiket_judul', 'status_update', 'aksi'])
            ->toJson();
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $this->ensureAdmin($request);

        $filters = $request->only(['status_update', 'unit_id', 'tanggal_mulai', 'tanggal_selesai']);

        return Excel::download(
            new RiwayatPenangananExport($filters),
            'riwayat-penanganan.xlsx'
        );
    }

    public function exportPdf(Request $request): Response
    {
        $this->ensureAdmin($request);

        $filters = $request->only(['status_update', 'unit_id', 'tanggal_mulai', 'tanggal_selesai']);
        $statusUpdate = $filters['status_update'] ?? null;
        $unitId = $filters['unit_id'] ?? null;
        $tanggalMulai = $filters['tanggal_mulai'] ?? null;
        $tanggalSelesai = $filters['tanggal_selesai'] ?? null;

        $riwayats = RiwayatPenanganan::query()
            ->with(['tiketLaporan.unit', 'admin'])
            ->when(filled($statusUpdate), fn ($q) => $q->where('status_update', $statusUpdate))
            ->when(filled($unitId), function ($q) use ($unitId) {
                $q->whereHas('tiketLaporan', fn ($t) => $t->where('unit_id', (int) $unitId));
            })
            ->when(filled($tanggalMulai), fn ($q) => $q->whereDate('created_at', '>=', $tanggalMulai))
            ->when(filled($tanggalSelesai), fn ($q) => $q->whereDate('created_at', '<=', $tanggalSelesai))
            ->latest('id')
            ->get();

        $unitNama = filled($unitId) ? Unit::query()->whereKey((int) $unitId)->value('nama_unit') : null;

        return Pdf::loadView('penanganan.riwayat.export_pdf', compact('riwayats', 'filters', 'unitNama'))
            ->setPaper('a4', 'landscape')
            ->download('riwayat-penanganan.pdf');
    }

    public function create(Request $request): View
    {
        $this->ensureAdmin($request);

        $tikets = TiketLaporan::query()
            ->with('unit')
            ->latest()
            ->get();

        $selectedTiketId = $request->integer('tiket_id') ?: null;

        return view('penanganan.riwayat.create', compact('tikets', 'selectedTiketId'));
    }

    public function store(StoreRiwayatPenangananRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $fotoPath = null;
        if ($request->hasFile('foto_hasil')) {
            $fotoPath = $request->file('foto_hasil')->store('penanganan', 'public');
        }

        $riwayat = DB::transaction(function () use ($validated, $fotoPath, $request) {
            $item = RiwayatPenanganan::create([
                'tiket_laporan_id' => $validated['tiket_laporan_id'],
                'admin_id' => $request->user()->id,
                'status_update' => $validated['status_update'],
                'catatan' => $validated['catatan'],
                'foto_hasil' => $fotoPath,
            ]);

            TiketLaporan::query()
                ->whereKey($validated['tiket_laporan_id'])
                ->update(['status' => $validated['status_update']]);

            return $item;
        });

        return redirect()
            ->route('penanganan.riwayat.show', $riwayat)
            ->with('success', 'Riwayat penanganan berhasil ditambahkan dan status tiket diperbarui.');
    }

    public function show(Request $request, RiwayatPenanganan $riwayat): View
    {
        $user = $request->user();
        $riwayat->load(['tiketLaporan.user', 'tiketLaporan.unit', 'admin']);

        abort_if(
            $user->role !== 'admin' && $riwayat->tiketLaporan?->user_id !== $user->id,
            403,
            'Anda tidak memiliki akses ke riwayat ini.'
        );

        return view('penanganan.riwayat.show', compact('riwayat'));
    }

    public function edit(Request $request, RiwayatPenanganan $riwayat): View
    {
        $this->ensureAdmin($request);

        $tikets = TiketLaporan::query()
            ->with('unit')
            ->latest()
            ->get();

        return view('penanganan.riwayat.edit', compact('riwayat', 'tikets'));
    }

    public function update(UpdateRiwayatPenangananRequest $request, RiwayatPenanganan $riwayat): RedirectResponse
    {
        $validated = $request->validated();

        $fotoPath = $riwayat->foto_hasil;

        if ($request->boolean('hapus_foto') && $fotoPath) {
            Storage::disk('public')->delete($fotoPath);
            $fotoPath = null;
        }

        if ($request->hasFile('foto_hasil')) {
            if ($fotoPath) {
                Storage::disk('public')->delete($fotoPath);
            }
            $fotoPath = $request->file('foto_hasil')->store('penanganan', 'public');
        }

        DB::transaction(function () use ($riwayat, $validated, $fotoPath) {
            $riwayat->update([
                'tiket_laporan_id' => $validated['tiket_laporan_id'],
                'status_update' => $validated['status_update'],
                'catatan' => $validated['catatan'],
                'foto_hasil' => $fotoPath,
            ]);

            // Sinkronkan status tiket jika ini adalah catatan terbaru untuk tiket tersebut
            $latestId = RiwayatPenanganan::query()
                ->where('tiket_laporan_id', $validated['tiket_laporan_id'])
                ->latest('id')
                ->value('id');

            if ($latestId === $riwayat->id) {
                TiketLaporan::query()
                    ->whereKey($validated['tiket_laporan_id'])
                    ->update(['status' => $validated['status_update']]);
            }
        });

        return redirect()
            ->route('penanganan.riwayat.show', $riwayat)
            ->with('success', 'Riwayat penanganan berhasil diperbarui.');
    }

    public function destroy(Request $request, RiwayatPenanganan $riwayat): RedirectResponse
    {
        $this->ensureAdmin($request);

        $tiketId = $riwayat->tiket_laporan_id;

        if ($riwayat->foto_hasil) {
            Storage::disk('public')->delete($riwayat->foto_hasil);
        }

        DB::transaction(function () use ($riwayat, $tiketId) {
            $riwayat->delete();

            $latestStatus = RiwayatPenanganan::query()
                ->where('tiket_laporan_id', $tiketId)
                ->latest('id')
                ->value('status_update') ?? 'pending';

            TiketLaporan::query()
                ->whereKey($tiketId)
                ->update(['status' => $latestStatus]);
        });

        return redirect()
            ->route('penanganan.riwayat.index')
            ->with('success', 'Riwayat penanganan berhasil dihapus dan status tiket disinkronkan.');
    }

    private function ensureAdmin(Request $request): void
    {
        abort_if($request->user()?->role !== 'admin', 403, 'Hanya Admin / Pengelola yang dapat mengakses halaman ini.');
    }

    private function badgeStatus(string $status): string
    {
        return match ($status) {
            'pending' => '<span class="status-pill status-pill-warning text-nowrap"><span class="dot"></span>Pending</span>',
            'proses' => '<span class="status-pill status-pill-info text-nowrap"><span class="dot"></span>Diproses</span>',
            'selesai' => '<span class="status-pill status-pill-success text-nowrap"><span class="dot"></span>Selesai</span>',
            default => '<span class="badge bg-secondary">'.e($status).'</span>',
        };
    }
}
