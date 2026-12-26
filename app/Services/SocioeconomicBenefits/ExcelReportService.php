<?php

namespace App\Services\SocioeconomicBenefits;

use App\Exports\SocioeconomicBenefits\LetterReportExport;
use App\Exports\SocioeconomicBenefits\MedicalProviderComparisonWorkbookExport;
use App\Exports\SocioeconomicBenefits\DailyMedicalProviderWorkbookExport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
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

    /**
     * @return array{report: string, comparisons: string}
     */
    public function storeDailyMedicalProviderWorkbooks(NasMediaStorage $nasMediaStorage): array
    {
        $date = now()->format('Ymd');

        return [
            'report' => $this->storeWorkbook(
                $this->dailyMedicalProviderWorkbook(),
                "BD_Servicio_Medico_{$date}.xlsx",
                $nasMediaStorage
            ),
            'comparisons' => $this->storeWorkbook(
                new MedicalProviderComparisonWorkbookExport,
                "BD_Servicio_Medico_Comparativas_{$date}.xlsx",
                $nasMediaStorage
            ),
        ];
    }

    private function storeWorkbook(
        \Maatwebsite\Excel\Concerns\WithMultipleSheets $workbook,
        string $filename,
        NasMediaStorage $nasMediaStorage
    ): string {
        $stagingPath = 'tmp/medical-provider-reports/'.bin2hex(random_bytes(12)).'.xlsx';
        $disk = Storage::disk('local');
        $disk->makeDirectory(dirname($stagingPath));

        try {
            if (! Excel::store($workbook, $stagingPath, 'local')) {
                throw new RuntimeException("No fue posible generar el archivo temporal {$filename}.");
            }

            return $nasMediaStorage->storeMedicalProviderReport(
                storage_path('app/private/'.$stagingPath),
                $filename
            );
        } finally {
            $disk->delete($stagingPath);
        }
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
