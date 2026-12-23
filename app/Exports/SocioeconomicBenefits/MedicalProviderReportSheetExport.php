<?php

namespace App\Exports\SocioeconomicBenefits;

use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class MedicalProviderReportSheetExport extends LetterReportExport implements ShouldAutoSize
{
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
