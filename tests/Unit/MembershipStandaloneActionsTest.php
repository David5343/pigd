<?php

use App\Models\SocioeconomicBenefits\Insured;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

uses(Tests\TestCase::class);

function insuredForStandaloneActions(): Insured
{
    $insured = new Insured;
    $insured->file_number = 'T'.random_int(100000, 999999);
    $insured->name = 'Titular de prueba';
    $insured->last_name_1 = 'Apellido';
    $insured->status = 'active';
    $insured->save();

    return $insured;
}

function authorizeInsuredStandaloneActions(User $user): void
{
    foreach ([
        'socioeconomic-benefits.insureds.index',
        'socioeconomic-benefits.insureds.create',
        'socioeconomic-benefits.insureds.edit',
        'socioeconomic-benefits.insureds.photo.capture',
        'socioeconomic-benefits.insureds.signature.capture',
        'socioeconomic-benefits.insureds.families.view',
        'socioeconomic-benefits.insureds.credentials.view',
        'socioeconomic-benefits.insureds.credentials.issue',
        'socioeconomic-benefits.insureds.show',
        'socioeconomic-benefits.insureds.expedient.pdf',
        'socioeconomic-benefits.insureds.deactivate',
    ] as $ability) {
        $user->givePermissionTo(Permission::firstOrCreate(
            ['name' => $ability, 'guard_name' => 'web'],
            ['category' => 'PrestacionesSocioEconomicas']
        ));
    }
}

it('renders permission-gated icon links on the original insured listing', function () {
    DB::beginTransaction();
    config(['institutional_notice.enabled' => false]);

    try {
        $user = User::factory()->create();
        $this->actingAs($user);
        authorizeInsuredStandaloneActions($user);
        $insured = insuredForStandaloneActions();

        $this->get(route('socioeconomic-benefits.insureds.index'))
            ->assertOk()
            ->assertSee('title="Editar titular"', false)
            ->assertSee('title="Tomar fotografía"', false)
            ->assertSee('title="Capturar firma"', false)
            ->assertSee('title="Ver familiares vinculados"', false)
            ->assertSee('title="Ver historial de credenciales"', false)
            ->assertSee('title="Abrir expediente electrónico"', false)
            ->assertSee('title="Imprimir expediente"', false)
            ->assertSee('title="Dar de baja al titular"', false)
            ->assertSee('title="Abrir alta de titular en una pestaña nueva"', false)
            ->assertSee(route('socioeconomic-benefits.insureds.edit-page', $insured->id), false)
            ->assertSee('target="_blank"', false)
            ->assertDontSee('Gestionar titular', false);
    } finally {
        DB::rollBack();
    }
});

it('serves each standalone insured action page including nested credential creation', function () {
    DB::beginTransaction();
    config(['institutional_notice.enabled' => false]);

    try {
        $user = User::factory()->create();
        $this->actingAs($user);
        authorizeInsuredStandaloneActions($user);
        $insured = insuredForStandaloneActions();

        $pages = [
            ['socioeconomic-benefits.insureds.edit-page', 'Editar titular | PIGD'],
            ['socioeconomic-benefits.insureds.photo.capture-page', 'Tomar fotografía | PIGD'],
            ['socioeconomic-benefits.insureds.signature.capture-page', 'Capturar firma | PIGD'],
            ['socioeconomic-benefits.insureds.families-page', 'Ver familiares vinculados | PIGD'],
            ['socioeconomic-benefits.insureds.credentials.history', 'Ver historial de credenciales | PIGD'],
            ['socioeconomic-benefits.insureds.credentials.create-page', 'Nueva credencial | PIGD'],
            ['socioeconomic-benefits.insureds.expedient-page', 'Abrir expediente electrónico | PIGD'],
            ['socioeconomic-benefits.insureds.deactivate-page', 'Dar de baja al titular | PIGD'],
        ];

        foreach ($pages as [$routeName, $title]) {
            $response = $this->get(route($routeName, $insured->id))
                ->assertOk()
                ->assertSee("<title>{$title}</title>", false);

            if ($routeName === 'socioeconomic-benefits.insureds.signature.capture-page') {
                $response->assertSee('vendor/sigweb/SigWebTablet.js', false)
                    ->assertSee('x-data="signatureCapture"', false)
                    ->assertSee('wire:ignore', false)
                    ->assertSee('x-ref="signatureCanvas" width="640" height="220"', false);
            }
        }

        $this->get(route('socioeconomic-benefits.insureds.create-page'))
            ->assertOk()
            ->assertSee('<title>Nuevo titular | PIGD</title>', false);
    } finally {
        DB::rollBack();
    }
});
