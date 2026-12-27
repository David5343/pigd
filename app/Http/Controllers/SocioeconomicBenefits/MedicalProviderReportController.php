<?php

namespace App\Http\Controllers\SocioeconomicBenefits;

use App\Http\Controllers\Controller;
use App\Services\SocioeconomicBenefits\ExcelReportService;
use App\Services\SocioeconomicBenefits\NasMediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class MedicalProviderReportController extends Controller
{
    public function index(Request $request, NasMediaStorage $nasMediaStorage)
    {
        $root = $nasMediaStorage->medicalProviderReportsRoot();
        abort_if($root === null, 503, 'El NAS de reportes del servicio médico no está disponible.');

        $files = @scandir($root);
        abort_if($files === false, 503, 'No fue posible consultar los reportes en el NAS.');

        $allReports = collect($files)
            ->filter(fn (string $path): bool => preg_match('/^BD_Servicio_Medico_(?:Comparativas_)?\d{8}\.xlsx$/', basename($path)) === 1)
            ->map(function (string $path) use ($root): array {
                preg_match('/(\d{4})(\d{2})(\d{2})\.xlsx$/', $path, $dateParts);
                $dateKey = $dateParts[1].$dateParts[2].$dateParts[3];
                $fullPath = $root.DIRECTORY_SEPARATOR.$path;
                $modifiedAt = @filemtime($fullPath);

                return [
                    'path' => $fullPath,
                    'filename' => $path,
                    'date_key' => $dateKey,
                    'display_date' => $dateParts[3].'/'.$dateParts[2].'/'.$dateParts[1],
                    'display_time' => $modifiedAt === false ? '--:--' : date('H:i', $modifiedAt),
                ];
            })
            ->filter(fn (array $report): bool => is_file($report['path']))
            ->sortByDesc('date_key')
            ->values();
        $todayFilename = 'BD_Servicio_Medico_'.now()->format('Ymd').'.xlsx';
        $todayReport = $allReports->firstWhere('filename', $todayFilename);
        $search = trim((string) $request->query('search', ''));

        $filteredReports = $search === ''
            ? $allReports
            : $allReports->filter(function (array $report) use ($search): bool {
                $search = mb_strtolower($search);
                $filename = mb_strtolower($report['filename']);
                return str_contains($filename, $search)
                    || str_contains($report['display_date'], $search)
                    || str_contains($report['display_time'], $search);
            })->values();

        $perPage = (int) $request->query('per_page', 15);
        if (! in_array($perPage, [10, 15, 25, 50, 100], true)) {
            $perPage = 15;
        }
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $reports = new LengthAwarePaginator(
            $filteredReports->forPage($currentPage, $perPage)->values(),
            $filteredReports->count(),
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        return view(
            'socioeconomic_benefits.medical-provider-reports.index',
            compact('reports', 'todayFilename', 'todayReport', 'search', 'perPage')
        );
    }

    public function generate(
        ExcelReportService $reports,
        NasMediaStorage $nasMediaStorage
    ): RedirectResponse {
        $startedAt = microtime(true);

        try {
            $reports->storeDailyMedicalProviderWorkbooks(
                $nasMediaStorage
            );
        } catch (Throwable $exception) {
            report($exception);
            $elapsedMinutes = number_format((microtime(true) - $startedAt) / 60, 2, '.', '');

            return redirect()
                ->route('socioeconomic-benefits.medical-provider-reports.index')
                ->withErrors([
                    'report' => "No se pudieron generar los archivos. Verifica el NAS y los logs. Tiempo hasta el error: {$elapsedMinutes} minutos.",
                ]);
        }

        $elapsedMinutes = number_format((microtime(true) - $startedAt) / 60, 2, '.', '');

        return redirect()
            ->route('socioeconomic-benefits.medical-provider-reports.index')
            ->with(
                'status',
                "El reporte diario y el archivo de comparativas se generaron correctamente. Tiempo de procesamiento: {$elapsedMinutes} minutos."
            );
    }

    public function download(string $filename, NasMediaStorage $nasMediaStorage): BinaryFileResponse
    {
        abort_unless(
            preg_match('/^BD_Servicio_Medico_(?:Comparativas_)?\d{8}\.xlsx$/', $filename) === 1,
            404
        );

        $root = $nasMediaStorage->medicalProviderReportsRoot();
        abort_if($root === null, 503, 'El NAS de reportes del servicio médico no está disponible.');

        $path = $root.DIRECTORY_SEPARATOR.$filename;
        abort_unless(is_file($path), 404);

        return response()->download($path, $filename);
    }
}
