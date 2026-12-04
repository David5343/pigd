<?php

namespace App\Services\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\Pensioner;
use Carbon\Carbon;

class PensionerExpedientData
{
    public function forId(int|string $id): array
    {
        $pensioner = Pensioner::query()
            ->with([
                'subdependency.dependency',
                'county.state',
                'pensionType',
                'workRisks',
                'beneficiaries' => fn ($query) => $query
                    ->whereNull('deleted_at')
                    ->orderBy('id'),
                'credentialPensioners' => fn ($query) => $query->orderByDesc('issued_at'),
            ])
            ->whereNull('deleted_at')
            ->findOrFail($id);

        return [
            ...$this->identity($pensioner),
            'datosAdscripcion' => [
                'Número de pensión (NOI)' => $pensioner->noi_number,
                'Número de expediente' => $pensioner->file_number,
                'Dependencia' => $pensioner->subdependency?->dependency?->name,
                'Área o unidad' => $pensioner->subdependency?->name,
                'Tipo de pensión' => $pensioner->pensionType?->name,
                'Riesgo de trabajo' => $pensioner->workRisks?->name,
                'Fecha de inicio' => $this->formatDate($pensioner->start_date),
                'Fecha de baja' => $this->formatDate($pensioner->inactive_date),
                'Observaciones' => $pensioner->observations,
            ],
            'datosPersonales' => [
                'Fecha de nacimiento' => $this->formatDate($pensioner->birthday),
                'Edad' => filled($pensioner->birthday)
                    ? Carbon::parse($pensioner->birthday)->age.' años'
                    : null,
                'Sexo' => $pensioner->sex,
                'Estado civil' => $pensioner->marital_status,
                'RFC' => $pensioner->rfc,
                'CURP' => $pensioner->curp,
                'Teléfono' => $pensioner->phone,
                'Correo electrónico' => $pensioner->email,
            ],
            'datosDomicilio' => [
                'Domicilio' => $pensioner->address,
                'Municipio' => $pensioner->county?->name,
                'Entidad federativa' => $pensioner->county?->state?->name,
            ],
            'familiares' => auth()->user()?->can('socioeconomic-benefits.pensioners.families.view')
                ? $pensioner->beneficiaries->map(fn ($beneficiary) => [
                    'id' => $beneficiary->id,
                    'nombre' => collect([$beneficiary->last_name_1, $beneficiary->last_name_2, $beneficiary->name])
                        ->filter(fn ($part) => filled($part))
                        ->implode(' ') ?: null,
                    'parentesco' => $beneficiary->relationship,
                    'folio' => $beneficiary->file_number,
                    'estatus' => $beneficiary->affiliate_status,
                ])->all()
                : [],
            'credenciales' => auth()->user()?->can('socioeconomic-benefits.pensioners.credentials.view')
                ? $this->mapCredenciales($pensioner->credentialPensioners)
                : [],
        ];
    }

    public function credencialesForId(int|string $id): array
    {
        $pensioner = Pensioner::query()
            ->with(['credentialPensioners' => fn ($query) => $query->orderByDesc('issued_at')])
            ->whereNull('deleted_at')
            ->findOrFail($id);

        return [
            'id' => $pensioner->id,
            'nombrePensionado' => collect([$pensioner->last_name_1, $pensioner->last_name_2, $pensioner->name])
                ->filter(fn ($part) => filled($part))
                ->implode(' '),
            'noiNumber' => $pensioner->noi_number,
            'credenciales' => $this->mapCredenciales($pensioner->credentialPensioners),
        ];
    }

    private function identity(Pensioner $pensioner): array
    {
        $canViewPhoto = auth()->user()?->can('socioeconomic-benefits.pensioners.photo')
            || auth()->user()?->can('socioeconomic-benefits.pensioners.photo.capture');
        $canViewSignature = auth()->user()?->can('socioeconomic-benefits.pensioners.signature')
            || auth()->user()?->can('socioeconomic-benefits.pensioners.signature.capture');
        $mediaStorage = app(NasMediaStorage::class);
        $fotoDisponible = $canViewPhoto && $mediaStorage->pensionerPhotoPath($pensioner) !== null;

        return [
            'id' => $pensioner->id,
            'nombrePensionado' => collect([$pensioner->last_name_1, $pensioner->last_name_2, $pensioner->name])
                ->filter(fn ($part) => filled($part))
                ->implode(' '),
            'noiNumber' => $pensioner->noi_number,
            'estatus' => $pensioner->status,
            'fotoUrl' => $fotoDisponible
                ? route('socioeconomic-benefits.pensioners.photo', $pensioner->id)
                : asset('images/icono_no_imagen.png'),
            'fotoDisponible' => $fotoDisponible,
            'firmaUrl' => $canViewSignature && $mediaStorage->pensionerSignaturePath($pensioner)
                ? route('socioeconomic-benefits.pensioners.signature', $pensioner->id)
                : null,
        ];
    }

    private function formatDate(?string $date, bool $includeTime = false): ?string
    {
        if (blank($date)) {
            return null;
        }

        return Carbon::parse($date)->format($includeTime ? 'd/m/Y H:i' : 'd/m/Y');
    }

    private function mapCredenciales($credenciales): array
    {
        return $credenciales->map(fn ($credential) => [
            'numero' => $credential->id,
            'emitida' => $this->formatDate($credential->issued_at, true),
            'vigente_hasta' => $this->formatDate($credential->expires_at),
            'estatus' => $credential->credential_status ?: match ($credential->status) {
                'active' => 'Activa',
                'inactive' => 'Inactiva',
                'deleted' => 'Eliminada',
                default => 'Sin estatus',
            },
        ])->all();
    }
}
