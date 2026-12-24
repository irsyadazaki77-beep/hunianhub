<?php

namespace App\Exports;

use App\Models\TiketLaporan;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TiketTrackingExport implements FromView, ShouldAutoSize, WithStyles
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(
        private readonly array $filters = []
    ) {}

    public function styles(Worksheet $sheet): ?array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }

    public function view(): View
    {
        $status = $this->filters['status'] ?? null;
        $kategori = $this->filters['kategori'] ?? null;
        $unitId = $this->filters['unit_id'] ?? null;
        $tanggalMulai = $this->filters['tanggal_mulai'] ?? null;
        $tanggalSelesai = $this->filters['tanggal_selesai'] ?? null;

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

        return view('penanganan.tiket.export_excel', compact('tikets'));
    }
}
