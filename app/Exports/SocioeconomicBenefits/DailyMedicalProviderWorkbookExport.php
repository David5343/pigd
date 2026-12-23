<?php

namespace App\Exports\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\Insured;
use App\Services\SocioeconomicBenefits\ExcelReportService;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class DailyMedicalProviderWorkbookExport implements WithMultipleSheets
{
    public function sheets(): array
    {
        $insureds = Insured::query()
            ->join('subdependencies as sub', 'insureds.subdependency_id', '=', 'sub.id')
            ->join('dependencies as d', 'sub.dependency_id', '=', 'd.id')
            ->join('ranks as r', 'insureds.rank_id', '=', 'r.id')
            ->join('affiliation_statuses as a', 'insureds.affiliation_status_id', '=', 'a.id')
            ->selectRaw("
                insureds.id AS ID,
                insureds.file_number AS FOLIO_AFILIACION,
                CONCAT(COALESCE(insureds.last_name_1, ''), ' ', COALESCE(insureds.last_name_2, '')) AS APELLIDOS,
                COALESCE(insureds.name, '') AS NOMBRE,
                d.name AS ADSC_SERV,
                sub.name AS AREA_NOMB,
                r.name AS CATE_NOMB,
                COALESCE(insureds.rfc, '') AS RFC,
                COALESCE(insureds.curp, '') AS CURP,
                insureds.sex AS SEXO,
                insureds.birthday AS FECH_NACI,
                insureds.start_date AS FECHA_NOMB,
                '' AS OBSE_NOMB,
                CONCAT(
                    COALESCE(insureds.neighborhood, ''),
                    ' ', COALESCE(insureds.roadway_type, ''),
                    ' ', COALESCE(insureds.street, ''),
                    ' ', COALESCE(insureds.outdoor_number, ''),
                    ' ', COALESCE(insureds.interior_number, ''),
                    ' ', COALESCE(insureds.cp, '')
                ) AS DOMI_PERS,
                COALESCE(insureds.inactive_date, '') AS FECH_BAJA,
                insureds.reentry_date AS FECH_REIN,
                insureds.inactive_motive AS MOTIVO_BAJ,
                '' AS TIPO_PENS,
                CASE
                    WHEN a.name IN ('Preafiliado', 'Baja por aplicar') THEN 'Activo'
                    ELSE a.name
                END AS STATUS
            ")
            ->whereIn('a.name', ['Activo', 'Preafiliado', 'Baja por aplicar']);

        $headings = [
            'ID',
            'FOLIO_AFILIACION',
            'APELLIDOS',
            'NOMBRE',
            'ADSC_SERV',
            'AREA_NOMB',
            'CATE_NOMB',
            'RFC',
            'CURP',
            'SEXO',
            'FECH_NACI',
            'FECHA_NOMB',
            'OBSE_NOMB',
            'DOMI_PERS',
            'FECH_BAJA',
            'FECH_REIN',
            'MOTIVO_BAJ',
            'TIPO_PENS',
            'STATUS',
        ];

        $mapper = static fn ($row): array => array_map(
            static fn (string $heading) => $row->{$heading} ?? '',
            $headings
        );

        $placeholder = static fn (string $sheetName): LetterReportExport => new LetterReportExport(
            Insured::query()->whereRaw('1 = 0'),
            'Base de Datos del Registro General de Derechohabientes',
            // Prototipo: las columnas de estas hojas se agregarán al recibir su mapeo aprobado.
            ['Mapeo pendiente'],
            static fn (): array => [''],
            ExcelReportService::LANDSCAPE,
            'Hoja pendiente de definición',
            $sheetName
        );

        return [
            new LetterReportExport(
                $insureds,
                'Base de Datos del Registro General de Derechohabientes',
                $headings,
                $mapper,
                ExcelReportService::LANDSCAPE,
                'Corte diario al momento de generar el archivo',
                'Titulares'
            ),
            $placeholder('Familiares'),
            $placeholder('Pensionados'),
            $placeholder('Familiar de Pensionados'),
        ];
    }
}
