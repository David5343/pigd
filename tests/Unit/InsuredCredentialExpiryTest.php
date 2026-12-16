<?php

use App\Livewire\SocioeconomicBenefits\InsuredCredentialsModal;
use App\Models\SocioeconomicBenefits\CredentialInsured;
use App\Models\SocioeconomicBenefits\Insured;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(Tests\TestCase::class);

it('expires an active insured credential and sets its expiration date to today', function () {
    DB::beginTransaction();

    try {
        $user = User::factory()->create();
        $this->actingAs($user);

        foreach ([
            'socioeconomic-benefits.insureds.credentials.view',
            'socioeconomic-benefits.insureds.credentials.expire',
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

        $credential = new CredentialInsured;
        $credential->insured_id = $insured->id;
        $credential->issued_at = now()->subMonth();
        $credential->expires_at = now()->addYear();
        $credential->expiration_types = 'Anual';
        $credential->credential_status = 'VIGENTE';
        $credential->status = 'active';
        $credential->save();

        Livewire::test(InsuredCredentialsModal::class)
            ->call('open', $insured->id)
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
