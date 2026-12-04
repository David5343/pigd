<?php

namespace App\Services\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\PensionerBeneficiary;
use Carbon\Carbon;

class PensionerBeneficiaryCredentialHistory
{
    public function forId(int $beneficiaryId): array
    {
        $beneficiary = PensionerBeneficiary::query()
            ->with(['credentials' => fn ($query) => $query
                ->orderByDesc('issued_at')
                ->orderByDesc('id')])
            ->whereNull('deleted_at')
            ->findOrFail($beneficiaryId);

        return [
            'id' => $beneficiary->id,
            'nombreFamiliar' => collect([$beneficiary->last_name_1, $beneficiary->last_name_2, $beneficiary->name])
                ->filter(fn ($part) => filled($part))
                ->implode(' '),
            'folioAfiliacion' => $beneficiary->file_number,
            'credenciales' => $beneficiary->credentials->map(fn ($credential) => [
                'numero' => $credential->id,
                'emitida' => $this->formatDate($credential->issued_at, true),
                'vigente_hasta' => $this->formatDate($credential->expires_at),
                'estatus' => $credential->credential_status ?: match ($credential->status) {
                    'active' => 'Activa',
                    'inactive' => 'Inactiva',
                    'deleted' => 'Eliminada',
                    default => 'Sin estatus',
                },
            ])->all(),
        ];
    }

    private function formatDate(?string $date, bool $includeTime = false): ?string
    {
        if (blank($date)) {
            return null;
        }

        return Carbon::parse($date)->format($includeTime ? 'd/m/Y H:i' : 'd/m/Y');
    }
}
