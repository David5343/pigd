<?php

use App\Livewire\SocioeconomicBenefits\PensionerCredentialsModal;
use App\Models\SocioeconomicBenefits\CredentialPensioner;
use App\Models\SocioeconomicBenefits\Pensioner;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(Tests\TestCase::class);

it('expires an active pensioner credential and sets its expiration date to today', function () {
    DB::beginTransaction();

    try {
        $user = User::factory()->create();
        $this->actingAs($user);

        foreach ([
            'socioeconomic-benefits.pensioners.credentials.view',
            'socioeconomic-benefits.pensioners.credentials.expire',
        ] as $permission) {
            $user->givePermissionTo(Permission::firstOrCreate(
                ['name' => $permission, 'guard_name' => 'web'],
                ['category' => 'PrestacionesSocioEconomicas']
            ));
        }

        $pensioner = new Pensioner;
        $pensioner->noi_number = 'E'.random_int(100000, 999999);
        $pensioner->name = 'Pensionado de prueba';
        $pensioner->last_name_1 = 'Apellido';
        $pensioner->status = 'Activo';
        $pensioner->save();

        $credential = new CredentialPensioner;
        $credential->pensioner_id = $pensioner->id;
        $credential->issued_at = now()->subMonth();
        $credential->expires_at = now()->addYear();
        $credential->credential_status = 'VIGENTE';
        $credential->status = 'active';
        $credential->save();

        Livewire::test(PensionerCredentialsModal::class)
            ->call('open', $pensioner->id)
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
