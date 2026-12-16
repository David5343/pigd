<?php

use App\Livewire\SocioeconomicBenefits\BeneficiaryCredentialsModal;
use App\Models\SocioeconomicBenefits\Beneficiary;
use App\Models\SocioeconomicBenefits\CredentialBeneficiary;
use App\Models\SocioeconomicBenefits\Insured;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(Tests\TestCase::class);

it('expires an active beneficiary credential and sets its expiration date to today', function () {
    DB::beginTransaction();

    try {
        $user = User::factory()->create();
        $this->actingAs($user);

        foreach ([
            'socioeconomic-benefits.beneficiaries.credentials.view',
            'socioeconomic-benefits.beneficiaries.credentials.expire',
        ] as $permission) {
            $user->givePermissionTo(Permission::firstOrCreate(
                ['name' => $permission, 'guard_name' => 'web'],
                ['category' => 'PrestacionesSocioEconomicas']
            ));
        }

        $insured = new Insured;
        $insured->file_number = 'T'.random_int(100000, 999999);
        $insured->name = 'Titular de prueba';
        $insured->last_name_1 = 'Apellido';
        $insured->status = 'active';
        $insured->save();

        $beneficiary = new Beneficiary;
        $beneficiary->insured_id = $insured->id;
        $beneficiary->file_number = 'F'.random_int(100000, 999999);
        $beneficiary->name = 'Familiar de prueba';
        $beneficiary->last_name_1 = 'Apellido';
        $beneficiary->birthday = '2000-01-01';
        $beneficiary->relationship = 'Hija';
        $beneficiary->disabled_person = 'NO';
        $beneficiary->is_student = 'NO';
        $beneficiary->affiliate_status = 'Activo';
        $beneficiary->status = 'active';
        $beneficiary->save();

        $credential = new CredentialBeneficiary;
        $credential->beneficiary_id = $beneficiary->id;
        $credential->issued_at = now()->subMonth();
        $credential->expires_at = now()->addYear();
        $credential->expiration_types = 'Anual';
        $credential->credential_status = 'VIGENTE';
        $credential->status = 'active';
        $credential->save();

        Livewire::test(BeneficiaryCredentialsModal::class)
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
