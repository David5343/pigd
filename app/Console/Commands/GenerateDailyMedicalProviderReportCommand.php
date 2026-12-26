<?php

namespace App\Console\Commands;

use App\Services\SocioeconomicBenefits\ExcelReportService;
use App\Services\SocioeconomicBenefits\NasMediaStorage;
use Illuminate\Console\Command;
use Throwable;

class GenerateDailyMedicalProviderReportCommand extends Command
{
    protected $signature = 'socioeconomic-benefits:generate-medical-provider-report';

    protected $description = 'Genera el reporte diario de derechohabientes para el proveedor del servicio médico.';

    public function handle(ExcelReportService $reports, NasMediaStorage $nasMediaStorage): int
    {
        try {
            $paths = $reports->storeDailyMedicalProviderWorkbooks($nasMediaStorage);
        } catch (Throwable $exception) {
            report($exception);
            $this->error('No se pudo generar el reporte diario del servicio médico.');

            return self::FAILURE;
        }

        $this->info("Reporte generado: {$paths['report']}");
        $this->info("Comparativas generadas: {$paths['comparisons']}");

        return self::SUCCESS;
    }
}
