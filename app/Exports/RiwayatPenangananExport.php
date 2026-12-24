<?php

namespace App\Exports;

use App\Models\RiwayatPenanganan;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RiwayatPenangananExport implements FromView, ShouldAutoSize, WithStyles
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
        $statusUpdate = $this->filters['status_update'] ?? null;
        $unitId = $this->filters['unit_id'] ?? null;
        $tanggalMulai = $this->filters['tanggal_mulai'] ?? null;
        $tanggalSelesai = $this->filters['tanggal_selesai'] ?? null;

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

        return view('penanganan.riwayat.export_excel', compact('riwayats'));
    }
}
