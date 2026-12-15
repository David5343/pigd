<?php

use App\Livewire\SocioeconomicBenefits\PensionerDeactivationForm;
use App\Livewire\SocioeconomicBenefits\Pensioners;
use App\Models\SocioeconomicBenefits\CredentialPensioner;
use App\Models\SocioeconomicBenefits\CredentialPensionerBeneficiary;
use App\Models\SocioeconomicBenefits\Pensioner;
use App\Models\SocioeconomicBenefits\PensionerBeneficiary;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(Tests\TestCase::class);

function authorizePensionerDeactivation(): User
{
    $user = User::factory()->create();
    test()->actingAs($user);
    $user->givePermissionTo(Permission::firstOrCreate(
        ['name' => 'socioeconomic-benefits.pensioners.deactivate', 'guard_name' => 'web'],
        ['category' => 'PrestacionesSocioEconomicas']
    ));

    return $user;
}

function pensionerForDeactivationTest(): Pensioner
{
    $pensioner = new Pensioner;
    $pensioner->noi_number = 'E'.random_int(100000, 999999);
    $pensioner->name = 'Pensionado de prueba';
    $pensioner->last_name_1 = 'Apellido';
    $pensioner->status = 'Activo';
    $pensioner->save();

    return $pensioner;
}

function pensionerBeneficiaryForDeactivationTest(Pensioner $pensioner): PensionerBeneficiary
{
    $beneficiary = new PensionerBeneficiary;
    $beneficiary->pensioner_id = $pensioner->id;
    $beneficiary->file_number = 'B'.random_int(100000, 999999);
    $beneficiary->name = 'Familiar de prueba';
    $beneficiary->last_name_1 = 'Apellido';
    $beneficiary->disabled_person = 'NO';
    $beneficiary->affiliate_status = 'Activo';
    $beneficiary->status = 'active';
    $beneficiary->save();

    return $beneficiary;
}

it('deactivates the pensioner and linked family members and expires all their credentials', function () {
    DB::beginTransaction();

    try {
        $user = authorizePensionerDeactivation();
        $pensioner = pensionerForDeactivationTest();
        $beneficiary = pensionerBeneficiaryForDeactivationTest($pensioner);

        $pensionerCredential = new CredentialPensioner;
        $pensionerCredential->pensioner_id = $pensioner->id;
        $pensionerCredential->issued_at = now()->subYear();
        $pensionerCredential->expires_at = now()->addYear();
        $pensionerCredential->credential_status = 'VIGENTE';
        $pensionerCredential->status = 'active';
        $pensionerCredential->save();

        $beneficiaryCredential = new CredentialPensionerBeneficiary;
        $beneficiaryCredential->beneficiary_id = $beneficiary->id;
        $beneficiaryCredential->issued_at = now()->subYear();
        $beneficiaryCredential->expires_at = now()->addYear();
        $beneficiaryCredential->credential_status = 'VIGENTE';
        $beneficiaryCredential->status = 'active';
        $beneficiaryCredential->save();

        Livewire::test(PensionerDeactivationForm::class)
            ->call('open', $pensioner->id)
            ->set('inactiveDate', '2026-12-10')
            ->set('inactiveMotive', 'Fallecimiento del titular')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('isOpen', false);

        $pensioner->refresh();
        $beneficiary->refresh();
        $pensionerCredential->refresh();
        $beneficiaryCredential->refresh();

        expect($pensioner->status)->toBe('Baja')
            ->and($pensioner->inactive_date)->toBe('2026-12-10')
            ->and($pensioner->inactive_motive)->toBe('Fallecimiento del titular')
            ->and($pensioner->modified_by)->toBe(mb_substr($user->email, 0, 55))
            ->and($beneficiary->affiliate_status)->toBe('Baja')
            ->and($beneficiary->inactive_date)->toBe('2026-12-10')
            ->and($beneficiary->inactive_motive)->toBe('Fallecimiento del titular')
            ->and($pensionerCredential->credential_status)->toBe('VENCIDA')
            ->and(Carbon::parse($pensionerCredential->expires_at)->toDateString())->toBe(today()->toDateString())
            ->and($beneficiaryCredential->credential_status)->toBe('VENCIDA')
            ->and(Carbon::parse($beneficiaryCredential->expires_at)->toDateString())->toBe(today()->toDateString());

        Livewire::test(Pensioners::class)
            ->call('pensionerDeactivated', 'Baja registrada.')
            ->assertSet('successMessage', 'Baja registrada.');
    } finally {
        DB::rollBack();
    }
});
