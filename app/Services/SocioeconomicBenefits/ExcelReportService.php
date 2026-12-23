<?php

namespace App\Services\SocioeconomicBenefits;

use App\Exports\SocioeconomicBenefits\LetterReportExport;
use App\Exports\SocioeconomicBenefits\DailyMedicalProviderWorkbookExport;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;
use Maatwebsite\Excel\Facades\Excel;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExcelReportService
{
    public const LANDSCAPE = 'landscape';

    public const PORTRAIT = 'portrait';

    /**
     * Download a paginated-query Excel report using the module's letter-size layout.
     *
     * @param  array<int, string>  $columnHeadings
     * @param  callable  $mapper  Maps each model into one row matching the headings.
     */
    public function download(
        string $filename,
        string $title,
        Builder $query,
        array $columnHeadings,
        callable $mapper,
        string $orientation = self::LANDSCAPE,
        ?string $period = null,
    ): BinaryFileResponse {
        if (! in_array($orientation, [self::LANDSCAPE, self::PORTRAIT], true)) {
            throw new InvalidArgumentException('La orientación debe ser horizontal o vertical.');
        }

        if ($columnHeadings === []) {
            throw new InvalidArgumentException('El reporte debe incluir al menos una columna.');
        }

        return Excel::download(
            new LetterReportExport($query, $title, $columnHeadings, $mapper, $orientation, $period),
            $filename
        );
    }

    public function downloadDailyMedicalProviderWorkbook(): BinaryFileResponse
    {
        return Excel::download(
            $this->dailyMedicalProviderWorkbook(),
            $this->dailyMedicalProviderFilename()
        );
    }

    public function storeDailyMedicalProviderWorkbook(?string $nasRoot = null): string
    {
        if ($nasRoot === null || ! is_dir($nasRoot)) {
            throw new RuntimeException('La carpeta del NAS para reportes del servicio médico no está disponible.');
        }

        $filename = $this->dailyMedicalProviderFilename();

        if (! Excel::store($this->dailyMedicalProviderWorkbook(), $filename, 'medical_provider_reports')) {
            throw new RuntimeException('No fue posible guardar el reporte diario del servicio médico.');
        }

        return rtrim($nasRoot, '\\/').DIRECTORY_SEPARATOR.$filename;
    }

    private function dailyMedicalProviderWorkbook(): DailyMedicalProviderWorkbookExport
    {
        return new DailyMedicalProviderWorkbookExport;
    }

    private function dailyMedicalProviderFilename(): string
    {
        return 'BD_Servicio_Medico_'.now()->format('Ymd').'.xlsx';
    }
}
