<?php

namespace App\Exports\SocioeconomicBenefits;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class LetterReportExport implements FromQuery, WithMapping, WithHeadings, WithCustomStartCell, WithEvents, WithTitle
{
    private Closure $mapper;

    public function __construct(
        private Builder $query,
        private string $title,
        private array $columnHeadings,
        callable $mapper,
        private string $orientation,
        private ?string $period = null,
        private string $sheetName = 'Reporte',
        private bool $fitToPage = true,
    ) {
        $this->mapper = Closure::fromCallable($mapper);
    }

    public function query(): Builder
    {
        return $this->query;
    }

    public function map($row): array
    {
        return ($this->mapper)($row);
    }

    public function headings(): array
    {
        return [
            [$this->title],
            [$this->period ? 'Período: '.$this->period : ''],
            ['Generado: '.now()->format('d/m/Y H:i')],
            [],
            $this->columnHeadings,
        ];
    }

    public function startCell(): string
    {
        return 'A1';
    }

    public function title(): string
    {
        return $this->sheetName;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $lastColumn = $sheet->getHighestColumn();
                $lastRow = $sheet->getHighestRow();
                if ($this->fitToPage) {
                    $pageSetup = $sheet->getPageSetup();
                    $pageSetup
                        ->setPaperSize(PageSetup::PAPERSIZE_LETTER)
                        ->setOrientation($this->orientation)
                        ->setFitToWidth(1)
                        ->setFitToHeight(0);
                    $pageSetup->setFitToPage(true);
                    $pageSetup->setRowsToRepeatAtTopByStartAndEnd(5, 5);

                    $sheet->getPageMargins()
                        ->setTop(0.45)
                        ->setRight(0.35)
                        ->setBottom(0.45)
                        ->setLeft(0.35)
                        ->setHeader(0.2)
                        ->setFooter(0.2);
                }

                $sheet->mergeCells("A1:{$lastColumn}1");
                $sheet->mergeCells("A2:{$lastColumn}2");
                $sheet->mergeCells("A3:{$lastColumn}3");

                $sheet->getStyle("A1:{$lastColumn}1")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 16],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);
                $sheet->getStyle("A2:{$lastColumn}3")->applyFromArray([
                    'font' => ['size' => 10],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);
                $sheet->getStyle("A5:{$lastColumn}5")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => [
                        'fillType' => 'solid',
                        'startColor' => ['rgb' => '1F4E78'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => true,
                    ],
                    'borders' => [
                        'bottom' => ['borderStyle' => Border::BORDER_THIN],
                    ],
                ]);

                if ($lastRow >= 6) {
                    $sheet->getStyle("A6:{$lastColumn}{$lastRow}")
                        ->getAlignment()
                        ->setVertical(Alignment::VERTICAL_TOP)
                        ->setWrapText($this->fitToPage);
                }

                $sheet->freezePane('A6');
                $sheet->setAutoFilter("A5:{$lastColumn}{$lastRow}");
            },
        ];
    }
}
