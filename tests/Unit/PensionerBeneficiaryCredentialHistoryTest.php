<?php

use App\Models\SocioeconomicBenefits\CredentialPensionerBeneficiary;
use App\Models\SocioeconomicBenefits\PensionerBeneficiary;
use App\Services\SocioeconomicBenefits\PensionerBeneficiaryCredentialHistory;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

uses(Tests\TestCase::class);

it('lists only the requested family member credentials newest first and excludes deleted family members', function () {
    DB::beginTransaction();

    try {
        $beneficiary = new PensionerBeneficiary();
        $beneficiary->file_number = 'B'.random_int(100000, 999999);
        $beneficiary->name = 'Prueba';
        $beneficiary->last_name_1 = 'Ficticio';
        $beneficiary->disabled_person = 'NO';
        $beneficiary->affiliate_status = 'Activo';
        $beneficiary->status = 'active';
        $beneficiary->save();

        $otherBeneficiary = new PensionerBeneficiary();
        $otherBeneficiary->file_number = 'B'.random_int(100000, 999999);
        $otherBeneficiary->disabled_person = 'NO';
        $otherBeneficiary->affiliate_status = 'Activo';
        $otherBeneficiary->status = 'active';
        $otherBeneficiary->save();

        $older = new CredentialPensionerBeneficiary();
        $older->beneficiary_id = $beneficiary->id;
        $older->issued_at = '2025-01-15 09:30:00';
        $older->expires_at = '2026-01-15 23:59:00';
        $older->credential_status = 'VENCIDA';
        $older->status = 'inactive';
        $older->save();

        $newer = new CredentialPensionerBeneficiary();
        $newer->beneficiary_id = $beneficiary->id;
        $newer->issued_at = '2026-02-10 10:15:00';
        $newer->expires_at = '2027-02-10 23:59:00';
        $newer->status = 'active';
        $newer->save();

        $otherCredential = new CredentialPensionerBeneficiary();
        $otherCredential->beneficiary_id = $otherBeneficiary->id;
        $otherCredential->issued_at = '2026-03-10 08:00:00';
        $otherCredential->expires_at = '2027-03-10 23:59:00';
        $otherCredential->status = 'active';
        $otherCredential->save();

        $history = app(PensionerBeneficiaryCredentialHistory::class)->forId($beneficiary->id);

        expect($history['nombreFamiliar'])->toBe('Ficticio Prueba')
            ->and($history['folioAfiliacion'])->toBe($beneficiary->file_number)
            ->and(array_column($history['credenciales'], 'numero'))->toBe([$newer->id, $older->id])
            ->and($history['credenciales'][0]['emitida'])->toBe('10/02/2026 10:15')
            ->and($history['credenciales'][0]['estatus'])->toBe('Activa')
            ->and($history['credenciales'][1]['vigente_hasta'])->toBe('15/01/2026')
            ->and($history['credenciales'][1]['estatus'])->toBe('VENCIDA');

        $beneficiary->deleted_at = now();
        $beneficiary->save();

        expect(fn () => app(PensionerBeneficiaryCredentialHistory::class)->forId($beneficiary->id))
            ->toThrow(ModelNotFoundException::class);
    } finally {
        DB::rollBack();
    }
});
