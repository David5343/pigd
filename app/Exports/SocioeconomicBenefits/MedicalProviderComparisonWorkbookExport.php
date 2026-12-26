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
                TRIM(CONCAT_WS(
                    ' ',
                    NULLIF(TRIM(COALESCE(insureds.last_name_1, '')), ''),
                    NULLIF(TRIM(COALESCE(insureds.last_name_2, '')), ''),
                    NULLIF(TRIM(COALESCE(insureds.name, '')), '')
                )) AS TITULAR_NOMBRE_COMPLETO,
                COALESCE(insureds.rfc, '') AS TITULAR_RFC,
                COALESCE(insureds.curp, '') AS TITULAR_CURP,
                p.id AS PENSIONADO_ID,
                p.file_number AS PENSIONADO_FOLIO_AFILIACION,
                TRIM(CONCAT_WS(
                    ' ',
                    NULLIF(TRIM(COALESCE(p.last_name_1, '')), ''),
                    NULLIF(TRIM(COALESCE(p.last_name_2, '')), ''),
                    NULLIF(TRIM(COALESCE(p.name, '')), '')
                )) AS PENSIONADO_NOMBRE_COMPLETO,
                COALESCE(p.rfc, '') AS PENSIONADO_RFC,
                COALESCE(p.curp, '') AS PENSIONADO_CURP,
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
            'TITULAR_NOMBRE_COMPLETO',
            'TITULAR_RFC',
            'TITULAR_CURP',
            'PENSIONADO_ID',
            'PENSIONADO_FOLIO_AFILIACION',
            'PENSIONADO_NOMBRE_COMPLETO',
            'PENSIONADO_RFC',
            'PENSIONADO_CURP',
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
                TRIM(CONCAT_WS(
                    ' ',
                    NULLIF(TRIM(COALESCE(beneficiaries.last_name_1, '')), ''),
                    NULLIF(TRIM(COALESCE(beneficiaries.last_name_2, '')), ''),
                    NULLIF(TRIM(COALESCE(beneficiaries.name, '')), '')
                )) AS FAMILIAR_NOMBRE_COMPLETO,
                COALESCE(beneficiaries.rfc, '') AS FAMILIAR_RFC,
                beneficiaries.curp AS FAMILIAR_CURP,
                pb.id AS FAMILIAR_PENSIONADO_ID,
                pb.file_number AS FAMILIAR_PENSIONADO_FOLIO_AFILIACION,
                TRIM(CONCAT_WS(
                    ' ',
                    NULLIF(TRIM(COALESCE(pb.last_name_1, '')), ''),
                    NULLIF(TRIM(COALESCE(pb.last_name_2, '')), ''),
                    NULLIF(TRIM(COALESCE(pb.name, '')), '')
                )) AS FAMILIAR_PENSIONADO_NOMBRE_COMPLETO,
                COALESCE(pb.rfc, '') AS FAMILIAR_PENSIONADO_RFC,
                pb.curp AS FAMILIAR_PENSIONADO_CURP,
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
            'FAMILIAR_NOMBRE_COMPLETO',
            'FAMILIAR_RFC',
            'FAMILIAR_CURP',
            'FAMILIAR_PENSIONADO_ID',
            'FAMILIAR_PENSIONADO_FOLIO_AFILIACION',
            'FAMILIAR_PENSIONADO_NOMBRE_COMPLETO',
            'FAMILIAR_PENSIONADO_RFC',
            'FAMILIAR_PENSIONADO_CURP',
            'RESULTADO',
            'PREVALECE',
        ];

        return [$query, $headings];
    }
}
