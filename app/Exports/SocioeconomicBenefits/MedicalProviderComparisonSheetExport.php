<?php

namespace App\Exports\SocioeconomicBenefits;

use Illuminate\Database\Eloquent\Builder;

class MedicalProviderComparisonSheetExport extends LetterReportExport
{
    public function __construct(
        Builder $query,
        array $columnHeadings,
        string $sheetName,
        ?string $period = null,
    ) {
        parent::__construct(
            $query,
            'Comparativa de registros con RFC coincidente',
            $columnHeadings,
            static fn ($row): array => array_map(
                static fn (string $heading) => $row->{$heading} ?? '',
                $columnHeadings
            ),
            'landscape',
            $period,
            $sheetName,
            false
        );
    }
}
