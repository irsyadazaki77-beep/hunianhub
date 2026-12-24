<?php

namespace App\Exports;

use App\Models\TiketLaporan;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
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
        $lastCol = $sheet->getHighestColumn();
        $lastRow = $sheet->getHighestRow();
        $fullRange = "A1:{$lastCol}{$lastRow}";
        $headerRange = "A1:{$lastCol}1";

        // Styling header tabel (Deep Sage, teks putih tebal)
        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '2F5E4E'],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
                'horizontal' => Alignment::HORIZONTAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        // Border tipis menyeluruh agar otomatis membentuk tabel rapi
        $sheet->getStyle($fullRange)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'D6D3D1'],
                ],
            ],
        ]);

        // Zebra striping dan perataan baris data
        if ($lastRow >= 2) {
            $sheet->getStyle("A2:{$lastCol}{$lastRow}")
                ->getAlignment()
                ->setVertical(Alignment::VERTICAL_TOP)
                ->setWrapText(true);

            $sheet->getStyle("A2:A{$lastRow}")
                ->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $sheet->getStyle("G2:G{$lastRow}")
                ->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER);

            for ($row = 2; $row <= $lastRow; $row++) {
                if ($row % 2 === 0) {
                    $sheet->getStyle("A{$row}:{$lastCol}{$row}")->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()->setRGB('F7F6F2');
                }
            }
        }

        // AutoFilter & Freeze baris header
        $sheet->setAutoFilter($fullRange);
        $sheet->freezePane('A2');

        return null;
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
