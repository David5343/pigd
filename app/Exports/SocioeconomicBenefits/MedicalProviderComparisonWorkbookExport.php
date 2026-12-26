<?php

namespace App\Exports\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\Beneficiary;
use App\Models\SocioeconomicBenefits\Insured;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class MedicalProviderComparisonWorkbookExport implements WithMultipleSheets
{
    public function sheets(): array
    {
        $reportDate = now()->format('d/m/Y');

        [$titularPensionerQuery, $titularPensionerHeadings] = $this->titularPensionerComparison();
        [$familyComparisonQuery, $familyComparisonHeadings] = $this->familyComparison();

        return [
            new MedicalProviderComparisonSheetExport(
                $titularPensionerQuery,
                $titularPensionerHeadings,
                'Titulares vs Pensionados',
                $reportDate
            ),
            new MedicalProviderComparisonSheetExport(
                $familyComparisonQuery,
                $familyComparisonHeadings,
                'Familiares vs Fam Pensionados',
                $reportDate
            ),
        ];
    }

    /**
     * @return array{Builder, array<int, string>}
     */
    private function titularPensionerComparison(): array
    {
        $query = Insured::query()
            ->join('subdependencies as sub', 'insureds.subdependency_id', '=', 'sub.id')
            ->join('dependencies as d', 'sub.dependency_id', '=', 'd.id')
            ->join('ranks as r', 'insureds.rank_id', '=', 'r.id')
            ->join('affiliation_statuses as a', 'insureds.affiliation_status_id', '=', 'a.id')
            ->join('pensioners as p', function ($join): void {
                $join->on(
                    DB::raw("UPPER(REPLACE(REPLACE(TRIM(COALESCE(insureds.rfc, '')), ' ', ''), '-', ''))"),
                    '=',
                    DB::raw("UPPER(REPLACE(REPLACE(TRIM(COALESCE(p.rfc, '')), ' ', ''), '-', ''))")
                );
            })
            ->join('pension_types as ptypes', 'p.pension_types_id', '=', 'ptypes.id')
            ->selectRaw("
                UPPER(REPLACE(REPLACE(TRIM(COALESCE(insureds.rfc, '')), ' ', ''), '-', '')) AS RFC_NORMALIZADO,
                insureds.id AS TITULAR_ID,
                insureds.file_number AS TITULAR_FOLIO_AFILIACION,
                CONCAT(COALESCE(insureds.last_name_1, ''), ' ', COALESCE(insureds.last_name_2, '')) AS TITULAR_APELLIDOS,
                COALESCE(insureds.name, '') AS TITULAR_NOMBRE,
                d.name AS TITULAR_ADSC_SERV,
                sub.name AS TITULAR_AREA_NOMB,
                r.name AS TITULAR_CATE_NOMB,
                COALESCE(insureds.rfc, '') AS TITULAR_RFC,
                COALESCE(insureds.curp, '') AS TITULAR_CURP,
                insureds.sex AS TITULAR_SEXO,
                insureds.birthday AS TITULAR_FECH_NACI,
                insureds.start_date AS TITULAR_FECHA_NOMB,
                '' AS TITULAR_OBSE_NOMB,
                CONCAT(
                    COALESCE(insureds.neighborhood, ''),
                    ' ', COALESCE(insureds.roadway_type, ''),
                    ' ', COALESCE(insureds.street, ''),
                    ' ', COALESCE(insureds.outdoor_number, ''),
                    ' ', COALESCE(insureds.interior_number, ''),
                    ' ', COALESCE(insureds.cp, '')
                ) AS TITULAR_DOMI_PERS,
                COALESCE(insureds.inactive_date, '') AS TITULAR_FECH_BAJA,
                insureds.reentry_date AS TITULAR_FECH_REIN,
                insureds.inactive_motive AS TITULAR_MOTIVO_BAJ,
                '' AS TITULAR_TIPO_PENS,
                CASE
                    WHEN a.name IN ('Preafiliado', 'Baja por aplicar') THEN 'Activo'
                    ELSE a.name
                END AS TITULAR_STATUS,
                p.id AS PENSIONADO_ID,
                p.file_number AS PENSIONADO_FOLIO_AFILIACION,
                CONCAT(COALESCE(p.last_name_1, ''), ' ', COALESCE(p.last_name_2, '')) AS PENSIONADO_APELLIDOS,
                COALESCE(p.name, '') AS PENSIONADO_NOMBRE,
                COALESCE(p.rfc, '') AS PENSIONADO_RFC,
                COALESCE(p.curp, '') AS PENSIONADO_CURP,
                p.start_date AS PENSIONADO_FECHA_ALTA,
                ptypes.name AS PENSIONADO_TIPO_PENS,
                p.status AS PENSIONADO_STATUS,
                'RFC coincidente' AS RESULTADO,
                'Titulares' AS PREVALECE
            ")
            ->whereIn('a.name', ['Activo', 'Preafiliado', 'Baja por aplicar'])
            ->where('p.status', 'Activo')
            ->whereRaw("TRIM(COALESCE(insureds.rfc, '')) <> ''")
            ->whereRaw("TRIM(COALESCE(p.rfc, '')) <> ''");

        $headings = [
            'RFC_NORMALIZADO',
            'TITULAR_ID',
            'TITULAR_FOLIO_AFILIACION',
            'TITULAR_APELLIDOS',
            'TITULAR_NOMBRE',
            'TITULAR_ADSC_SERV',
            'TITULAR_AREA_NOMB',
            'TITULAR_CATE_NOMB',
            'TITULAR_RFC',
            'TITULAR_CURP',
            'TITULAR_SEXO',
            'TITULAR_FECH_NACI',
            'TITULAR_FECHA_NOMB',
            'TITULAR_OBSE_NOMB',
            'TITULAR_DOMI_PERS',
            'TITULAR_FECH_BAJA',
            'TITULAR_FECH_REIN',
            'TITULAR_MOTIVO_BAJ',
            'TITULAR_TIPO_PENS',
            'TITULAR_STATUS',
            'PENSIONADO_ID',
            'PENSIONADO_FOLIO_AFILIACION',
            'PENSIONADO_APELLIDOS',
            'PENSIONADO_NOMBRE',
            'PENSIONADO_RFC',
            'PENSIONADO_CURP',
            'PENSIONADO_FECHA_ALTA',
            'PENSIONADO_TIPO_PENS',
            'PENSIONADO_STATUS',
            'RESULTADO',
            'PREVALECE',
        ];

        return [$query, $headings];
    }

    /**
     * @return array{Builder, array<int, string>}
     */
    private function familyComparison(): array
    {
        $query = Beneficiary::query()
            ->join('insureds as i', 'beneficiaries.insured_id', '=', 'i.id')
            ->join('pensioner_beneficiaries as pb', function ($join): void {
                $join->on(
                    DB::raw("UPPER(REPLACE(REPLACE(TRIM(COALESCE(beneficiaries.rfc, '')), ' ', ''), '-', ''))"),
                    '=',
                    DB::raw("UPPER(REPLACE(REPLACE(TRIM(COALESCE(pb.rfc, '')), ' ', ''), '-', ''))")
                );
            })
            ->join('pensioners as p', 'pb.pensioner_id', '=', 'p.id')
            ->selectRaw("
                UPPER(REPLACE(REPLACE(TRIM(COALESCE(beneficiaries.rfc, '')), ' ', ''), '-', '')) AS RFC_NORMALIZADO,
                beneficiaries.id AS FAMILIAR_ID,
                beneficiaries.file_number AS FAMILIAR_FOLIO_AFILIACION,
                CONCAT(COALESCE(beneficiaries.last_name_1, ''), ' ', COALESCE(beneficiaries.last_name_2, '')) AS FAMILIAR_APELLIDOS,
                COALESCE(beneficiaries.name, '') AS FAMILIAR_NOMBRE,
                beneficiaries.relationship AS FAMILIAR_TIPO_PARE,
                COALESCE(beneficiaries.rfc, '') AS FAMILIAR_RFC_FAMILIAR,
                beneficiaries.curp AS FAMILIAR_CURP,
                beneficiaries.sex AS FAMILIAR_SEXO,
                beneficiaries.birthday AS FAMILIAR_FECHA_NACI,
                beneficiaries.start_date AS FAMILIAR_FECHA_ALTA,
                i.file_number AS FAMILIAR_FOLIO_TRABAJADOR,
                i.rfc AS FAMILIAR_RFC_TRABAJADOR,
                '' AS FAMILIAR_OBSERVA,
                COALESCE(beneficiaries.inactive_date, '') AS FAMILIAR_FECH_BAJA,
                '' AS FAMILIAR_FECH_CONS,
                '' AS FAMILIAR_FECH_REIN,
                COALESCE(beneficiaries.inactive_motive, '') AS FAMILIAR_MOTIVO_BAJ,
                CONCAT(
                    COALESCE(i.neighborhood, ''),
                    ' ', COALESCE(i.roadway_type, ''),
                    ' ', COALESCE(i.street, ''),
                    ' ', COALESCE(i.outdoor_number, ''),
                    ' ', COALESCE(i.interior_number, ''),
                    ' ', COALESCE(i.cp, '')
                ) AS FAMILIAR_DOMI_PERS,
                CASE
                    WHEN beneficiaries.affiliate_status = 'Baja por aplicar' THEN 'Activo'
                    ELSE beneficiaries.affiliate_status
                END AS FAMILIAR_STATUS,
                pb.id AS FAMILIAR_PENSIONADO_ID,
                pb.file_number AS FAMILIAR_PENSIONADO_FOLIO_AFILIACION,
                CONCAT(COALESCE(pb.last_name_1, ''), ' ', COALESCE(pb.last_name_2, '')) AS FAMILIAR_PENSIONADO_APELLIDOS,
                COALESCE(pb.name, '') AS FAMILIAR_PENSIONADO_NOMBRE,
                pb.relationship AS FAMILIAR_PENSIONADO_TIPO_PARE,
                COALESCE(pb.rfc, '') AS FAMILIAR_PENSIONADO_RFC_FAMILIAR,
                pb.curp AS FAMILIAR_PENSIONADO_CURP,
                pb.sex AS FAMILIAR_PENSIONADO_SEXO,
                pb.birthday AS FAMILIAR_PENSIONADO_FECHA_NACI,
                pb.start_date AS FAMILIAR_PENSIONADO_FECHA_ALTA,
                p.file_number AS FAMILIAR_PENSIONADO_FOLIO_PENSIONADO,
                p.noi_number AS FAMILIAR_PENSIONADO_NUM_NOI,
                p.rfc AS FAMILIAR_PENSIONADO_RFC_PENSIONADO,
                '' AS FAMILIAR_PENSIONADO_OBSERVA,
                COALESCE(pb.inactive_date, '') AS FAMILIAR_PENSIONADO_FECH_BAJA,
                '' AS FAMILIAR_PENSIONADO_FECH_CONS,
                '' AS FAMILIAR_PENSIONADO_FECH_REIN,
                COALESCE(pb.inactive_motive, '') AS FAMILIAR_PENSIONADO_MOTIVO_BAJ,
                pb.address AS FAMILIAR_PENSIONADO_DOMI_PERS,
                pb.affiliate_status AS FAMILIAR_PENSIONADO_STATUS,
                'RFC coincidente' AS RESULTADO,
                'Familiares' AS PREVALECE
            ")
            ->whereIn('beneficiaries.affiliate_status', ['Activo', 'Baja por aplicar'])
            ->where('pb.affiliate_status', 'Activo')
            ->whereRaw("TRIM(COALESCE(beneficiaries.rfc, '')) <> ''")
            ->whereRaw("TRIM(COALESCE(pb.rfc, '')) <> ''");

        $headings = [
            'RFC_NORMALIZADO',
            'FAMILIAR_ID',
            'FAMILIAR_FOLIO_AFILIACION',
            'FAMILIAR_APELLIDOS',
            'FAMILIAR_NOMBRE',
            'FAMILIAR_TIPO_PARE',
            'FAMILIAR_RFC_FAMILIAR',
            'FAMILIAR_CURP',
            'FAMILIAR_SEXO',
            'FAMILIAR_FECHA_NACI',
            'FAMILIAR_FECHA_ALTA',
            'FAMILIAR_FOLIO_TRABAJADOR',
            'FAMILIAR_RFC_TRABAJADOR',
            'FAMILIAR_OBSERVA',
            'FAMILIAR_FECH_BAJA',
            'FAMILIAR_FECH_CONS',
            'FAMILIAR_FECH_REIN',
            'FAMILIAR_MOTIVO_BAJ',
            'FAMILIAR_DOMI_PERS',
            'FAMILIAR_STATUS',
            'FAMILIAR_PENSIONADO_ID',
            'FAMILIAR_PENSIONADO_FOLIO_AFILIACION',
            'FAMILIAR_PENSIONADO_APELLIDOS',
            'FAMILIAR_PENSIONADO_NOMBRE',
            'FAMILIAR_PENSIONADO_TIPO_PARE',
            'FAMILIAR_PENSIONADO_RFC_FAMILIAR',
            'FAMILIAR_PENSIONADO_CURP',
            'FAMILIAR_PENSIONADO_SEXO',
            'FAMILIAR_PENSIONADO_FECHA_NACI',
            'FAMILIAR_PENSIONADO_FECHA_ALTA',
            'FAMILIAR_PENSIONADO_FOLIO_PENSIONADO',
            'FAMILIAR_PENSIONADO_NUM_NOI',
            'FAMILIAR_PENSIONADO_RFC_PENSIONADO',
            'FAMILIAR_PENSIONADO_OBSERVA',
            'FAMILIAR_PENSIONADO_FECH_BAJA',
            'FAMILIAR_PENSIONADO_FECH_CONS',
            'FAMILIAR_PENSIONADO_FECH_REIN',
            'FAMILIAR_PENSIONADO_MOTIVO_BAJ',
            'FAMILIAR_PENSIONADO_DOMI_PERS',
            'FAMILIAR_PENSIONADO_STATUS',
            'RESULTADO',
            'PREVALECE',
        ];

        return [$query, $headings];
    }
}
