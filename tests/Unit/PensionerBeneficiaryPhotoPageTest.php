<?php

use App\Livewire\SocioeconomicBenefits\PensionerBeneficiaryPhotoCapture;
use App\Models\SocioeconomicBenefits\PensionerBeneficiary;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

uses(Tests\TestCase::class);

it('opens the photo capture component as a standalone page while keeping modal mode available', function () {
    DB::beginTransaction();
    config(['institutional_notice.enabled' => false]);

    try {
        $user = User::factory()->create();
        $this->actingAs($user);
        $permission = Permission::firstOrCreate(
            ['name' => 'socioeconomic-benefits.pensioner-beneficiaries.photo.capture', 'guard_name' => 'web'],
            ['category' => 'PrestacionesSocioEconomicas']
        );
        $user->givePermissionTo($permission);

        $beneficiary = new PensionerBeneficiary;
        $beneficiary->file_number = 'B'.random_int(1000000, 9999999);
        $beneficiary->name = 'Familiar';
        $beneficiary->last_name_1 = 'Prueba';
        $beneficiary->affiliate_status = 'Activo';
        $beneficiary->status = 'active';
        $beneficiary->save();

        $page = new PensionerBeneficiaryPhotoCapture;
        $page->mount($beneficiary->id);
        expect($page->isPage)->toBeTrue()
            ->and($page->isOpen)->toBeTrue()
            ->and($page->familiar['id'])->toBe($beneficiary->id);

        $this->get(route('socioeconomic-benefits.pensioner-beneficiaries.photo.capture-page', $beneficiary->id))
            ->assertOk()
            ->assertSee('<title>Tomar fotografía | PIGD</title>', false)
            ->assertSee('Guardar fotografía');

        $modal = new PensionerBeneficiaryPhotoCapture;
        $modal->open($beneficiary->id);
        expect($modal->isPage)->toBeFalse()
            ->and($modal->isOpen)->toBeTrue();
    } finally {
        DB::rollBack();
    }
});
