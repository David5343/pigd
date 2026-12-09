<?php

use App\Http\Controllers\SocioeconomicBenefits\ExpedientPdfController;
use App\Models\SocioeconomicBenefits\Beneficiary;
use App\Models\SocioeconomicBenefits\Insured;
use App\Models\SocioeconomicBenefits\Pensioner;
use App\Models\SocioeconomicBenefits\PensionerBeneficiary;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

uses(Tests\TestCase::class);

it('generates portrait letter PDFs for all four beneficiary types with the dedicated permission', function () {
    DB::beginTransaction();

    try {
        $user = User::factory()->create();
        $permission = Permission::firstOrCreate(
            ['name' => 'socioeconomic-benefits.expedients.pdf', 'guard_name' => 'web'],
            ['category' => 'PrestacionesSocioEconomicas']
        );
        $user->givePermissionTo($permission);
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
            ['insured', $insured->id],
            ['beneficiary', $beneficiary->id],
            ['pensioner', $pensioner->id],
            ['pensioner-beneficiary', $pensionerBeneficiary->id],
        ] as [$type, $id]) {
            $response = app(ExpedientPdfController::class)->show($type, $id);

            expect($response->headers->get('content-type'))->toContain('application/pdf')
                ->and($response->headers->get('cache-control'))->toContain('private')
                ->and(substr($response->getContent(), 0, 4))->toBe('%PDF');
        }
    } finally {
        DB::rollBack();
    }
});

it('blocks PDF generation when the user does not have the dedicated permission', function () {
    $this->actingAs(User::factory()->create());

    try {
        app(ExpedientPdfController::class)->show('insured', 1);
        $this->fail('Se esperaba una respuesta HTTP 403.');
    } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
        expect($exception->getStatusCode())->toBe(403);
    }
});
