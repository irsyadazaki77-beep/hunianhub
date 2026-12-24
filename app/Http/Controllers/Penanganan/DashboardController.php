<?php

namespace App\Http\Controllers\Penanganan;

use App\Exports\TiketTrackingExport;
use App\Http\Controllers\Controller;
use App\Models\RiwayatPenanganan;
use App\Models\TagihanIuran;
use App\Models\TiketLaporan;
use App\Models\Unit;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Yajra\DataTables\Facades\DataTables;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $baseQuery = TiketLaporan::query()
            ->when($user->role !== 'admin', fn ($q) => $q->where('user_id', $user->id));

        $total = (clone $baseQuery)->count();
        $selesai = (clone $baseQuery)->where('status', 'selesai')->count();

        $stats = [
            'total' => $total,
            'pending' => (clone $baseQuery)->where('status', 'pending')->count(),
            'proses' => (clone $baseQuery)->where('status', 'proses')->count(),
            'selesai' => $selesai,
            'bulan_ini' => (clone $baseQuery)
                ->whereYear('created_at', now()->year)
                ->whereMonth('created_at', now()->month)
                ->count(),
            'terlambat' => (clone $baseQuery)
                ->whereIn('status', ['pending', 'proses'])
                ->where('created_at', '<=', now()->subDays(3))
                ->count(),
            'persentase_selesai' => $total > 0 ? (int) round(($selesai / $total) * 100) : 0,
        ];

        $rataRataWaktu = $this->hitungRataRataWaktuSelesai($user->role === 'admin' ? null : $user->id);

        $tiketTerbaru = (clone $baseQuery)
            ->with(['user', 'unit'])
            ->withCount('riwayatPenanganans')
            ->latest()
            ->limit(5)
            ->get();

        $units = $user->role === 'admin'
            ? Unit::query()->orderBy('nama_unit')->get()
            : collect();

        $kategoriCounts = (clone $baseQuery)
            ->selectRaw('kategori, count(*) as total')
            ->groupBy('kategori')
            ->pluck('total', 'kategori');

        $chartKategori = [
            'labels' => ['Air', 'Listrik', 'Wi-Fi', 'Kebersihan', 'Lainnya'],
            'values' => [
                (int) ($kategoriCounts['air'] ?? 0),
                (int) ($kategoriCounts['listrik'] ?? 0),
                (int) ($kategoriCounts['wifi'] ?? 0),
                (int) ($kategoriCounts['kebersihan'] ?? 0),
                (int) ($kategoriCounts['lainnya'] ?? 0),
            ],
        ];

        $chartStatus = [
            'labels' => ['Pending', 'Diproses', 'Selesai'],
            'values' => [
                $stats['pending'],
                $stats['proses'],
                $stats['selesai'],
            ],
        ];

        if ($user->role === 'admin') {
            $ringkasanHunian = [
                'unit_terisi' => Unit::where('status', 'terisi')->count(),
                'unit_kosong' => Unit::where('status', 'kosong')->count(),
                'tagihan_menunggu' => TagihanIuran::where('status', 'menunggu_verifikasi')->count(),
                'tagihan_belum' => TagihanIuran::where('status', 'belum_bayar')->count(),
            ];
        } else {
            $ringkasanHunian = [
                'unit' => $user->unit,
                'tagihan_belum' => TagihanIuran::where('user_id', $user->id)
                    ->where('status', '!=', 'lunas')
                    ->count(),
            ];
        }

        return view('penanganan.dashboard', compact(
            'stats',
            'rataRataWaktu',
            'tiketTerbaru',
            'units',
            'chartKategori',
            'chartStatus',
            'ringkasanHunian'
        ));
    }

    public function chartData(Request $request): JsonResponse
    {
        $user = $request->user();
        $days = in_array($request->integer('days'), [7, 14, 30], true) ? $request->integer('days') : 14;
        $startDate = now()->subDays($days - 1)->startOfDay();

        $baseQuery = TiketLaporan::query()
            ->when($user->role !== 'admin', fn ($q) => $q->where('user_id', $user->id));

        $masukPerHari = (clone $baseQuery)
            ->where('created_at', '>=', $startDate)
            ->get(['created_at'])
            ->groupBy(fn (TiketLaporan $t) => $t->created_at?->toDateString())
            ->map->count();

        $selesaiPerHari = (clone $baseQuery)
            ->where('status', 'selesai')
            ->where('updated_at', '>=', $startDate)
            ->get(['updated_at'])
            ->groupBy(fn (TiketLaporan $t) => $t->updated_at?->toDateString())
            ->map->count();

        $labels = [];
        $masuk = [];
        $selesai = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $key = $date->toDateString();
            $labels[] = $date->format('d M');
            $masuk[] = (int) ($masukPerHari[$key] ?? 0);
            $selesai[] = (int) ($selesaiPerHari[$key] ?? 0);
        }

        return response()->json([
            'days' => $days,
            'labels' => $labels,
            'masuk' => $masuk,
            'selesai' => $selesai,
        ]);
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        abort_if($request->user()?->role !== 'admin', 403, 'Hanya Admin / Pengelola yang dapat mengunduh laporan ini.');

        $filters = $request->only(['status', 'kategori', 'unit_id', 'tanggal_mulai', 'tanggal_selesai']);

        return Excel::download(
            new TiketTrackingExport($filters),
            'daftar-tiket-tracking.xlsx'
        );
    }

    public function exportPdf(Request $request): Response
    {
        abort_if($request->user()?->role !== 'admin', 403, 'Hanya Admin / Pengelola yang dapat mengunduh laporan ini.');

        $filters = $request->only(['status', 'kategori', 'unit_id', 'tanggal_mulai', 'tanggal_selesai']);
        $status = $filters['status'] ?? null;
        $kategori = $filters['kategori'] ?? null;
        $unitId = $filters['unit_id'] ?? null;
        $tanggalMulai = $filters['tanggal_mulai'] ?? null;
        $tanggalSelesai = $filters['tanggal_selesai'] ?? null;

        $tikets = TiketLaporan::query()
            ->with(['user', 'unit'])
            ->withCount('riwayatPenanganans')
            ->when(filled($status), fn ($q) => $q->where('status', $status))
            ->when(filled($kategori), fn ($q) => $q->where('kategori', $kategori))
            ->when(filled($unitId), fn ($q) => $q->where('unit_id', (int) $unitId))
            ->when(filled($tanggalMulai), fn ($q) => $q->whereDate('created_at', '>=', $tanggalMulai))
            ->when(filled($tanggalSelesai), fn ($q) => $q->whereDate('created_at', '<=', $tanggalSelesai))
            ->latest('id')
            ->get();

        $unitNama = filled($unitId) ? Unit::query()->whereKey((int) $unitId)->value('nama_unit') : null;

        return Pdf::loadView('penanganan.tiket.export_list_pdf', compact('tikets', 'filters', 'unitNama'))
            ->setPaper('a4', 'landscape')
            ->download('daftar-tiket-tracking.pdf');
    }

    public function tiketData(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = TiketLaporan::query()
            ->with(['user', 'unit'])
            ->withCount('riwayatPenanganans')
            ->select('tiket_laporans.*')
            ->when($user->role !== 'admin', fn ($q) => $q->where('user_id', $user->id))
            ->when($request->filled('status'), fn ($q) => $q->where('tiket_laporans.status', $request->string('status')))
            ->when($request->filled('kategori'), fn ($q) => $q->where('tiket_laporans.kategori', $request->string('kategori')))
            ->when($request->filled('unit_id'), fn ($q) => $q->where('tiket_laporans.unit_id', $request->integer('unit_id')))
            ->when($request->filled('tanggal_mulai'), fn ($q) => $q->whereDate('tiket_laporans.created_at', '>=', $request->string('tanggal_mulai')))
            ->when($request->filled('tanggal_selesai'), fn ($q) => $q->whereDate('tiket_laporans.created_at', '<=', $request->string('tanggal_selesai')));

        return DataTables::eloquent($query)
            ->addIndexColumn()
            ->addColumn('pelapor', fn (TiketLaporan $tiket) => e($tiket->user?->name ?? '-'))
            ->filterColumn('pelapor', function ($q, string $keyword) {
                $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$keyword}%"));
            })
            ->orderColumn('pelapor', function ($q, string $order) {
                $q->orderBy(
                    User::select('name')->whereColumn('users.id', 'tiket_laporans.user_id')->limit(1),
                    $order
                );
            })
            ->addColumn('unit_nama', fn (TiketLaporan $tiket) => e($tiket->unit?->nama_unit ?? '-'))
            ->filterColumn('unit_nama', function ($q, string $keyword) {
                $q->whereHas('unit', fn ($u) => $u->where('nama_unit', 'like', "%{$keyword}%"));
            })
            ->orderColumn('unit_nama', function ($q, string $order) {
                $q->orderBy(
                    Unit::select('nama_unit')->whereColumn('units.id', 'tiket_laporans.unit_id')->limit(1),
                    $order
                );
            })
            ->editColumn('kategori', fn (TiketLaporan $tiket) => '<span class="badge bg-secondary-subtle text-secondary-emphasis text-uppercase">'.e($tiket->kategori).'</span>')
            ->editColumn('status', function (TiketLaporan $tiket) {
                $html = $this->badgeStatus($tiket->status);

                if ($tiket->status !== 'selesai' && $tiket->created_at?->lte(now()->subDays(3))) {
                    $html .= ' <span class="status-pill status-pill-danger text-nowrap mt-1"><span class="dot"></span>Terlambat</span>';
                }

                return $html;
            })
            ->editColumn('created_at', fn (TiketLaporan $tiket) => $tiket->created_at?->format('d M Y H:i') ?? '-')
            ->addColumn('aksi', function (TiketLaporan $tiket) use ($user) {
                $detailUrl = route('penanganan.tiket.show', $tiket);
                $label = $user->role === 'admin' ? 'Tracking &amp; Proses' : 'Lihat Progres';

                return '<a href="'.$detailUrl.'" class="btn btn-sm btn-outline-primary text-nowrap"><i class="bi bi-eye me-1"></i>'.$label.'</a>';
            })
            ->rawColumns(['kategori', 'status', 'aksi'])
            ->toJson();
    }

    private function hitungRataRataWaktuSelesai(?int $userId): string
    {
        $tiketSelesai = TiketLaporan::query()
            ->where('status', 'selesai')
            ->when($userId !== null, fn ($q) => $q->where('user_id', $userId))
            ->with(['riwayatPenanganans' => fn ($q) => $q->where('status_update', 'selesai')->latest()])
            ->get();

        if ($tiketSelesai->isEmpty()) {
            return 'Belum ada';
        }

        $totalMenit = 0;
        $jumlah = 0;

        foreach ($tiketSelesai as $tiket) {
            /** @var RiwayatPenanganan|null $riwayatSelesai */
            $riwayatSelesai = $tiket->riwayatPenanganans->first();
            $waktuSelesai = $riwayatSelesai?->created_at ?? $tiket->updated_at;

            if ($tiket->created_at && $waktuSelesai) {
                $totalMenit += max(0, $tiket->created_at->diffInMinutes($waktuSelesai));
                $jumlah++;
            }
        }

        if ($jumlah === 0) {
            return 'Belum ada';
        }

        $rataMenit = (int) round($totalMenit / $jumlah);
        if ($rataMenit < 60) {
            return $rataMenit.' menit';
        }

        $jam = intdiv($rataMenit, 60);
        if ($jam < 24) {
            $sisaMenit = $rataMenit % 60;

            return $sisaMenit > 0 ? "{$jam} jam {$sisaMenit} mnt" : "{$jam} jam";
        }

        $hari = intdiv($jam, 24);
        $sisaJam = $jam % 24;

        return $sisaJam > 0 ? "{$hari} hari {$sisaJam} jam" : "{$hari} hari";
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
