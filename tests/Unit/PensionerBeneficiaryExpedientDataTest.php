<?php

use App\Livewire\SocioeconomicBenefits\PensionerBeneficiaryExpedientModal;
use App\Models\SocioeconomicBenefits\CredentialPensionerBeneficiary;
use App\Models\SocioeconomicBenefits\Pensioner;
use App\Models\SocioeconomicBenefits\PensionerBeneficiary;
use App\Models\User;
use App\Services\SocioeconomicBenefits\PensionerBeneficiaryExpedientData;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(Tests\TestCase::class);

it('shows the linked pensioner and authorized photo and history without exposing them to other roles', function () {
    DB::beginTransaction();
    config(['institutional_notice.enabled' => false]);
    $root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'pigd-expedient-fam-pensionados-'.bin2hex(random_bytes(8));
    mkdir($root);
    config()->set('credential_media.pensioner_beneficiary_photo_root', $root);

    try {
        $user = User::factory()->create();
        $this->actingAs($user);

        $pensioner = new Pensioner;
        $pensioner->noi_number = 'N'.random_int(1000000, 9999999);
        $pensioner->name = 'Pensionado';
        $pensioner->last_name_1 = 'Prueba';
        $pensioner->status = 'Activo';
        $pensioner->save();

        $beneficiary = new PensionerBeneficiary;
        $beneficiary->pensioner_id = $pensioner->id;
        $beneficiary->file_number = 'B'.random_int(1000000, 9999999);
        $beneficiary->name = 'Familiar';
        $beneficiary->last_name_1 = 'Ejemplo';
        $beneficiary->birthday = '2000-03-04';
        $beneficiary->address = 'Domicilio de prueba';
        $beneficiary->disabled_person = 'NO';
        $beneficiary->affiliate_status = 'Activo';
        $beneficiary->status = 'active';
        $beneficiary->save();

        $credential = new CredentialPensionerBeneficiary;
        $credential->beneficiary_id = $beneficiary->id;
        $credential->issued_at = '2025-06-01 10:00:00';
        $credential->expires_at = '2026-06-01 23:59:00';
        $credential->credential_status = 'VENCIDA';
        $credential->status = 'inactive';
        $credential->save();

        file_put_contents($root.DIRECTORY_SEPARATOR.$beneficiary->file_number.'.jpg', 'foto de prueba');

        $modal = new PensionerBeneficiaryExpedientModal;
        expect(fn () => $modal->open($beneficiary->id))->toThrow(HttpException::class);

        $data = app(PensionerBeneficiaryExpedientData::class)->forId($beneficiary->id);
        expect($data['nombreFamiliar'])->toBe('Ejemplo Familiar')
            ->and($data['datosPensionado']['Nombre del pensionado'])->toBe('Prueba Pensionado')
            ->and($data['datosPensionado']['Número de pensión (NOI)'])->toBe($pensioner->noi_number)
            ->and($data['datosPersonales']['Fecha de nacimiento'])->toBe('04/03/2000')
            ->and($data['fotoDisponible'])->toBeFalse()
            ->and($data['credenciales'])->toBe([]);

        $showPermission = Permission::firstOrCreate(
            ['name' => 'socioeconomic-benefits.pensioner-beneficiaries.show', 'guard_name' => 'web'],
            ['category' => 'PrestacionesSocioEconomicas']
        );
        $user->givePermissionTo($showPermission);
        $modal->open($beneficiary->id);
        expect($modal->isOpen)->toBeTrue()
            ->and($modal->expediente['fotoDisponible'])->toBeTrue()
            ->and($modal->expediente['credenciales'])->toBe([]);

        $this->get(route('socioeconomic-benefits.pensioner-beneficiaries.expedient', $beneficiary->id))
            ->assertOk()
            ->assertSee('<title>Abrir expediente electrónico | PIGD</title>', false);

        $page = new PensionerBeneficiaryExpedientModal;
        $page->mount($beneficiary->id);
        expect($page->isPage)->toBeTrue()
            ->and($page->isOpen)->toBeTrue()
            ->and($page->expediente['id'])->toBe($beneficiary->id);

        foreach ([
            'socioeconomic-benefits.pensioner-beneficiaries.photo',
            'socioeconomic-benefits.pensioner-beneficiaries.credentials.view',
        ] as $name) {
            $permission = Permission::firstOrCreate(
                ['name' => $name, 'guard_name' => 'web'],
                ['category' => 'PrestacionesSocioEconomicas']
            );
            $user->givePermissionTo($permission);
        }

        $modal->open($beneficiary->id);
        expect($modal->isOpen)->toBeTrue()
            ->and($modal->expediente['fotoDisponible'])->toBeTrue()
            ->and($modal->expediente['credenciales'][0]['numero'])->toBe($credential->id);
        $modal->close();

        $pensioner->deleted_at = now();
        $pensioner->save();
        expect(app(PensionerBeneficiaryExpedientData::class)->forId($beneficiary->id)['datosPensionado'])
            ->toBe([]);

        $beneficiary->deleted_at = now();
        $beneficiary->save();
        expect(fn () => app(PensionerBeneficiaryExpedientData::class)->forId($beneficiary->id))
            ->toThrow(ModelNotFoundException::class);
    } finally {
        DB::rollBack();
        if (isset($beneficiary) && is_file($root.DIRECTORY_SEPARATOR.$beneficiary->file_number.'.jpg')) {
            unlink($root.DIRECTORY_SEPARATOR.$beneficiary->file_number.'.jpg');
        }
        rmdir($root);
    }
});
