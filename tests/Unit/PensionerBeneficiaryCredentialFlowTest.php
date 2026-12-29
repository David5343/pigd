<?php

use App\Livewire\SocioeconomicBenefits\PensionerBeneficiaryCredentialCreateForm;
use App\Livewire\SocioeconomicBenefits\PensionerBeneficiaryCredentialsModal;
use App\Models\SocioeconomicBenefits\CredentialPensionerBeneficiary;
use App\Models\SocioeconomicBenefits\Pensioner;
use App\Models\SocioeconomicBenefits\PensionerBeneficiary;
use App\Models\User;
use App\Services\SocioeconomicBenefits\PensionerBeneficiaryCredentialPdfReadiness;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(Tests\TestCase::class);

beforeEach(function () {
    config(['institutional_notice.enabled' => false]);
});

it('issues one active family credential, refreshes history, and reconstructs its pensioner-background PDF', function () {
    DB::beginTransaction();

    try {
        $user = User::factory()->create();
        $this->actingAs($user);
        $pensioner = new Pensioner;
        $pensioner->noi_number = 'N'.random_int(1000000, 9999999);
        $pensioner->name = 'Titular';
        $pensioner->last_name_1 = 'Prueba';
        $pensioner->status = 'Activo';
        $pensioner->save();

        $beneficiary = new PensionerBeneficiary;
        $beneficiary->pensioner_id = $pensioner->id;
        $beneficiary->file_number = 'B'.random_int(1000000, 9999999);
        $beneficiary->name = 'Familiar';
        $beneficiary->last_name_1 = 'Prueba';
        $beneficiary->relationship = 'Hija';
        $beneficiary->curp = 'PRUE000101MCSXXX01';
        $beneficiary->affiliate_status = 'Activo';
        $beneficiary->disabled_person = 'NO';
        $beneficiary->status = 'active';
        $beneficiary->save();

        foreach (['view', 'issue', 'pdf'] as $action) {
            $permission = Permission::firstOrCreate(
                ['name' => 'socioeconomic-benefits.pensioner-beneficiaries.credentials.'.$action, 'guard_name' => 'web'],
                ['category' => 'PrestacionesSocioEconomicas']
            );
            $user->givePermissionTo($permission);
        }

        $modal = new PensionerBeneficiaryCredentialsModal;
        $modal->open($beneficiary->id);
        expect($modal->canCreateCredential)->toBeTrue();

        $this->get(route('socioeconomic-benefits.pensioner-beneficiaries.credentials.create-page', $beneficiary->id))
            ->assertOk()
            ->assertSee('<title>Nueva credencial | PIGD</title>', false)
            ->assertSee('BroadcastChannel');

        $form = Livewire::test(PensionerBeneficiaryCredentialCreateForm::class)
            ->call('open', $beneficiary->id)
            ->assertSet('eligibilityIssues', [])
            ->set('expiresAt', now()->addYear()->toDateString())
            ->call('createCredential')
            ->assertHasNoErrors();

        $credential = CredentialPensionerBeneficiary::query()
            ->where('beneficiary_id', $beneficiary->id)
            ->firstOrFail();

        expect($credential->credential_status)->toBe('VIGENTE')
            ->and($credential->status)->toBe('active')
            ->and($credential->modified_by)->toBe($user->email)
            ->and($credential->expires_at)->toStartWith(now()->addYear()->toDateString());

        $page = new PensionerBeneficiaryCredentialsModal;
        $page->mount($beneficiary->id);
        expect($page->isPage)->toBeTrue()
            ->and($page->isOpen)->toBeTrue()
            ->and($page->beneficiaryId)->toBe($beneficiary->id)
            ->and($page->expediente['credenciales'][0]['numero'])->toBe($credential->id);

        $this->get(route('socioeconomic-benefits.pensioner-beneficiaries.credentials.history', $beneficiary->id))
            ->assertOk()
            ->assertSee('<title>Ver historial de credenciales | PIGD</title>', false)
            ->assertSee('BroadcastChannel')
            ->assertSee('Historial de credenciales del familiar de pensionado')
            ->assertSee('Regresar a familiares de pensionados');

        $modal->credentialCreated($beneficiary->id, 'Registrada');
        expect($modal->expediente['credenciales'][0]['numero'])->toBe($credential->id)
            ->and($modal->successMessage)->toBe('Registrada')
            ->and(app(PensionerBeneficiaryCredentialPdfReadiness::class)->errorFor($beneficiary->id, $credential->id))
            ->toBeNull()
            ->and($modal->prepareCredentialPdf($beneficiary->id, $credential->id))
            ->toBe(route('socioeconomic-benefits.pensioner-beneficiaries.credentials.pdf', [$beneficiary->id, $credential->id]));

        $this->get(route('socioeconomic-benefits.pensioner-beneficiaries.credentials.pdf', [$beneficiary->id, $credential->id]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $form->call('open', $beneficiary->id)->assertSee('ya cuenta con una credencial vigente');
        $this->get(route('socioeconomic-benefits.pensioner-beneficiaries.credentials.pdf', [$beneficiary->id + 999999, $credential->id]))
            ->assertNotFound();
        expect(app(PensionerBeneficiaryCredentialPdfReadiness::class)->errorFor($beneficiary->id + 999999, $credential->id))
            ->not->toBeNull();

        $user->revokePermissionTo('socioeconomic-benefits.pensioner-beneficiaries.credentials.pdf');
        $this->get(route('socioeconomic-benefits.pensioner-beneficiaries.credentials.pdf', [$beneficiary->id, $credential->id]))
            ->assertForbidden();
    } finally {
        DB::rollBack();
    }
});

it('permits a newborn without CURP and blocks another family member without CURP or active affiliation', function () {
    DB::beginTransaction();

    try {
        $user = User::factory()->create();
        $this->actingAs($user);
        $user->givePermissionTo(Permission::firstOrCreate(
            ['name' => 'socioeconomic-benefits.pensioner-beneficiaries.credentials.issue', 'guard_name' => 'web'],
            ['category' => 'PrestacionesSocioEconomicas']
        ));

        $beneficiary = new PensionerBeneficiary;
        $beneficiary->file_number = 'B'.random_int(1000000, 9999999);
        $beneficiary->name = 'R/N';
        $beneficiary->relationship = 'Hija';
        $beneficiary->affiliate_status = 'Activo';
        $beneficiary->disabled_person = 'NO';
        $beneficiary->status = 'active';
        $beneficiary->save();

        $form = Livewire::test(PensionerBeneficiaryCredentialCreateForm::class)
            ->call('open', $beneficiary->id)
            ->assertSet('eligibilityIssues', [])
            ->set('expiresAt', now()->addYear()->toDateString())
            ->call('createCredential')
            ->assertHasNoErrors();

        $credential = CredentialPensionerBeneficiary::query()->where('beneficiary_id', $beneficiary->id)->firstOrFail();
        expect(app(PensionerBeneficiaryCredentialPdfReadiness::class)->errorFor($beneficiary->id, $credential->id))
            ->toBeNull();
        $user->givePermissionTo(Permission::firstOrCreate(
            ['name' => 'socioeconomic-benefits.pensioner-beneficiaries.credentials.pdf', 'guard_name' => 'web'],
            ['category' => 'PrestacionesSocioEconomicas']
        ));
        $this->get(route('socioeconomic-benefits.pensioner-beneficiaries.credentials.pdf', [$beneficiary->id, $credential->id]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $other = new PensionerBeneficiary;
        $other->file_number = 'B'.random_int(1000000, 9999999);
        $other->name = 'Familiar';
        $other->relationship = 'Hija';
        $other->affiliate_status = 'Baja';
        $other->disabled_person = 'NO';
        $other->status = 'inactive';
        $other->save();

        Livewire::test(PensionerBeneficiaryCredentialCreateForm::class)
            ->call('open', $other->id)
            ->assertSee('CURP es obligatoria')
            ->assertSee('estatus de afiliación Activo');

        $form->call('open', $beneficiary->id)->assertSee('ya cuenta con una credencial vigente');
        expect(CredentialPensionerBeneficiary::query()->where('beneficiary_id', $beneficiary->id)->count())->toBe(1);
    } finally {
        DB::rollBack();
    }
});
