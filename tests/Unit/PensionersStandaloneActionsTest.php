<?php

use App\Models\SocioeconomicBenefits\Pensioner;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

uses(Tests\TestCase::class);

it('renders permission-gated pensioner action links on the original listing route', function () {
    DB::beginTransaction();
    config(['institutional_notice.enabled' => false]);

    try {
        $user = User::factory()->create();
        $this->actingAs($user);

        $abilities = [
            'socioeconomic-benefits.pensioners.index',
            'socioeconomic-benefits.pensioners.create',
            'socioeconomic-benefits.pensioners.edit',
            'socioeconomic-benefits.pensioners.photo.capture',
            'socioeconomic-benefits.pensioners.signature.capture',
            'socioeconomic-benefits.pensioners.families.view',
            'socioeconomic-benefits.pensioners.credentials.view',
            'socioeconomic-benefits.pensioners.show',
            'socioeconomic-benefits.pensioners.expedient.pdf',
            'socioeconomic-benefits.pensioners.deactivate',
        ];
        foreach ($abilities as $ability) {
            $user->givePermissionTo(Permission::firstOrCreate(
                ['name' => $ability, 'guard_name' => 'web'],
                ['category' => 'PrestacionesSocioEconomicas']
            ));
        }

        $pensioner = new Pensioner;
        $pensioner->noi_number = 'P'.random_int(100000, 999999);
        $pensioner->name = 'Pensionado';
        $pensioner->last_name_1 = 'Prueba';
        $pensioner->status = 'Activo';
        $pensioner->save();

        $this->get(route('socioeconomic-benefits.pensioners.index'))
            ->assertOk()
            ->assertDontSee('pigd-pensioners-list', false)
            ->assertDontSee('pensioner-signature-updated-cross-tab', false)
            ->assertSee('title="Abrir alta de pensionado en una pestaña nueva"', false)
            ->assertSee('title="Editar pensionado"', false)
            ->assertSee('title="Tomar fotografía"', false)
            ->assertSee('title="Capturar firma"', false)
            ->assertSee('title="Ver familiares vinculados"', false)
            ->assertSee('title="Ver historial de credenciales"', false)
            ->assertSee('title="Abrir expediente electrónico"', false)
            ->assertSee('title="Imprimir expediente"', false)
            ->assertSee('title="Dar de baja al pensionado"', false)
            ->assertSee('target="_blank"', false)
            ->assertDontSee('Gestionar pensionado', false);
    } finally {
        DB::rollBack();
    }
});

it('serves each standalone pensioner action page and the nested credential page', function () {
    DB::beginTransaction();
    config(['institutional_notice.enabled' => false]);

    try {
        $user = User::factory()->create();
        $this->actingAs($user);
        foreach ([
            'socioeconomic-benefits.pensioners.create',
            'socioeconomic-benefits.pensioners.edit',
            'socioeconomic-benefits.pensioners.photo.capture',
            'socioeconomic-benefits.pensioners.signature.capture',
            'socioeconomic-benefits.pensioners.families.view',
            'socioeconomic-benefits.pensioners.credentials.view',
            'socioeconomic-benefits.pensioners.credentials.issue',
            'socioeconomic-benefits.pensioners.show',
            'socioeconomic-benefits.pensioners.deactivate',
        ] as $ability) {
            $user->givePermissionTo(Permission::firstOrCreate(
                ['name' => $ability, 'guard_name' => 'web'],
                ['category' => 'PrestacionesSocioEconomicas']
            ));
        }

        $pensioner = new Pensioner;
        $pensioner->noi_number = 'P'.random_int(100000, 999999);
        $pensioner->name = 'Pensionado';
        $pensioner->last_name_1 = 'Prueba';
        $pensioner->status = 'Activo';
        $pensioner->save();

        $pages = [
            ['socioeconomic-benefits.pensioners.edit-page', 'Editar pensionado | PIGD'],
            ['socioeconomic-benefits.pensioners.photo.capture-page', 'Tomar fotografía | PIGD'],
            ['socioeconomic-benefits.pensioners.signature.capture-page', 'Capturar firma | PIGD'],
            ['socioeconomic-benefits.pensioners.families', 'Ver familiares vinculados | PIGD'],
            ['socioeconomic-benefits.pensioners.credentials.history', 'Ver historial de credenciales | PIGD'],
            ['socioeconomic-benefits.pensioners.credentials.create-page', 'Nueva credencial | PIGD'],
            ['socioeconomic-benefits.pensioners.expedient', 'Abrir expediente electrónico | PIGD'],
            ['socioeconomic-benefits.pensioners.deactivate-page', 'Dar de baja al pensionado | PIGD'],
        ];

        $this->get(route('socioeconomic-benefits.pensioners.create-page'))
            ->assertOk()
            ->assertDontSee('pigd-pensioners-list', false)
            ->assertSee('<title>Nuevo pensionado | PIGD</title>', false);

        foreach ($pages as [$routeName, $title]) {
            $response = $this->get(route($routeName, $pensioner->id))
                ->assertOk()
                ->assertDontSee('pigd-pensioners-list', false)
                ->assertSee("<title>{$title}</title>", false);

            if ($routeName === 'socioeconomic-benefits.pensioners.signature.capture-page') {
                $response->assertSee('vendor/sigweb/SigWebTablet.js', false)
                    ->assertSee('x-data="signatureCapture"', false)
                    ->assertSee('wire:ignore', false)
                    ->assertSee('x-ref="signatureCanvas" width="640" height="220"', false);
            }
        }
    } finally {
        DB::rollBack();
    }
});
