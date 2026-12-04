<?php

namespace App\Services\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\PensionerBeneficiary;
use Carbon\Carbon;

class PensionerBeneficiaryExpedientData
{
    public function forId(int $beneficiaryId): array
    {
        $beneficiary = PensionerBeneficiary::query()
            ->with(['pensioner.subdependency.dependency', 'pensioner.pensionType'])
            ->whereNull('deleted_at')
            ->findOrFail($beneficiaryId);
        $pensioner = $beneficiary->pensioner?->deleted_at ? null : $beneficiary->pensioner;

        $nombreFamiliar = collect([$beneficiary->last_name_1, $beneficiary->last_name_2, $beneficiary->name])
            ->filter(fn ($part) => filled($part))
            ->implode(' ');
        $canViewPhoto = auth()->user()?->can('socioeconomic-benefits.pensioner-beneficiaries.photo')
            || auth()->user()?->can('socioeconomic-benefits.pensioner-beneficiaries.photo.capture');
        $fotoDisponible = $canViewPhoto
            && app(NasMediaStorage::class)->pensionerBeneficiaryPhotoPath($beneficiary) !== null;
        $canViewCredentials = auth()->user()?->can('socioeconomic-benefits.pensioner-beneficiaries.credentials.view');

        return [
            'id' => $beneficiary->id,
            'nombreFamiliar' => $nombreFamiliar,
            'folioAfiliacion' => $beneficiary->file_number,
            'estatusAfiliacion' => $beneficiary->affiliate_status,
            'fotoDisponible' => $fotoDisponible,
            'fotoUrl' => $fotoDisponible
                ? route('socioeconomic-benefits.pensioner-beneficiaries.photo', $beneficiary->id)
                : asset('images/icono_no_imagen.png'),
            'datosAfiliacion' => [
                'Fecha de alta' => $this->formatDate($beneficiary->start_date),
                'Parentesco' => $beneficiary->relationship,
                'Estatus de afiliación' => $beneficiary->affiliate_status,
                'Observaciones' => $beneficiary->observations,
                'Fecha de baja' => $this->formatDate($beneficiary->inactive_date),
                'Motivo de baja' => $beneficiary->inactive_motive,
                'Referencia de baja' => $beneficiary->inactive_reference,
                'Fecha de reingreso' => $this->formatDate($beneficiary->reentry_date),
            ],
            'datosPersonales' => [
                'Fecha de nacimiento' => $this->formatDate($beneficiary->birthday),
                'Edad' => filled($beneficiary->birthday)
                    ? Carbon::parse($beneficiary->birthday)->age.' años'
                    : null,
                'RFC' => $beneficiary->rfc,
                'CURP' => $beneficiary->curp,
                'Sexo' => $beneficiary->sex,
                'Capacidades diferentes' => $beneficiary->disabled_person,
                'Estudiante' => $beneficiary->is_student,
            ],
            'datosDomicilio' => [
                'Domicilio registrado' => $beneficiary->address,
            ],
            'datosPensionado' => $pensioner ? [
                'Nombre del pensionado' => collect([$pensioner->last_name_1, $pensioner->last_name_2, $pensioner->name])
                    ->filter(fn ($part) => filled($part))
                    ->implode(' '),
                'Número de pensión (NOI)' => $pensioner->noi_number,
                'Folio de afiliación' => $pensioner->file_number,
                'Tipo de pensión' => $pensioner->pensionType?->name,
                'Dependencia' => $pensioner->subdependency?->dependency?->name,
                'Área o unidad' => $pensioner->subdependency?->name,
                'Estatus' => $pensioner->status,
            ] : [],
            'credenciales' => $canViewCredentials
                ? app(PensionerBeneficiaryCredentialHistory::class)->forId($beneficiaryId)['credenciales']
                : [],
        ];
    }

    private function formatDate(?string $date): ?string
    {
        return filled($date) ? Carbon::parse($date)->format('d/m/Y') : null;
    }
}
