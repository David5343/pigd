<?php

use App\Livewire\SocioeconomicBenefits\PensionerBeneficiaryCredentialsModal;
use App\Models\SocioeconomicBenefits\CredentialPensionerBeneficiary;
use App\Models\SocioeconomicBenefits\Pensioner;
use App\Models\SocioeconomicBenefits\PensionerBeneficiary;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(Tests\TestCase::class);

it('expires an active pensioner beneficiary credential and sets its expiration date to today', function () {
    DB::beginTransaction();

    try {
        $user = User::factory()->create();
        $this->actingAs($user);

        foreach ([
            'socioeconomic-benefits.pensioner-beneficiaries.credentials.view',
            'socioeconomic-benefits.pensioner-beneficiaries.credentials.expire',
        ] as $permission) {
            $user->givePermissionTo(Permission::firstOrCreate(
                ['name' => $permission, 'guard_name' => 'web'],
                ['category' => 'PrestacionesSocioEconomicas']
            ));
        }

        $pensioner = new Pensioner;
        $pensioner->noi_number = 'N'.random_int(1000000, 9999999);
        $pensioner->name = 'Pensionado de prueba';
        $pensioner->last_name_1 = 'Apellido';
        $pensioner->status = 'Activo';
        $pensioner->save();

        $beneficiary = new PensionerBeneficiary;
        $beneficiary->pensioner_id = $pensioner->id;
        $beneficiary->file_number = 'B'.random_int(1000000, 9999999);
        $beneficiary->name = 'Familiar de prueba';
        $beneficiary->last_name_1 = 'Apellido';
        $beneficiary->relationship = 'Hija';
        $beneficiary->affiliate_status = 'Activo';
        $beneficiary->disabled_person = 'NO';
        $beneficiary->status = 'active';
        $beneficiary->save();

        $credential = new CredentialPensionerBeneficiary;
        $credential->beneficiary_id = $beneficiary->id;
        $credential->issued_at = now()->subMonth();
        $credential->expires_at = now()->addYear();
        $credential->credential_status = 'VIGENTE';
        $credential->status = 'active';
        $credential->save();

        Livewire::test(PensionerBeneficiaryCredentialsModal::class)
            ->call('open', $beneficiary->id)
            ->call('requestCredentialExpiry', $credential->id)
            ->assertSet('credentialIdPendingExpiry', $credential->id)
            ->assertSee('Confirmar vencimiento')
            ->assertSee('Sí, vencer credencial')
            ->call('confirmCredentialExpiry')
            ->assertSet('credentialIdPendingExpiry', null)
            ->assertHasNoErrors()
            ->assertSee('se venció correctamente')
            ->assertSee('VENCIDA');

        $credential->refresh();

        expect($credential->credential_status)->toBe('VENCIDA')
            ->and(Carbon::parse($credential->expires_at)->toDateString())->toBe(today()->toDateString())
            ->and($credential->modified_by)->toBe($user->email);
    } finally {
        DB::rollBack();
    }
});
