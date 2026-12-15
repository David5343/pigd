<?php

use App\Livewire\SocioeconomicBenefits\DeactivationForm;
use App\Livewire\SocioeconomicBenefits\Membership;
use App\Models\Catalogs\AffiliationStatus;
use App\Models\SocioeconomicBenefits\Beneficiary;
use App\Models\SocioeconomicBenefits\CredentialInsured;
use App\Models\SocioeconomicBenefits\Insured;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(Tests\TestCase::class);

function authorizeDeactivation(string ...$permissions): User
{
    $user = User::factory()->create();
    test()->actingAs($user);

    foreach ($permissions as $permission) {
        $user->givePermissionTo(Permission::firstOrCreate(
            ['name' => $permission, 'guard_name' => 'web'],
            ['category' => 'PrestacionesSocioEconomicas']
        ));
    }

    return $user;
}

function affiliationStatusForDeactivation(string $name): AffiliationStatus
{
    $status = new AffiliationStatus;
    $status->name = $name;
    $status->save();

    return $status;
}

function insuredForDeactivation(AffiliationStatus $status): Insured
{
    $insured = new Insured;
    $insured->file_number = 'T'.random_int(100000, 999999);
    $insured->name = 'Titular de prueba';
    $insured->last_name_1 = 'Apellido';
    $insured->affiliation_status_id = $status->id;
    $insured->status = 'active';
    $insured->save();

    return $insured;
}

function beneficiaryForDeactivation(Insured $insured): Beneficiary
{
    $beneficiary = new Beneficiary;
    $beneficiary->insured_id = $insured->id;
    $beneficiary->file_number = 'F'.random_int(100000, 999999);
    $beneficiary->name = 'Familiar de prueba';
    $beneficiary->last_name_1 = 'Apellido';
    $beneficiary->relationship = 'Hija';
    $beneficiary->disabled_person = 'NO';
    $beneficiary->affiliate_status = 'Activo';
    $beneficiary->status = 'active';
    $beneficiary->save();

    return $beneficiary;
}

it('gives a deceased insured an immediate baja and credential expiry while dependents stay pending', function () {
    DB::beginTransaction();

    try {
        $user = authorizeDeactivation('socioeconomic-benefits.insureds.deactivate');
        $activeStatus = affiliationStatusForDeactivation('Activo');
        affiliationStatusForDeactivation('Baja');
        affiliationStatusForDeactivation('Baja por aplicar');
        $insured = insuredForDeactivation($activeStatus);
        $beneficiary = beneficiaryForDeactivation($insured);
        $previouslyInactiveBeneficiary = beneficiaryForDeactivation($insured);
        $previouslyInactiveBeneficiary->affiliate_status = 'Baja';
        $previouslyInactiveBeneficiary->save();

        $credential = new CredentialInsured;
        $credential->insured_id = $insured->id;
        $credential->issued_at = now()->subYear();
        $credential->expires_at = now()->addYear();
        $credential->credential_status = 'VIGENTE';
        $credential->status = 'active';
        $credential->save();

        Livewire::test(DeactivationForm::class)
            ->call('openForInsured', $insured->id)
            ->assertSee('60 días naturales')
            ->set('inactiveDate', '2026-12-01')
            ->set('inactiveDateDependency', '2026-12-02')
            ->set('inactiveMotive', 'Motivo no permitido')
            ->call('save')
            ->assertHasErrors('inactiveMotive');

        Livewire::test(DeactivationForm::class)
            ->call('openForInsured', $insured->id)
            ->set('inactiveDate', '2026-12-01')
            ->set('inactiveDateDependency', '2026-12-02')
            ->set('inactiveMotive', 'Defunción')
            ->set('inactiveReference', 'Acta 123')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('isOpen', false);

        $insured->refresh();
        $beneficiary->refresh();
        $credential->refresh();

        expect($insured->affiliationStatus?->name)->toBe('Baja')
            ->and($insured->inactive_motive)->toBe('Defunción')
            ->and($insured->inactive_reference)->toBe('Acta 123')
            ->and($insured->modified_by)->toBe($user->email)
            ->and($beneficiary->affiliate_status)->toBe('Baja por aplicar')
            ->and($beneficiary->inactive_motive)->toBe('Defunción del titular')
            ->and($previouslyInactiveBeneficiary->fresh()->affiliate_status)->toBe('Baja por aplicar')
            ->and($credential->credential_status)->toBe('VENCIDA')
            ->and(Carbon::parse($credential->expires_at)->toDateString())->toBe(today()->toDateString());

        $summary = [
            [
                'type' => 'Titular',
                'file_number' => $insured->file_number,
                'full_name' => 'Apellido Titular de prueba',
                'status' => 'Baja',
            ],
            [
                'type' => 'Familiar',
                'file_number' => $beneficiary->file_number,
                'full_name' => 'Apellido Familiar de prueba',
                'status' => 'Baja por aplicar',
            ],
            [
                'type' => 'Familiar',
                'file_number' => $previouslyInactiveBeneficiary->file_number,
                'full_name' => 'Apellido Familiar de prueba',
                'status' => 'Baja por aplicar',
            ],
        ];

        Livewire::test(Membership::class)
            ->call('insuredDeactivated', 'La baja se registró correctamente para 3 registro(s).', $summary)
            ->assertSet('successRows', $summary)
            ->assertSee($beneficiary->file_number)
            ->assertSee('Apellido Familiar de prueba');
    } finally {
        DB::rollBack();
    }
});
