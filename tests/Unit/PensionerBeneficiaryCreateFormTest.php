<?php

use App\Livewire\SocioeconomicBenefits\PensionerBeneficiaries;
use App\Livewire\SocioeconomicBenefits\PensionerBeneficiaryCreateForm;
use App\Models\SocioeconomicBenefits\Pensioner;
use App\Models\SocioeconomicBenefits\PensionerBeneficiary;
use App\Models\User;
use App\Services\SocioeconomicBenefits\PensionerBeneficiaryFileNumberAllocator;
use App\Services\SocioeconomicBenefits\PensionerBeneficiaryExpedientData;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(Tests\TestCase::class);

function pensionerForFamilyCreation(string $status = 'Activo'): Pensioner
{
    $pensioner = new Pensioner;
    $pensioner->noi_number = 'N'.random_int(1000000, 9999999);
    $pensioner->name = 'Pensionado';
    $pensioner->last_name_1 = 'Prueba';
    $pensioner->status = $status;
    $pensioner->save();

    return $pensioner;
}

function authorizePensionerFamilyCreation(Tests\TestCase $test): User
{
    $user = User::factory()->create();
    $test->actingAs($user);
    $user->givePermissionTo(Permission::firstOrCreate(
        ['name' => 'socioeconomic-benefits.pensioner-beneficiaries.create', 'guard_name' => 'web'],
        ['category' => 'PrestacionesSocioEconomicas']
    ));

    return $user;
}

it('creates a family member linked to an active pensioner with a reserved B folio', function () {
    DB::beginTransaction();

    try {
        $user = authorizePensionerFamilyCreation($this);
        $pensioner = pensionerForFamilyCreation();
        $form = Livewire::test(PensionerBeneficiaryCreateForm::class)
            ->call('open')
            ->call('selectPensioner', $pensioner->id)
            ->set('last_name_1', 'López')
            ->set('last_name_2', 'Pérez')
            ->set('name', 'María')
            ->set('sex', 'Mujer')
            ->set('curp', 'LOPM000101MCSXXX01')
            ->set('disabled_person', 'NO')
            ->set('is_student', 'SI')
            ->set('relationship', 'Hija')
            ->call('saveFamily')
            ->assertHasNoErrors()
            ->assertSet('isOpen', false);

        $beneficiary = PensionerBeneficiary::query()->where('pensioner_id', $pensioner->id)->firstOrFail();
        expect($beneficiary->file_number)->toMatch('/^B[0-9]{6}$/')
            ->and($beneficiary->name)->toBe('María')
            ->and($beneficiary->curp)->toBe('LOPM000101MCSXXX01')
            ->and($beneficiary->is_student)->toBe('SI')
            ->and(app(PensionerBeneficiaryExpedientData::class)->forId($beneficiary->id)['datosPersonales']['Estudiante'])->toBe('SI')
            ->and($beneficiary->affiliate_status)->toBe('Activo')
            ->and($beneficiary->status)->toBe('active')
            ->and($beneficiary->modified_by)->toBe($user->email)
            ->and(DB::table('pensioner_beneficiary_file_number_reservations')
                ->where('file_number', $beneficiary->file_number)->whereNotNull('consumed_at')->exists())->toBeTrue();

        $list = Livewire::test(PensionerBeneficiaries::class)->call('beneficiaryCreated', 'Registrado');
        $list->assertSet('successMessage', 'Registrado')
            ->set('search', $beneficiary->file_number)
            ->assertSee($beneficiary->file_number);
    } finally {
        DB::rollBack();
    }
});

it('exposes a standalone family creation page while keeping the listing modal', function () {
    DB::beginTransaction();
    config(['institutional_notice.enabled' => false]);

    try {
        $user = authorizePensionerFamilyCreation($this);
        $user->givePermissionTo(Permission::firstOrCreate(
            ['name' => 'socioeconomic-benefits.pensioner-beneficiaries.index', 'guard_name' => 'web'],
            ['category' => 'PrestacionesSocioEconomicas']
        ));

        $this->get(route('socioeconomic-benefits.pensioner-beneficiaries.index'))
            ->assertOk()
            ->assertDontSee('wire:click="openCreateModal"', false)
            ->assertSee('href="'.route('socioeconomic-benefits.pensioner-beneficiaries.create-page').'"', false)
            ->assertSee('title="Abrir alta de familiar de pensionado en una pestaña nueva"', false)
            ->assertSee('target="_blank"', false)
            ->assertSee('pensioner-beneficiary-create-form', false);

        $this->get(route('socioeconomic-benefits.pensioner-beneficiaries.create-page'))
            ->assertOk()
            ->assertSee('<title>Nuevo familiar de pensionado | PIGD</title>', false)
            ->assertSee('Selecciona un pensionado activo para asociar el registro.');
    } finally {
        DB::rollBack();
    }
});

it('supports newborns but blocks duplicate relationships, inactive pensioners and unauthorized access', function () {
    DB::beginTransaction();

    try {
        $user = User::factory()->create();
        $this->actingAs($user);
        Livewire::test(PensionerBeneficiaryCreateForm::class)->call('open')->assertForbidden();
        authorizePensionerFamilyCreation($this);
        $pensioner = pensionerForFamilyCreation();

        $form = Livewire::test(PensionerBeneficiaryCreateForm::class)
            ->call('open')
            ->call('selectPensioner', $pensioner->id)
            ->set('is_newborn', true)
            ->set('last_name_1', 'Prueba')
            ->set('last_name_2', 'Hija')
            ->set('sex', 'Mujer')
            ->set('disabled_person', 'NO')
            ->set('relationship', 'Hija')
            ->call('saveFamily')
            ->assertHasNoErrors();

        $newborn = PensionerBeneficiary::query()->where('pensioner_id', $pensioner->id)->firstOrFail();
        expect($newborn->name)->toBe('R/N')
            ->and($newborn->curp)->toBeNull()
            ->and($newborn->is_student)->toBe('NO')
            ->and($newborn->allowsCredentialWithoutCurp())->toBeTrue();

        $form->call('open')
            ->call('selectPensioner', $pensioner->id)
            ->set('last_name_1', 'Prueba')
            ->set('last_name_2', 'Madre')
            ->set('name', 'Ana')
            ->set('sex', 'Mujer')
            ->set('curp', 'PRMA000101MCSXXX01')
            ->set('disabled_person', 'NO')
            ->set('relationship', 'Madre')
            ->call('saveFamily')
            ->assertHasNoErrors();

        $form->call('open')
            ->call('selectPensioner', $pensioner->id)
            ->set('last_name_1', 'Otra')
            ->set('last_name_2', 'Persona')
            ->set('name', 'María')
            ->set('sex', 'Mujer')
            ->set('curp', 'OPEM000101MCSXXX01')
            ->set('disabled_person', 'NO')
            ->set('relationship', 'Madre')
            ->call('saveFamily')
            ->assertHasErrors('relationship');

        $inactivePensioner = pensionerForFamilyCreation('Baja');
        expect(fn () => $form->call('selectPensioner', $inactivePensioner->id))
            ->toThrow(ModelNotFoundException::class);
    } finally {
        DB::rollBack();
    }
});

it('skips an existing desktop B folio and rechecks the selected pensioner when saving', function () {
    DB::beginTransaction();

    try {
        authorizePensionerFamilyCreation($this);
        $pensioner = pensionerForFamilyCreation();
        $counter = (int) DB::table('pensioner_beneficiary_file_number_counters')->where('id', 1)->value('last_number');
        $occupiedFolio = 'B'.str_pad((string) ($counter + 1), 6, '0', STR_PAD_LEFT);

        $desktopBeneficiary = new PensionerBeneficiary;
        $desktopBeneficiary->file_number = $occupiedFolio;
        $desktopBeneficiary->disabled_person = 'NO';
        $desktopBeneficiary->affiliate_status = 'Activo';
        $desktopBeneficiary->status = 'active';
        $desktopBeneficiary->save();

        $reserved = app(PensionerBeneficiaryFileNumberAllocator::class)->reserve('web');
        expect($reserved)->not->toBe($occupiedFolio)
            ->and($reserved)->toBe('B'.str_pad((string) ($counter + 2), 6, '0', STR_PAD_LEFT));

        $form = Livewire::test(PensionerBeneficiaryCreateForm::class)
            ->call('open')
            ->call('selectPensioner', $pensioner->id)
            ->set('last_name_1', 'Prueba')
            ->set('last_name_2', 'Familiar')
            ->set('name', 'Ana')
            ->set('sex', 'Mujer')
            ->set('curp', 'PRFA000101MCSXXX01')
            ->set('disabled_person', 'NO')
            ->set('relationship', 'Hija');

        $pensioner->status = 'Baja';
        $pensioner->save();
        $form->call('saveFamily')->assertHasErrors('pensionerId');
        expect(PensionerBeneficiary::query()->where('pensioner_id', $pensioner->id)->exists())->toBeFalse();
    } finally {
        DB::rollBack();
    }
});
