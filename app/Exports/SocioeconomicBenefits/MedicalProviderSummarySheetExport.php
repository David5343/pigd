<?php

namespace App\Exports\SocioeconomicBenefits;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MedicalProviderSummarySheetExport implements FromArray, WithColumnWidths, WithEvents, WithStyles, WithTitle
{
    public function __construct(private MedicalProviderReportCounts $counts) {}

    public function array(): array
    {
        return [
            ['Concentrado de Derechohabientes para el Servicio Médico.'],
            [''],
            ['REGISTRO', 'CANTIDAD'],
            ...$this->counts->rows(),
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 48,
            'B' => 18,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => static function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $sheet->mergeCells('A1:B1');
                $sheet->getRowDimension(1)->setRowHeight(28);
                $sheet->getRowDimension(3)->setRowHeight(24);
            },
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'size' => 15, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => 'solid',
                    'startColor' => ['rgb' => '651F34'],
                ],
                'alignment' => ['vertical' => 'center'],
            ],
            'A3:B3' => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => 'solid',
                    'startColor' => ['rgb' => '1F4E78'],
                ],
                'alignment' => [
                    'horizontal' => 'center',
                    'vertical' => 'center',
                    'wrapText' => true,
                ],
            ],
            'A3:B8' => [
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => 'thin',
                        'color' => ['rgb' => 'D9CBC5'],
                    ],
                ],
            ],
            'B4:B8' => [
                'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
                'numberFormat' => ['formatCode' => '#,##0'],
            ],
            8 => [
                'font' => ['bold' => true],
                'fill' => [
                    'fillType' => 'solid',
                    'startColor' => ['rgb' => 'F7F3EC'],
                ],
            ],
        ];
    }

    public function title(): string
    {
        return 'Concentrado Derechohabientes';
    }
}
