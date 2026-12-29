<?php

use App\Models\SocioeconomicBenefits\Beneficiary;
use App\Models\SocioeconomicBenefits\Insured;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

uses(Tests\TestCase::class);

function familyForStandaloneActions(): Beneficiary
{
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

    return $beneficiary;
}

function authorizeBeneficiaryStandaloneActions(User $user): void
{
    foreach ([
        'socioeconomic-benefits.beneficiaries.index',
        'socioeconomic-benefits.beneficiaries.create',
        'socioeconomic-benefits.beneficiaries.edit',
        'socioeconomic-benefits.beneficiaries.photo.capture',
        'socioeconomic-benefits.beneficiaries.credentials.view',
        'socioeconomic-benefits.beneficiaries.credentials.issue',
        'socioeconomic-benefits.beneficiaries.show',
        'socioeconomic-benefits.beneficiaries.expedient.pdf',
        'socioeconomic-benefits.beneficiaries.deactivate',
    ] as $ability) {
        $user->givePermissionTo(Permission::firstOrCreate(
            ['name' => $ability, 'guard_name' => 'web'],
            ['category' => 'PrestacionesSocioEconomicas']
        ));
    }
}

it('renders permission-gated icon links on the original family listing', function () {
    DB::beginTransaction();
    config(['institutional_notice.enabled' => false]);

    try {
        $user = User::factory()->create();
        $this->actingAs($user);
        authorizeBeneficiaryStandaloneActions($user);
        $beneficiary = familyForStandaloneActions();

        $this->get(route('socioeconomic-benefits.beneficiaries.index'))
            ->assertOk()
            ->assertSee('title="Abrir alta de familiar en una pestaña nueva"', false)
            ->assertSee('title="Editar familiar"', false)
            ->assertSee('title="Tomar fotografía"', false)
            ->assertSee('title="Ver historial de credenciales"', false)
            ->assertSee('title="Abrir expediente electrónico"', false)
            ->assertSee('title="Imprimir expediente"', false)
            ->assertSee('title="Dar de baja al familiar"', false)
            ->assertSee(route('socioeconomic-benefits.beneficiaries.edit-page', $beneficiary->id), false)
            ->assertSee('target="_blank"', false)
            ->assertDontSee('Gestionar familiar', false);
    } finally {
        DB::rollBack();
    }
});

it('serves each standalone family action page including nested credential creation', function () {
    DB::beginTransaction();
    config(['institutional_notice.enabled' => false]);

    try {
        $user = User::factory()->create();
        $this->actingAs($user);
        authorizeBeneficiaryStandaloneActions($user);
        $beneficiary = familyForStandaloneActions();

        $pages = [
            ['socioeconomic-benefits.beneficiaries.edit-page', 'Editar familiar | PIGD'],
            ['socioeconomic-benefits.beneficiaries.photo.capture-page', 'Tomar fotografía | PIGD'],
            ['socioeconomic-benefits.beneficiaries.credentials.history', 'Ver historial de credenciales | PIGD'],
            ['socioeconomic-benefits.beneficiaries.credentials.create-page', 'Nueva credencial | PIGD'],
            ['socioeconomic-benefits.beneficiaries.expedient-page', 'Abrir expediente electrónico | PIGD'],
            ['socioeconomic-benefits.beneficiaries.deactivate-page', 'Dar de baja al familiar | PIGD'],
        ];

        $this->get(route('socioeconomic-benefits.beneficiaries.create-page'))
            ->assertOk()
            ->assertSee('<title>Nuevo familiar | PIGD</title>', false);

        foreach ($pages as [$routeName, $title]) {
            $this->get(route($routeName, $beneficiary->id))
                ->assertOk()
                ->assertSee("<title>{$title}</title>", false);
        }
    } finally {
        DB::rollBack();
    }
});
