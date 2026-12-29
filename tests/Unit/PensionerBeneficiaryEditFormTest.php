<?php

use App\Livewire\SocioeconomicBenefits\PensionerBeneficiaries;
use App\Livewire\SocioeconomicBenefits\PensionerBeneficiaryEditForm;
use App\Models\SocioeconomicBenefits\CredentialPensionerBeneficiary;
use App\Models\SocioeconomicBenefits\Pensioner;
use App\Models\SocioeconomicBenefits\PensionerBeneficiary;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(Tests\TestCase::class);

function pensionerForBeneficiaryEditFlow(string $noiSuffix): Pensioner
{
    $pensioner = new Pensioner;
    $pensioner->noi_number = 'E'.$noiSuffix;
    $pensioner->name = 'Titular';
    $pensioner->last_name_1 = 'Pensionado';
    $pensioner->status = 'Activo';
    $pensioner->save();

    return $pensioner;
}

function pensionerBeneficiaryForEditFlow(Pensioner $pensioner, array $attributes = []): PensionerBeneficiary
{
    $beneficiary = new PensionerBeneficiary;
    $beneficiary->pensioner_id = $pensioner->id;
    $beneficiary->file_number = 'B'.random_int(100000, 999999);
    $beneficiary->start_date = '2024-01-15';
    $beneficiary->last_name_1 = 'Familiar';
    $beneficiary->last_name_2 = 'Prueba';
    $beneficiary->name = 'Nombre';
    $beneficiary->birthday = '2000-01-01';
    $beneficiary->sex = 'Mujer';
    $beneficiary->rfc = 'FAPN000101XXX';
    $beneficiary->curp = 'FAPN000101MCSXXX01';
    $beneficiary->disabled_person = 'NO';
    $beneficiary->relationship = 'Hija';
    $beneficiary->is_student = 'NO';
    $beneficiary->address = 'Domicilio anterior';
    $beneficiary->observations = 'Observación anterior';
    $beneficiary->affiliate_status = 'Activo';
    $beneficiary->status = 'active';
    $beneficiary->modified_by = 'anterior@example.com';
    foreach ($attributes as $attribute => $value) {
        $beneficiary->{$attribute} = $value;
    }
    $beneficiary->save();

    return $beneficiary;
}

function authorizePensionerBeneficiaryEdit(Tests\TestCase $test, bool $canUpdate = true): User
{
    $user = User::factory()->create();
    $test->actingAs($user);

    foreach (['edit', ...($canUpdate ? ['update'] : [])] as $action) {
        $user->givePermissionTo(Permission::firstOrCreate(
            ['name' => 'socioeconomic-benefits.pensioner-beneficiaries.'.$action, 'guard_name' => 'web'],
            ['category' => 'PrestacionesSocioEconomicas']
        ));
    }

    return $user;
}

it('edits an active family member while keeping its folio, pensioner, status, credentials and photo intact', function () {
    DB::beginTransaction();

    try {
        $user = authorizePensionerBeneficiaryEdit($this);
        config(['institutional_notice.enabled' => false]);
        $pensioner = pensionerForBeneficiaryEditFlow('1234567');
        $beneficiary = pensionerBeneficiaryForEditFlow($pensioner, ['photo' => 'photo.jpg']);
        $originalFolio = $beneficiary->file_number;

        $page = new PensionerBeneficiaryEditForm;
        $page->mount($beneficiary->id);
        expect($page->isPage)->toBeTrue()
            ->and($page->isOpen)->toBeTrue()
            ->and($page->beneficiaryId)->toBe($beneficiary->id);

        $this->get(route('socioeconomic-benefits.pensioner-beneficiaries.edit-page', $beneficiary->id))
            ->assertOk()
            ->assertSee('<title>Editar familiar | PIGD</title>', false)
            ->assertSee('BroadcastChannel');

        $credential = new CredentialPensionerBeneficiary;
        $credential->beneficiary_id = $beneficiary->id;
        $credential->issued_at = '2024-01-15 10:00:00';
        $credential->expires_at = '2025-01-15 00:00:00';
        $credential->credential_status = 'VENCIDA';
        $credential->status = 'inactive';
        $credential->save();

        Livewire::test(PensionerBeneficiaryEditForm::class)
            ->call('open', $beneficiary->id)
            ->assertSet('file_number', $beneficiary->file_number)
            ->assertSet('selectedPensioner.noi_number', $pensioner->noi_number)
            ->set('start_date', '2023-08-20')
            ->set('last_name_1', 'Actualizado')
            ->set('last_name_2', 'Apellido')
            ->set('name', 'Familiar')
            ->set('birthday', '1999-05-04')
            ->set('sex', 'Hombre')
            ->set('rfc', 'ACFA990504XXX')
            ->set('curp', 'ACFA990504HCSXXX01')
            ->set('disabled_person', 'SI')
            ->set('relationship', 'Hijo')
            ->set('is_student', 'SI')
            ->set('address', 'Domicilio nuevo')
            ->set('observations', 'Observación nueva')
            ->call('saveChanges')
            ->assertHasNoErrors()
            ->assertSet('isOpen', false);

        $beneficiary->refresh();
        expect($beneficiary->start_date)->toBe('2023-08-20')
            ->and($beneficiary->name)->toBe('Familiar')
            ->and($beneficiary->curp)->toBe('ACFA990504HCSXXX01')
            ->and($beneficiary->disabled_person)->toBe('SI')
            ->and($beneficiary->is_student)->toBe('SI')
            ->and($beneficiary->file_number)->toBe($originalFolio)
            ->and($beneficiary->pensioner_id)->toBe($pensioner->id)
            ->and($beneficiary->affiliate_status)->toBe('Activo')
            ->and($beneficiary->status)->toBe('active')
            ->and($beneficiary->photo)->toBe('photo.jpg')
            ->and($beneficiary->credentials()->whereKey($credential->id)->exists())->toBeTrue()
            ->and($beneficiary->modified_by)->toBe($user->email);

        Livewire::test(PensionerBeneficiaries::class)
            ->call('openManagePanel', $beneficiary->id)
            ->call('beneficiaryUpdated', 'Actualizado')
            ->assertSet('successTitle', 'Familiar de pensionado actualizado')
            ->assertSet('successMessage', 'Actualizado')
            ->assertSet('managedBeneficiaryId', null);
    } finally {
        DB::rollBack();
    }
});

it('allows editing a newborn without CURP and rejects duplicate CURP, name and exclusive relationship', function () {
    DB::beginTransaction();

    try {
        authorizePensionerBeneficiaryEdit($this);
        $pensioner = pensionerForBeneficiaryEditFlow('2345678');
        $newborn = pensionerBeneficiaryForEditFlow($pensioner, [
            'last_name_1' => null,
            'last_name_2' => 'Bebé',
            'name' => 'R/N',
            'curp' => null,
            'relationship' => 'Hijo',
        ]);
        $wife = pensionerBeneficiaryForEditFlow($pensioner, [
            'file_number' => 'B'.random_int(100000, 999999),
            'last_name_1' => 'Otra',
            'last_name_2' => 'Persona',
            'name' => 'Esposa',
            'curp' => 'OTPE000101MCSXXX01',
            'relationship' => 'Esposa',
        ]);

        $form = Livewire::test(PensionerBeneficiaryEditForm::class)
            ->call('open', $newborn->id)
            ->assertSet('is_newborn', true)
            ->assertSet('sin_apellido_paterno', true)
            ->set('relationship', 'Hija')
            ->set('last_name_2', 'Bebé')
            ->set('sex', 'Mujer')
            ->set('disabled_person', 'NO')
            ->call('saveChanges')
            ->assertHasNoErrors();

        $newborn->refresh();
        expect($newborn->name)->toBe('R/N')
            ->and($newborn->curp)->toBeNull()
            ->and($newborn->relationship)->toBe('Hija');

        $form->call('open', $newborn->id)
            ->set('is_newborn', false)
            ->set('sin_apellido_paterno', false)
            ->set('last_name_1', 'Bebé')
            ->set('last_name_2', 'Prueba')
            ->set('name', 'Bebé')
            ->set('curp', 'OTPE000101MCSXXX01')
            ->set('relationship', 'Hija')
            ->call('saveChanges')
            ->assertHasErrors('curp');

        $form->call('open', $newborn->id)
            ->set('relationship', 'Concubina')
            ->set('last_name_1', 'Otra')
            ->set('last_name_2', 'Persona')
            ->set('name', 'Esposa')
            ->set('curp', 'ESPA000101MCSXXX01')
            ->call('saveChanges')
            ->assertHasErrors('relationship');

        $duplicateName = pensionerBeneficiaryForEditFlow($pensioner, [
            'file_number' => 'B'.random_int(100000, 999999),
            'last_name_1' => 'Doble',
            'last_name_2' => 'Nombre',
            'name' => 'Familiar',
            'curp' => 'DOFN000101MCSXXX01',
        ]);
        expect(PensionerBeneficiary::query()
            ->where('pensioner_id', $pensioner->id)
            ->whereRaw("LOWER(TRIM(COALESCE(last_name_1, ''))) = LOWER(?)", ['Doble'])
            ->whereRaw("LOWER(TRIM(COALESCE(last_name_2, ''))) = LOWER(?)", ['Nombre'])
            ->whereRaw("LOWER(TRIM(COALESCE(name, ''))) = LOWER(?)", ['Familiar'])
            ->exists())->toBeTrue();

        $form->call('open', $newborn->id)
            ->set('is_newborn', false)
            ->set('sin_apellido_paterno', false)
            ->set('last_name_1', 'Doble')
            ->set('last_name_2', 'Nombre')
            ->set('name', 'Familiar')
            ->set('curp', 'UNIQ000101MCSXXX01')
            ->set('relationship', 'Hija')
            ->assertSet('is_newborn', false)
            ->assertSet('name', 'Familiar')
            ->call('saveChanges')
            ->assertHasErrors('name');
    } finally {
        DB::rollBack();
    }
});

it('blocks unauthorized edits and refuses inactive or soft-deleted family members', function () {
    DB::beginTransaction();

    try {
        $pensioner = pensionerForBeneficiaryEditFlow('3456789');
        $beneficiary = pensionerBeneficiaryForEditFlow($pensioner);

        Livewire::test(PensionerBeneficiaryEditForm::class)
            ->call('open', $beneficiary->id)
            ->assertForbidden();

        authorizePensionerBeneficiaryEdit($this, canUpdate: false);
        $form = Livewire::test(PensionerBeneficiaryEditForm::class)
            ->call('open', $beneficiary->id);
        $form->call('saveChanges')->assertForbidden();

        $beneficiary->affiliate_status = 'Baja';
        $beneficiary->save();
        expect(fn () => Livewire::test(PensionerBeneficiaryEditForm::class)
            ->call('open', $beneficiary->id))->toThrow(ModelNotFoundException::class);

        $beneficiary->affiliate_status = 'Activo';
        $beneficiary->deleted_at = now();
        $beneficiary->save();
        expect(fn () => Livewire::test(PensionerBeneficiaryEditForm::class)
            ->call('open', $beneficiary->id))->toThrow(ModelNotFoundException::class);
    } finally {
        DB::rollBack();
    }
});
