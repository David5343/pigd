<?php

namespace App\Exports\SocioeconomicBenefits;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class MedicalProviderSummarySheetExport implements FromArray, WithHeadings, WithTitle
{
    /**
     * @param  array<string, int>  $counts
     */
    public function __construct(private array $counts) {}

    public function array(): array
    {
        $rows = [];

        foreach ($this->counts as $type => $count) {
            $rows[] = [$type, $count];
        }

        return $rows;
    }

    public function headings(): array
    {
        return ['REGISTRO', 'CANTIDAD'];
    }

    public function title(): string
    {
        return 'Concentrado';
    }
}
