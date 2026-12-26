<?php

namespace App\Exports\SocioeconomicBenefits;

use Maatwebsite\Excel\Concerns\WithColumnWidths;

class MedicalProviderReportSheetExport extends LetterReportExport implements WithColumnWidths
{
    public function columnWidths(): array
    {
        return [
            'A' => 12,
            'B' => 20,
            'C' => 28,
            'D' => 24,
            'E' => 22,
            'F' => 22,
            'G' => 18,
            'H' => 20,
            'I' => 22,
            'J' => 18,
            'K' => 18,
            'L' => 18,
            'M' => 22,
            'N' => 38,
            'O' => 18,
            'P' => 18,
            'Q' => 22,
            'R' => 22,
            'S' => 22,
            'T' => 18,
        ];
    }

    public function __construct(
        \Illuminate\Database\Eloquent\Builder $query,
        string $title,
        array $columnHeadings,
        callable $mapper,
        string $sheetName,
        ?string $period = null,
    ) {
        parent::__construct(
            $query,
            $title,
            $columnHeadings,
            $mapper,
            'landscape',
            $period,
            $sheetName,
            false
        );
    }
}
