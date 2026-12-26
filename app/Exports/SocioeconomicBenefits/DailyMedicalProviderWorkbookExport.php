<?php

namespace App\Exports\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\Insured;
use App\Models\SocioeconomicBenefits\Beneficiary;
use App\Models\SocioeconomicBenefits\Pensioner;
use App\Models\SocioeconomicBenefits\PensionerBeneficiary;
use App\Services\SocioeconomicBenefits\ExcelReportService;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class DailyMedicalProviderWorkbookExport implements WithMultipleSheets
{
    public function sheets(): array
    {
        $reportDate = now()->format('d/m/Y');
        $counts = new MedicalProviderReportCounts;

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

        $mapper = static function ($row) use ($headings, $counts): array {
            $counts->increment('Titulares');

            return array_map(
                static fn (string $heading) => $row->{$heading} ?? '',
                $headings
            );
        };

        $beneficiaries = Beneficiary::query()
            ->join('insureds as i', 'beneficiaries.insured_id', '=', 'i.id')
            ->selectRaw("
                beneficiaries.id AS ID,
                beneficiaries.file_number AS FOLIO_AFILIACION,
                CONCAT(COALESCE(beneficiaries.last_name_1, ''), ' ', COALESCE(beneficiaries.last_name_2, '')) AS APELLIDOS,
                COALESCE(beneficiaries.name, '') AS NOMBRE,
                beneficiaries.relationship AS TIPO_PARE,
                COALESCE(beneficiaries.rfc, '') AS RFC_FAMILIAR,
                beneficiaries.curp AS CURP,
                beneficiaries.sex AS SEXO,
                beneficiaries.birthday AS FECHA_NACI,
                beneficiaries.start_date AS FECHA_ALTA,
                i.file_number AS FOLIO_TRABAJADOR,
                i.rfc AS RFC_TRABAJADOR,
                '' AS OBSERVA,
                COALESCE(beneficiaries.inactive_date, '') AS FECH_BAJA,
                '' AS FECH_CONS,
                '' AS FECH_REIN,
                COALESCE(beneficiaries.inactive_motive, '') AS MOTIVO_BAJ,
                CONCAT(
                    COALESCE(i.neighborhood, ''),
                    ' ', COALESCE(i.roadway_type, ''),
                    ' ', COALESCE(i.street, ''),
                    ' ', COALESCE(i.outdoor_number, ''),
                    ' ', COALESCE(i.interior_number, ''),
                    ' ', COALESCE(i.cp, '')
                ) AS DOMI_PERS,
                CASE
                    WHEN beneficiaries.affiliate_status = 'Baja por aplicar' THEN 'Activo'
                    ELSE beneficiaries.affiliate_status
                END AS STATUS
            ")
            ->whereIn('beneficiaries.affiliate_status', ['Activo', 'Baja por aplicar']);

        $beneficiaryHeadings = [
            'ID',
            'FOLIO_AFILIACION',
            'APELLIDOS',
            'NOMBRE',
            'TIPO_PARE',
            'RFC_FAMILIAR',
            'CURP',
            'SEXO',
            'FECHA_NACI',
            'FECHA_ALTA',
            'FOLIO_TRABAJADOR',
            'RFC_TRABAJADOR',
            'OBSERVA',
            'FECH_BAJA',
            'FECH_CONS',
            'FECH_REIN',
            'MOTIVO_BAJ',
            'DOMI_PERS',
            'STATUS',
        ];
        $beneficiaryMapper = static function ($row) use ($beneficiaryHeadings, $counts): array {
            $counts->increment('Familiares');

            return array_map(
                static fn (string $heading) => $row->{$heading} ?? '',
                $beneficiaryHeadings
            );
        };

        $pensioners = Pensioner::query()
            ->join('pension_types as ptypes', 'pensioners.pension_types_id', '=', 'ptypes.id')
            ->selectRaw("
                pensioners.id AS ID,
                pensioners.file_number AS FOLIO_AFILIACION,
                CONCAT(COALESCE(pensioners.last_name_1, ''), ' ', COALESCE(pensioners.last_name_2, '')) AS APELLIDOS,
                COALESCE(pensioners.name, '') AS NOMBRE,
                COALESCE(pensioners.rfc, '') AS RFC,
                COALESCE(pensioners.curp, '') AS CURP,
                pensioners.start_date AS FECHA_ALTA,
                ptypes.name AS TIPO_PENS,
                pensioners.status AS STATUS
            ")
            ->where('pensioners.status', 'Activo')
            ->where(function ($query): void {
                $query->whereRaw("TRIM(COALESCE(pensioners.rfc, '')) = ''")
                    ->orWhereNotExists(function ($matchingTitular): void {
                        $matchingTitular
                            ->selectRaw('1')
                            ->from('insureds as i')
                            ->join('subdependencies as sub', 'i.subdependency_id', '=', 'sub.id')
                            ->join('dependencies as d', 'sub.dependency_id', '=', 'd.id')
                            ->join('ranks as r', 'i.rank_id', '=', 'r.id')
                            ->join('affiliation_statuses as a', 'i.affiliation_status_id', '=', 'a.id')
                            ->whereIn('a.name', ['Activo', 'Preafiliado', 'Baja por aplicar'])
                            ->whereRaw("
                                UPPER(REPLACE(REPLACE(TRIM(COALESCE(i.rfc, '')), ' ', ''), '-', ''))
                                =
                                UPPER(REPLACE(REPLACE(TRIM(COALESCE(pensioners.rfc, '')), ' ', ''), '-', ''))
                            ")
                            ->whereRaw("TRIM(COALESCE(i.rfc, '')) <> ''");
                    });
            });

        $pensionerHeadings = [
            'ID',
            'FOLIO_AFILIACION',
            'APELLIDOS',
            'NOMBRE',
            'RFC',
            'CURP',
            'FECHA_ALTA',
            'TIPO_PENS',
            'STATUS',
        ];
        $pensionerMapper = static function ($row) use ($pensionerHeadings, $counts): array {
            $counts->increment('Pensionados');

            return array_map(
                static fn (string $heading) => $row->{$heading} ?? '',
                $pensionerHeadings
            );
        };

        $pensionerBeneficiaries = PensionerBeneficiary::query()
            ->join('pensioners as p', 'pensioner_beneficiaries.pensioner_id', '=', 'p.id')
            ->selectRaw("
                pensioner_beneficiaries.id AS ID,
                pensioner_beneficiaries.file_number AS FOLIO_AFILIACION,
                CONCAT(COALESCE(pensioner_beneficiaries.last_name_1, ''), ' ', COALESCE(pensioner_beneficiaries.last_name_2, '')) AS APELLIDOS,
                COALESCE(pensioner_beneficiaries.name, '') AS NOMBRE,
                pensioner_beneficiaries.relationship AS TIPO_PARE,
                COALESCE(pensioner_beneficiaries.rfc, '') AS RFC_FAMILIAR,
                pensioner_beneficiaries.curp AS CURP,
                pensioner_beneficiaries.sex AS SEXO,
                pensioner_beneficiaries.birthday AS FECHA_NACI,
                pensioner_beneficiaries.start_date AS FECHA_ALTA,
                p.file_number AS FOLIO_PENSIONADO,
                p.noi_number AS NUM_NOI,
                p.rfc AS RFC_PENSIONADO,
                '' AS OBSERVA,
                COALESCE(pensioner_beneficiaries.inactive_date, '') AS FECH_BAJA,
                '' AS FECH_CONS,
                '' AS FECH_REIN,
                COALESCE(pensioner_beneficiaries.inactive_motive, '') AS MOTIVO_BAJ,
                pensioner_beneficiaries.address AS DOMI_PERS,
                pensioner_beneficiaries.affiliate_status AS Status
            ")
            ->where('pensioner_beneficiaries.affiliate_status', 'Activo')
            ->where(function ($query): void {
                $query->whereRaw("TRIM(COALESCE(pensioner_beneficiaries.rfc, '')) = ''")
                    ->orWhereNotExists(function ($matchingBeneficiary): void {
                        $matchingBeneficiary
                            ->selectRaw('1')
                            ->from('beneficiaries as b')
                            ->join('insureds as i', 'b.insured_id', '=', 'i.id')
                            ->whereIn('b.affiliate_status', ['Activo', 'Baja por aplicar'])
                            ->whereRaw("
                                UPPER(REPLACE(REPLACE(TRIM(COALESCE(b.rfc, '')), ' ', ''), '-', ''))
                                =
                                UPPER(REPLACE(REPLACE(TRIM(COALESCE(pensioner_beneficiaries.rfc, '')), ' ', ''), '-', ''))
                            ")
                            ->whereRaw("TRIM(COALESCE(b.rfc, '')) <> ''");
                    });
            });

        $pensionerBeneficiaryHeadings = [
            'ID',
            'FOLIO_AFILIACION',
            'APELLIDOS',
            'NOMBRE',
            'TIPO_PARE',
            'RFC_FAMILIAR',
            'CURP',
            'SEXO',
            'FECHA_NACI',
            'FECHA_ALTA',
            'FOLIO_PENSIONADO',
            'NUM_NOI',
            'RFC_PENSIONADO',
            'OBSERVA',
            'FECH_BAJA',
            'FECH_CONS',
            'FECH_REIN',
            'MOTIVO_BAJ',
            'DOMI_PERS',
            'Status',
        ];
        $pensionerBeneficiaryMapper = static function ($row) use ($pensionerBeneficiaryHeadings, $counts): array {
            $counts->increment('Familiar de Pensionados');

            return array_map(
                static fn (string $heading) => $row->{$heading} ?? '',
                $pensionerBeneficiaryHeadings
            );
        };

        $placeholder = static fn (string $sheetName): MedicalProviderReportSheetExport => new MedicalProviderReportSheetExport(
            Insured::query()->whereRaw('1 = 0'),
            'Base de Datos del Registro General de Derechohabientes',
            // Prototipo: las columnas de estas hojas se agregarán al recibir su mapeo aprobado.
            ['Mapeo pendiente'],
            static fn (): array => [''],
            $sheetName,
            $reportDate
        );

        return [
            new MedicalProviderReportSheetExport(
                $insureds,
                'Base de Datos del Registro General de Derechohabientes',
                $headings,
                $mapper,
                'Titulares',
                $reportDate
            ),
            new MedicalProviderReportSheetExport(
                $beneficiaries,
                'Base de Datos del Registro General de Derechohabientes',
                $beneficiaryHeadings,
                $beneficiaryMapper,
                'Familiares',
                $reportDate
            ),
            new MedicalProviderReportSheetExport(
                $pensioners,
                'Base de Datos del Registro General de Derechohabientes',
                $pensionerHeadings,
                $pensionerMapper,
                'Pensionados',
                $reportDate
            ),
            new MedicalProviderReportSheetExport(
                $pensionerBeneficiaries,
                'Base de Datos del Registro General de Derechohabientes',
                $pensionerBeneficiaryHeadings,
                $pensionerBeneficiaryMapper,
                'Familiar de Pensionados',
                $reportDate
            ),
            new MedicalProviderSummarySheetExport($counts),
        ];
    }
}
