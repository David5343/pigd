<?php

use App\Livewire\SocioeconomicBenefits\Beneficiaries;
use App\Livewire\SocioeconomicBenefits\BeneficiaryDeactivationForm;
use App\Models\SocioeconomicBenefits\Beneficiary;
use App\Models\SocioeconomicBenefits\CredentialBeneficiary;
use App\Models\SocioeconomicBenefits\Insured;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(Tests\TestCase::class);

function authorizeManualBeneficiaryDeactivation(): User
{
    $user = User::factory()->create();
    test()->actingAs($user);
    $user->givePermissionTo(Permission::firstOrCreate(
        ['name' => 'socioeconomic-benefits.beneficiaries.deactivate', 'guard_name' => 'web'],
        ['category' => 'PrestacionesSocioEconomicas']
    ));

    return $user;
}

function insuredForManualBeneficiaryDeactivation(): Insured
{
    $insured = new Insured;
    $insured->file_number = 'T'.random_int(100000, 999999);
    $insured->name = 'Titular de prueba';
    $insured->last_name_1 = 'Apellido';
    $insured->status = 'active';
    $insured->save();

    return $insured;
}

function beneficiaryForManualDeactivation(Insured $insured, array $attributes = []): Beneficiary
{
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
    foreach ($attributes as $attribute => $value) {
        $beneficiary->{$attribute} = $value;
    }
    $beneficiary->save();

    return $beneficiary;
}

function credentialForManualDeactivation(Beneficiary $beneficiary): CredentialBeneficiary
{
    $credential = new CredentialBeneficiary;
    $credential->beneficiary_id = $beneficiary->id;
    $credential->issued_at = now()->subYear();
    $credential->expires_at = now()->addYear();
    $credential->credential_status = 'VIGENTE';
    $credential->status = 'active';
    $credential->save();

    return $credential;
}

it('directly deactivates an active or pending family member and expires credentials', function () {
    DB::beginTransaction();

    try {
        $user = authorizeManualBeneficiaryDeactivation();
        $insured = insuredForManualBeneficiaryDeactivation();
        $beneficiary = beneficiaryForManualDeactivation($insured, [
            'affiliate_status' => 'Baja por aplicar',
            'relationship' => 'Esposa',
        ]);
        $credential = credentialForManualDeactivation($beneficiary);

        Livewire::test(BeneficiaryDeactivationForm::class)
            ->call('open', $beneficiary->id)
            ->set('inactiveDate', '2026-12-01')
            ->set('inactiveMotive', 'Acta de divorcio')
            ->set('inactiveReference', 'Acta 987')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('isOpen', false);

        $beneficiary->refresh();
        $credential->refresh();

        expect($beneficiary->affiliate_status)->toBe('Baja')
            ->and($beneficiary->inactive_motive)->toBe('Acta de divorcio')
            ->and($beneficiary->inactive_reference)->toBe('Acta 987')
            ->and($beneficiary->modified_by)->toBe($user->email)
            ->and($credential->credential_status)->toBe('VENCIDA')
            ->and(Carbon::parse($credential->expires_at)->toDateString())->toBe(today()->toDateString());

        Livewire::test(Beneficiaries::class)
            ->call('beneficiaryDeactivated', 'Baja directa registrada.')
            ->assertSet('successTitle', 'Familiar dado de baja')
            ->assertSet('successMessage', 'Baja directa registrada.');
    } finally {
        DB::rollBack();
    }
});

it('validates age motives and requires confirmation for a student or disabled child', function () {
    DB::beginTransaction();

    try {
        authorizeManualBeneficiaryDeactivation();
        $insured = insuredForManualBeneficiaryDeactivation();
        $underage = beneficiaryForManualDeactivation($insured, [
            'birthday' => '2009-03-01',
            'is_student' => 'NO',
        ]);

        Livewire::test(BeneficiaryDeactivationForm::class)
            ->call('open', $underage->id)
            ->set('inactiveDate', '2026-03-01')
            ->set('inactiveMotive', 'Mayor de 18 años')
            ->call('save')
            ->assertHasErrors('inactiveMotive');

        $student = beneficiaryForManualDeactivation($insured, [
            'birthday' => '2008-03-01',
            'is_student' => 'SI',
        ]);
        $credential = credentialForManualDeactivation($student);

        Livewire::test(BeneficiaryDeactivationForm::class)
            ->call('open', $student->id)
            ->set('inactiveDate', '2026-03-01')
            ->set('inactiveMotive', 'Mayor de 18 años')
            ->call('save')
            ->assertSet('showAgeConfirmation', true)
            ->assertSee('Revisa las condiciones del familiar')
            ->call('confirmAgeBasedDeactivation')
            ->assertHasNoErrors()
            ->assertSet('isOpen', false);

        expect($student->fresh()->affiliate_status)->toBe('Baja')
            ->and($student->fresh()->inactive_motive)->toBe('Mayor de 18 años')
            ->and($credential->fresh()->credential_status)->toBe('VENCIDA');

        $under25 = beneficiaryForManualDeactivation($insured, [
            'birthday' => '2001-03-02',
        ]);
        Livewire::test(BeneficiaryDeactivationForm::class)
            ->call('open', $under25->id)
            ->set('inactiveDate', '2026-03-01')
            ->set('inactiveMotive', 'Mayor de 25 años')
            ->call('save')
            ->assertHasErrors('inactiveMotive');

        $turns25 = beneficiaryForManualDeactivation($insured, [
            'birthday' => '2001-03-01',
        ]);
        Livewire::test(BeneficiaryDeactivationForm::class)
            ->call('open', $turns25->id)
            ->set('inactiveDate', '2026-03-01')
            ->set('inactiveMotive', 'Mayor de 25 años')
            ->call('save')
            ->assertHasNoErrors();

        expect($turns25->fresh()->affiliate_status)->toBe('Baja');
    } finally {
        DB::rollBack();
    }
});

it('rejects relationship-specific direct deactivation motives for other relationships', function () {
    DB::beginTransaction();

    try {
        authorizeManualBeneficiaryDeactivation();
        $insured = insuredForManualBeneficiaryDeactivation();
        $daughter = beneficiaryForManualDeactivation($insured, ['relationship' => 'Hija']);

        Livewire::test(BeneficiaryDeactivationForm::class)
            ->call('open', $daughter->id)
            ->set('inactiveDate', today()->toDateString())
            ->set('inactiveMotive', 'Acta de divorcio')
            ->call('save')
            ->assertHasErrors('inactiveMotive');
    } finally {
        DB::rollBack();
    }
});
