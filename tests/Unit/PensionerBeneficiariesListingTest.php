<?php

use App\Models\SocioeconomicBenefits\PensionerBeneficiary;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

uses(Tests\TestCase::class);

it('renders the action-icon list on the original route without the manage card', function () {
    DB::beginTransaction();
    config(['institutional_notice.enabled' => false]);

    try {
        $user = User::factory()->create();
        $this->actingAs($user);

        foreach ([
            'index',
            'edit',
            'photo.capture',
            'credentials.view',
            'show',
            'expedient.pdf',
        ] as $action) {
            $user->givePermissionTo(Permission::firstOrCreate(
                ['name' => 'socioeconomic-benefits.pensioner-beneficiaries.'.$action, 'guard_name' => 'web'],
                ['category' => 'PrestacionesSocioEconomicas']
            ));
        }

        $beneficiary = new PensionerBeneficiary;
        $beneficiary->file_number = 'B'.random_int(1000000, 9999999);
        $beneficiary->name = 'Familiar';
        $beneficiary->last_name_1 = 'Prueba';
        $beneficiary->affiliate_status = 'Activo';
        $beneficiary->status = 'active';
        $beneficiary->save();

        $this->get(route('socioeconomic-benefits.pensioner-beneficiaries.index'))
            ->assertOk()
            ->assertSee('title="Editar familiar"', false)
            ->assertSee('title="Tomar fotografía"', false)
            ->assertSee('title="Ver historial de credenciales"', false)
            ->assertSee('title="Abrir expediente electrónico"', false)
            ->assertSee('title="Imprimir expediente"', false)
            ->assertDontSee('Gestionar');
    } finally {
        DB::rollBack();
    }
});
