<?php

namespace App\Exports;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PendudukNonpermanenExport implements FromView, ShouldAutoSize, WithStyles
{
    /**
     * @param  Collection<int, User>  $penghunis
     */
    public function __construct(
        private readonly Collection $penghunis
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

        // Format teks untuk No. HP (D) dan NIK (F) agar tidak berubah menjadi notasi ilmiah
        if ($lastRow >= 2) {
            $sheet->getStyle("D2:D{$lastRow}")
                ->getNumberFormat()
                ->setFormatCode(NumberFormat::FORMAT_TEXT);

            $sheet->getStyle("F2:F{$lastRow}")
                ->getNumberFormat()
                ->setFormatCode(NumberFormat::FORMAT_TEXT);

            $sheet->getStyle("A2:{$lastCol}{$lastRow}")
                ->getAlignment()
                ->setVertical(Alignment::VERTICAL_CENTER)
                ->setWrapText(true);

            $sheet->getStyle("A2:A{$lastRow}")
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
        return view('admin.penghuni.export_excel', [
            'penghunis' => $this->penghunis,
        ]);
    }
}
