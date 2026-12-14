<?php

use App\Http\Controllers\SocioeconomicBenefits\ExpedientPdfController;
use App\Models\SocioeconomicBenefits\Beneficiary;
use App\Models\SocioeconomicBenefits\Insured;
use App\Models\SocioeconomicBenefits\Pensioner;
use App\Models\SocioeconomicBenefits\PensionerBeneficiary;
use App\Models\User;
use Database\Seeders\SocioeconomicBenefitsPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

uses(Tests\TestCase::class);

it('generates portrait letter PDFs for each beneficiary type with its specific permission', function () {
    DB::beginTransaction();

    try {
        $user = User::factory()->create();
        $this->actingAs($user);

        $insured = new Insured;
        $insured->file_number = 'T'.random_int(1000000, 9999999);
        $insured->last_name_1 = 'Prueba';
        $insured->name = 'Titular';
        $insured->status = 'active';
        $insured->save();

        $beneficiary = new Beneficiary;
        $beneficiary->file_number = 'F'.random_int(1000000, 9999999);
        $beneficiary->last_name_1 = 'Prueba';
        $beneficiary->name = 'Familiar';
        $beneficiary->disabled_person = 'NO';
        $beneficiary->status = 'active';
        $beneficiary->save();

        $pensioner = new Pensioner;
        $pensioner->noi_number = 'N'.random_int(1000000, 9999999);
        $pensioner->last_name_1 = 'Prueba';
        $pensioner->name = 'Pensionado';
        $pensioner->status = 'Activo';
        $pensioner->save();

        $pensionerBeneficiary = new PensionerBeneficiary;
        $pensionerBeneficiary->file_number = 'B'.random_int(1000000, 9999999);
        $pensionerBeneficiary->last_name_1 = 'Prueba';
        $pensionerBeneficiary->name = 'Familiar pensionado';
        $pensionerBeneficiary->disabled_person = 'NO';
        $pensionerBeneficiary->affiliate_status = 'Activo';
        $pensionerBeneficiary->status = 'active';
        $pensionerBeneficiary->save();

        foreach ([
            ['insured', $insured->id, 'socioeconomic-benefits.insureds.expedient.pdf'],
            ['beneficiary', $beneficiary->id, 'socioeconomic-benefits.beneficiaries.expedient.pdf'],
            ['pensioner', $pensioner->id, 'socioeconomic-benefits.pensioners.expedient.pdf'],
            ['pensioner-beneficiary', $pensionerBeneficiary->id, 'socioeconomic-benefits.pensioner-beneficiaries.expedient.pdf'],
        ] as [$type, $id, $permissionName]) {
            $user->givePermissionTo(Permission::firstOrCreate(
                ['name' => $permissionName, 'guard_name' => 'web'],
                ['category' => 'PrestacionesSocioEconomicas']
            ));

            $response = app(ExpedientPdfController::class)->show($type, $id);

            expect($response->headers->get('content-type'))->toContain('application/pdf')
                ->and($response->headers->get('cache-control'))->toContain('private')
                ->and(substr($response->getContent(), 0, 4))->toBe('%PDF');
        }

        $user->revokePermissionTo('socioeconomic-benefits.beneficiaries.expedient.pdf');

        try {
            app(ExpedientPdfController::class)->show('beneficiary', $beneficiary->id);
            $this->fail('El permiso de otro tipo de derechohabiente no debe autorizar este PDF.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            expect($exception->getStatusCode())->toBe(403);
        }
    } finally {
        DB::rollBack();
    }
});

it('blocks PDF generation when the user lacks the permission for that beneficiary type', function () {
    $this->actingAs(User::factory()->create());

    try {
        app(ExpedientPdfController::class)->show('insured', 1);
        $this->fail('Se esperaba una respuesta HTTP 403.');
    } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
        expect($exception->getStatusCode())->toBe(403);
    }
});

it('migrates assignments from the former shared permission to all four type-specific permissions', function () {
    DB::beginTransaction();

    try {
        $user = User::factory()->create();
        $legacyPermission = Permission::firstOrCreate(
            ['name' => 'socioeconomic-benefits.expedients.pdf', 'guard_name' => 'web'],
            ['category' => 'PrestacionesSocioEconomicas']
        );
        $user->givePermissionTo($legacyPermission);

        app(SocioeconomicBenefitsPermissionsSeeder::class)->run();

        $user->refresh();

        expect($user->can('socioeconomic-benefits.insureds.expedient.pdf'))->toBeTrue()
            ->and($user->can('socioeconomic-benefits.beneficiaries.expedient.pdf'))->toBeTrue()
            ->and($user->can('socioeconomic-benefits.pensioners.expedient.pdf'))->toBeTrue()
            ->and($user->can('socioeconomic-benefits.pensioner-beneficiaries.expedient.pdf'))->toBeTrue()
            ->and(Permission::query()->where('name', 'socioeconomic-benefits.expedients.pdf')->exists())->toBeFalse();
    } finally {
        DB::rollBack();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
});
