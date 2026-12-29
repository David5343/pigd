<?php

use App\Http\Controllers\Catalogs\DependencyController;
use App\Http\Controllers\Catalogs\PensionTypeController;
use App\Http\Controllers\Catalogs\RankController;
use App\Http\Controllers\Catalogs\SubdependencyController;
use App\Http\Controllers\Catalogs\WorkRiskController;
use App\Http\Controllers\SocioeconomicBenefits\BeneficiaryController;
use App\Http\Controllers\SocioeconomicBenefits\BeneficiaryCredentialPdfController;
use App\Http\Controllers\SocioeconomicBenefits\BeneficiaryPhotoController;
use App\Http\Controllers\SocioeconomicBenefits\BeneficiaryReportsController;
use App\Http\Controllers\SocioeconomicBenefits\ExpedientPdfController;
use App\Http\Controllers\SocioeconomicBenefits\InsuredCredentialPdfController;
use App\Http\Controllers\SocioeconomicBenefits\InsuredPhotoController;
use App\Http\Controllers\SocioeconomicBenefits\InsuredReportsController;
use App\Http\Controllers\SocioeconomicBenefits\InsuredSignatureController;
use App\Http\Controllers\SocioeconomicBenefits\KpisOverviewReportsController;
use App\Http\Controllers\SocioeconomicBenefits\MedicalProviderReportController;
use App\Http\Controllers\SocioeconomicBenefits\MembershipController;
use App\Http\Controllers\SocioeconomicBenefits\PensionerBeneficiaryController;
use App\Http\Controllers\SocioeconomicBenefits\PensionerBeneficiaryCredentialPdfController;
use App\Http\Controllers\SocioeconomicBenefits\PensionerBeneficiaryPhotoController;
use App\Http\Controllers\SocioeconomicBenefits\PensionerController;
use App\Http\Controllers\SocioeconomicBenefits\PensionerCredentialPdfController;
use App\Http\Controllers\SocioeconomicBenefits\PensionerPhotoController;
use App\Http\Controllers\SocioeconomicBenefits\PensionerSignatureController;
use App\Http\Controllers\SocioeconomicBenefits\ReportsController;
use App\Http\Controllers\SocioeconomicBenefits\SocioeconomicBenefitsDashboardController;
use App\Livewire\SocioeconomicBenefits\BeneficiaryCredentialCreateForm;
use App\Livewire\SocioeconomicBenefits\BeneficiaryCreateForm;
use App\Livewire\SocioeconomicBenefits\BeneficiaryCredentialsModal;
use App\Livewire\SocioeconomicBenefits\BeneficiaryDeactivationForm;
use App\Livewire\SocioeconomicBenefits\BeneficiaryEditForm;
use App\Livewire\SocioeconomicBenefits\BeneficiaryExpedientModal;
use App\Livewire\SocioeconomicBenefits\BeneficiaryPhotoCapture;
use App\Livewire\SocioeconomicBenefits\DeactivationForm;
use App\Livewire\SocioeconomicBenefits\InsuredCredentialCreateForm;
use App\Livewire\SocioeconomicBenefits\InsuredCredentialsModal;
use App\Livewire\SocioeconomicBenefits\InsuredExpedientModal;
use App\Livewire\SocioeconomicBenefits\InsuredFamiliesModal;
use App\Livewire\SocioeconomicBenefits\InsuredPhotoCapture;
use App\Livewire\SocioeconomicBenefits\InsuredSignatureCapture;
use App\Livewire\SocioeconomicBenefits\MembershipEdit;
use App\Livewire\SocioeconomicBenefits\MembershipCreate;
use App\Livewire\SocioeconomicBenefits\PensionerBeneficiaryCredentialCreateForm;
use App\Livewire\SocioeconomicBenefits\PensionerBeneficiaryCredentialsModal;
use App\Livewire\SocioeconomicBenefits\PensionerBeneficiaryCreateForm;
use App\Livewire\SocioeconomicBenefits\PensionerBeneficiaryEditForm;
use App\Livewire\SocioeconomicBenefits\PensionerBeneficiaryExpedientModal;
use App\Livewire\SocioeconomicBenefits\PensionerBeneficiaryPhotoCapture;
use App\Livewire\SocioeconomicBenefits\PensionerCredentialCreateForm;
use App\Livewire\SocioeconomicBenefits\PensionerCredentialsModal;
use App\Livewire\SocioeconomicBenefits\PensionerDeactivationForm;
use App\Livewire\SocioeconomicBenefits\PensionerCreateForm;
use App\Livewire\SocioeconomicBenefits\PensionerEditForm;
use App\Livewire\SocioeconomicBenefits\PensionerExpedientModal;
use App\Livewire\SocioeconomicBenefits\PensionerFamiliesModal;
use App\Livewire\SocioeconomicBenefits\PensionerPhotoCapture;
use App\Livewire\SocioeconomicBenefits\PensionerSignatureCapture;
use App\Services\SocioeconomicBenefits\NasMediaStorage;
use Illuminate\Support\Facades\Route;

// Expedientes y medios protegidos del módulo de Prestaciones.
// Ver el expediente autoriza ver sus imágenes; la captura conserva permisos propios.
Route::get('/socioeconomic_benefits/insureds/{insuredId}/photo', [InsuredPhotoController::class, 'show'])
    ->middleware('permission:socioeconomic-benefits.insureds.show')
    ->name('socioeconomic-benefits.insureds.photo');
Route::get('/socioeconomic_benefits/beneficiaries/{beneficiaryId}/photo', [BeneficiaryPhotoController::class, 'show'])
    ->middleware('permission:socioeconomic-benefits.beneficiaries.show')
    ->name('socioeconomic-benefits.beneficiaries.photo');
Route::get('/socioeconomic_benefits/pensioners/{pensionerId}/photo', [PensionerPhotoController::class, 'show'])
    ->middleware('permission:socioeconomic-benefits.pensioners.show')
    ->name('socioeconomic-benefits.pensioners.photo');
Route::get('/socioeconomic_benefits/pensioner-beneficiaries/{beneficiaryId}/photo', [PensionerBeneficiaryPhotoController::class, 'show'])
    ->middleware('permission:socioeconomic-benefits.pensioner-beneficiaries.show')
    ->name('socioeconomic-benefits.pensioner-beneficiaries.photo');
Route::get('/socioeconomic_benefits/pensioners/{pensionerId}/signature', [PensionerSignatureController::class, 'show'])
    ->middleware('permission:socioeconomic-benefits.pensioners.show')
    ->name('socioeconomic-benefits.pensioners.signature');
Route::get('/socioeconomic_benefits/insureds/{insuredId}/credentials/{credentialId}/pdf', [InsuredCredentialPdfController::class, 'show'])
    ->middleware('permission:socioeconomic-benefits.insureds.credentials.pdf')
    ->name('socioeconomic-benefits.insureds.credentials.pdf');
Route::get('/socioeconomic_benefits/beneficiaries/{beneficiaryId}/credentials/{credentialId}/pdf', [BeneficiaryCredentialPdfController::class, 'show'])
    ->middleware('permission:socioeconomic-benefits.beneficiaries.credentials.pdf')
    ->name('socioeconomic-benefits.beneficiaries.credentials.pdf');
Route::get('/socioeconomic_benefits/pensioners/{pensionerId}/credentials/{credentialId}/pdf', [PensionerCredentialPdfController::class, 'show'])
    ->middleware('permission:socioeconomic-benefits.pensioners.credentials.pdf')
    ->name('socioeconomic-benefits.pensioners.credentials.pdf');
Route::get('/socioeconomic_benefits/pensioner-beneficiaries/{beneficiaryId}/credentials/{credentialId}/pdf', [PensionerBeneficiaryCredentialPdfController::class, 'show'])
    ->middleware('permission:socioeconomic-benefits.pensioner-beneficiaries.credentials.pdf')
    ->name('socioeconomic-benefits.pensioner-beneficiaries.credentials.pdf');
Route::get('/socioeconomic_benefits/expedients/{type}/{id}/pdf', [ExpedientPdfController::class, 'show'])
    ->whereIn('type', ['insured', 'beneficiary', 'pensioner', 'pensioner-beneficiary'])
    ->name('socioeconomic-benefits.expedients.pdf');
Route::get('/socioeconomic_benefits/insureds/{insuredId}/signature', [InsuredSignatureController::class, 'show'])
    ->middleware('permission:socioeconomic-benefits.insureds.show')
    ->name('socioeconomic-benefits.insureds.signature');

// Panel de Prestaciones y derechohabientes.
Route::get('/socioeconomic_benefits', [SocioeconomicBenefitsDashboardController::class, 'index'])
    ->middleware('permission:socioeconomic-benefits.index')
    ->name('socioeconomic-benefits.index');

// Titulares.
Route::get('/socioeconomic_benefits/membership', [MembershipController::class, 'index'])
    ->middleware('permission:socioeconomic-benefits.insureds.index')
    ->name('socioeconomic-benefits.insureds.index');
Route::get('/socioeconomic_benefits/membership/create', [MembershipController::class, 'create'])
    ->middleware('permission:socioeconomic-benefits.insureds.create')
    ->name('socioeconomic-benefits.insureds.create');
Route::get('/socioeconomic_benefits/membership/create-page', MembershipCreate::class)
    ->middleware('permission:socioeconomic-benefits.insureds.create')
    ->name('socioeconomic-benefits.insureds.create-page');
Route::get('/socioeconomic_benefits/membership/{id}', [MembershipController::class, 'show'])
    ->middleware('permission:socioeconomic-benefits.insureds.show')
    ->name('socioeconomic-benefits.insureds.show');
Route::get('/socioeconomic_benefits/membership/{id}/edit', [MembershipController::class, 'edit'])
    ->middleware('permission:socioeconomic-benefits.insureds.edit')
    ->name('socioeconomic-benefits.insureds.edit');
Route::put('/socioeconomic_benefits/membership/{id}', [MembershipController::class, 'update'])
    ->middleware('permission:socioeconomic-benefits.insureds.update')
    ->name('socioeconomic-benefits.insureds.update');
Route::get('/socioeconomic_benefits/insureds/{insuredId}/edit-page', MembershipEdit::class)
    ->middleware('permission:socioeconomic-benefits.insureds.edit')
    ->name('socioeconomic-benefits.insureds.edit-page');
Route::get('/socioeconomic_benefits/insureds/{insuredId}/photo/capture', InsuredPhotoCapture::class)
    ->middleware('permission:socioeconomic-benefits.insureds.photo.capture')
    ->name('socioeconomic-benefits.insureds.photo.capture-page');
Route::get('/socioeconomic_benefits/insureds/{insuredId}/signature/capture', InsuredSignatureCapture::class)
    ->middleware('permission:socioeconomic-benefits.insureds.signature.capture')
    ->name('socioeconomic-benefits.insureds.signature.capture-page');
Route::get('/socioeconomic_benefits/insureds/{insuredId}/families-page', InsuredFamiliesModal::class)
    ->middleware('permission:socioeconomic-benefits.insureds.families.view')
    ->name('socioeconomic-benefits.insureds.families-page');
Route::get('/socioeconomic_benefits/insureds/{insuredId}/credentials/history', InsuredCredentialsModal::class)
    ->middleware('permission:socioeconomic-benefits.insureds.credentials.view')
    ->name('socioeconomic-benefits.insureds.credentials.history');
Route::get('/socioeconomic_benefits/insureds/{insuredId}/credentials/create-page', InsuredCredentialCreateForm::class)
    ->middleware('permission:socioeconomic-benefits.insureds.credentials.issue')
    ->name('socioeconomic-benefits.insureds.credentials.create-page');
Route::get('/socioeconomic_benefits/insureds/{insuredId}/expedient-page', InsuredExpedientModal::class)
    ->middleware('permission:socioeconomic-benefits.insureds.show')
    ->name('socioeconomic-benefits.insureds.expedient-page');
Route::get('/socioeconomic_benefits/insureds/{insuredId}/deactivate-page', DeactivationForm::class)
    ->middleware('permission:socioeconomic-benefits.insureds.deactivate')
    ->name('socioeconomic-benefits.insureds.deactivate-page');

// Familiares.
Route::get('/socioeconomic_benefits/beneficiaries', [BeneficiaryController::class, 'index'])
    ->middleware('permission:socioeconomic-benefits.beneficiaries.index')
    ->name('socioeconomic-benefits.beneficiaries.index');
Route::get('/socioeconomic_benefits/beneficiaries/create', [BeneficiaryController::class, 'create'])
    ->middleware('permission:socioeconomic-benefits.beneficiaries.create')
    ->name('socioeconomic-benefits.beneficiaries.create');
Route::get('/socioeconomic_benefits/beneficiaries/create-page', BeneficiaryCreateForm::class)
    ->middleware('permission:socioeconomic-benefits.beneficiaries.create')
    ->name('socioeconomic-benefits.beneficiaries.create-page');
Route::get('/socioeconomic_benefits/beneficiaries/{id}', [BeneficiaryController::class, 'show'])
    ->middleware('permission:socioeconomic-benefits.beneficiaries.show')
    ->name('socioeconomic-benefits.beneficiaries.show');
Route::get('/socioeconomic_benefits/beneficiaries/{id}/edit', [BeneficiaryController::class, 'edit'])
    ->middleware('permission:socioeconomic-benefits.beneficiaries.edit')
    ->name('socioeconomic-benefits.beneficiaries.edit');
Route::put('/socioeconomic_benefits/beneficiaries/{id}', [BeneficiaryController::class, 'update'])
    ->middleware('permission:socioeconomic-benefits.beneficiaries.update')
    ->name('socioeconomic-benefits.beneficiaries.update');
Route::get('/socioeconomic_benefits/beneficiaries/{beneficiaryId}/edit-page', BeneficiaryEditForm::class)
    ->middleware('permission:socioeconomic-benefits.beneficiaries.edit')
    ->name('socioeconomic-benefits.beneficiaries.edit-page');
Route::get('/socioeconomic_benefits/beneficiaries/{beneficiaryId}/photo/capture', BeneficiaryPhotoCapture::class)
    ->middleware('permission:socioeconomic-benefits.beneficiaries.photo.capture')
    ->name('socioeconomic-benefits.beneficiaries.photo.capture-page');
Route::get('/socioeconomic_benefits/beneficiaries/{beneficiaryId}/credentials/history', BeneficiaryCredentialsModal::class)
    ->middleware('permission:socioeconomic-benefits.beneficiaries.credentials.view')
    ->name('socioeconomic-benefits.beneficiaries.credentials.history');
Route::get('/socioeconomic_benefits/beneficiaries/{beneficiaryId}/credentials/create-page', BeneficiaryCredentialCreateForm::class)
    ->middleware('permission:socioeconomic-benefits.beneficiaries.credentials.issue')
    ->name('socioeconomic-benefits.beneficiaries.credentials.create-page');
Route::get('/socioeconomic_benefits/beneficiaries/{beneficiaryId}/expedient-page', BeneficiaryExpedientModal::class)
    ->middleware('permission:socioeconomic-benefits.beneficiaries.show')
    ->name('socioeconomic-benefits.beneficiaries.expedient-page');
Route::get('/socioeconomic_benefits/beneficiaries/{beneficiaryId}/deactivate-page', BeneficiaryDeactivationForm::class)
    ->middleware('permission:socioeconomic-benefits.beneficiaries.deactivate')
    ->name('socioeconomic-benefits.beneficiaries.deactivate-page');

// Pensionados y familiares de pensionados.
Route::get('/socioeconomic_benefits/pensioners', [PensionerController::class, 'index'])
    ->middleware('permission:socioeconomic-benefits.pensioners.index')
    ->name('socioeconomic-benefits.pensioners.index');
Route::get('/socioeconomic_benefits/pensioners/create-page', PensionerCreateForm::class)
    ->middleware('permission:socioeconomic-benefits.pensioners.create')
    ->name('socioeconomic-benefits.pensioners.create-page');
Route::get('/socioeconomic_benefits/pensioners/{pensionerId}/edit', PensionerEditForm::class)
    ->middleware('permission:socioeconomic-benefits.pensioners.edit')
    ->name('socioeconomic-benefits.pensioners.edit-page');
Route::get('/socioeconomic_benefits/pensioners/{pensionerId}/photo/capture', PensionerPhotoCapture::class)
    ->middleware('permission:socioeconomic-benefits.pensioners.photo.capture')
    ->name('socioeconomic-benefits.pensioners.photo.capture-page');
Route::get('/socioeconomic_benefits/pensioners/{pensionerId}/signature/capture', PensionerSignatureCapture::class)
    ->middleware('permission:socioeconomic-benefits.pensioners.signature.capture')
    ->name('socioeconomic-benefits.pensioners.signature.capture-page');
Route::get('/socioeconomic_benefits/pensioners/{pensionerId}/families', PensionerFamiliesModal::class)
    ->middleware('permission:socioeconomic-benefits.pensioners.families.view')
    ->name('socioeconomic-benefits.pensioners.families');
Route::get('/socioeconomic_benefits/pensioners/{pensionerId}/credentials', PensionerCredentialsModal::class)
    ->middleware('permission:socioeconomic-benefits.pensioners.credentials.view')
    ->name('socioeconomic-benefits.pensioners.credentials.history');
Route::get('/socioeconomic_benefits/pensioners/{pensionerId}/credentials/create', PensionerCredentialCreateForm::class)
    ->middleware('permission:socioeconomic-benefits.pensioners.credentials.issue')
    ->name('socioeconomic-benefits.pensioners.credentials.create-page');
Route::get('/socioeconomic_benefits/pensioners/{pensionerId}/expedient', PensionerExpedientModal::class)
    ->middleware('permission:socioeconomic-benefits.pensioners.show')
    ->name('socioeconomic-benefits.pensioners.expedient');
Route::get('/socioeconomic_benefits/pensioners/{pensionerId}/deactivate', PensionerDeactivationForm::class)
    ->middleware('permission:socioeconomic-benefits.pensioners.deactivate')
    ->name('socioeconomic-benefits.pensioners.deactivate-page');
Route::get('/socioeconomic_benefits/pensioner-beneficiaries', [PensionerBeneficiaryController::class, 'index'])
    ->middleware('permission:socioeconomic-benefits.pensioner-beneficiaries.index')
    ->name('socioeconomic-benefits.pensioner-beneficiaries.index');
Route::get('/socioeconomic_benefits/pensioner-beneficiaries/create-page', PensionerBeneficiaryCreateForm::class)
    ->middleware('permission:socioeconomic-benefits.pensioner-beneficiaries.create')
    ->name('socioeconomic-benefits.pensioner-beneficiaries.create-page');
Route::get('/socioeconomic_benefits/pensioner-beneficiaries/{beneficiaryId}/edit', PensionerBeneficiaryEditForm::class)
    ->middleware('permission:socioeconomic-benefits.pensioner-beneficiaries.edit')
    ->name('socioeconomic-benefits.pensioner-beneficiaries.edit-page');
Route::get('/socioeconomic_benefits/pensioner-beneficiaries/{beneficiaryId}/credentials', PensionerBeneficiaryCredentialsModal::class)
    ->middleware('permission:socioeconomic-benefits.pensioner-beneficiaries.credentials.view')
    ->name('socioeconomic-benefits.pensioner-beneficiaries.credentials.history');
Route::get('/socioeconomic_benefits/pensioner-beneficiaries/{beneficiaryId}/credentials/create', PensionerBeneficiaryCredentialCreateForm::class)
    ->middleware('permission:socioeconomic-benefits.pensioner-beneficiaries.credentials.issue')
    ->name('socioeconomic-benefits.pensioner-beneficiaries.credentials.create-page');
Route::get('/socioeconomic_benefits/pensioner-beneficiaries/{beneficiaryId}/photo/capture', PensionerBeneficiaryPhotoCapture::class)
    ->middleware('permission:socioeconomic-benefits.pensioner-beneficiaries.photo.capture')
    ->name('socioeconomic-benefits.pensioner-beneficiaries.photo.capture-page');
Route::get('/socioeconomic_benefits/pensioner-beneficiaries/{beneficiaryId}/expedient', PensionerBeneficiaryExpedientModal::class)
    ->middleware('permission:socioeconomic-benefits.pensioner-beneficiaries.show')
    ->name('socioeconomic-benefits.pensioner-beneficiaries.expedient');

// Catálogos.
Route::get('/socioeconomic_benefits/catalogs/dependencies', [DependencyController::class, 'index'])
    ->middleware('permission:socioeconomic-benefits.catalogs.dependencies.index')
    ->name('socioeconomic-benefits.catalogs.dependencies.index');
Route::get('/socioeconomic_benefits/catalogs/dependencies/create', [DependencyController::class, 'create'])
    ->middleware('permission:socioeconomic-benefits.catalogs.dependencies.create')
    ->name('socioeconomic-benefits.catalogs.dependencies.create');
Route::get('/socioeconomic_benefits/catalogs/dependencies/{id}/edit', [DependencyController::class, 'edit'])
    ->middleware('permission:socioeconomic-benefits.catalogs.dependencies.edit')
    ->name('socioeconomic-benefits.catalogs.dependencies.edit');
Route::put('/socioeconomic_benefits/catalogs/dependencies/{id}', [DependencyController::class, 'update'])
    ->middleware('permission:socioeconomic-benefits.catalogs.dependencies.update')
    ->name('socioeconomic-benefits.catalogs.dependencies.update');

Route::get('/socioeconomic_benefits/catalogs/subdependencies', [SubdependencyController::class, 'index'])
    ->middleware('permission:socioeconomic-benefits.catalogs.subdependencies.index')
    ->name('socioeconomic-benefits.catalogs.subdependencies.index');
Route::get('/socioeconomic_benefits/catalogs/subdependencies/create', [SubdependencyController::class, 'create'])
    ->middleware('permission:socioeconomic-benefits.catalogs.subdependencies.create')
    ->name('socioeconomic-benefits.catalogs.subdependencies.create');
Route::get('/socioeconomic_benefits/catalogs/subdependencies/{id}/edit', [SubdependencyController::class, 'edit'])
    ->middleware('permission:socioeconomic-benefits.catalogs.subdependencies.edit')
    ->name('socioeconomic-benefits.catalogs.subdependencies.edit');
Route::put('/socioeconomic_benefits/catalogs/subdependencies/{id}', [SubdependencyController::class, 'update'])
    ->middleware('permission:socioeconomic-benefits.catalogs.subdependencies.update')
    ->name('socioeconomic-benefits.catalogs.subdependencies.update');

Route::get('/socioeconomic_benefits/catalogs/pension_types', [PensionTypeController::class, 'index'])
    ->middleware('permission:socioeconomic-benefits.catalogs.pension-types.index')
    ->name('socioeconomic-benefits.catalogs.pension-types.index');
Route::get('/socioeconomic_benefits/catalogs/pension_types/create', [PensionTypeController::class, 'create'])
    ->middleware('permission:socioeconomic-benefits.catalogs.pension-types.create')
    ->name('socioeconomic-benefits.catalogs.pension-types.create');
Route::get('/socioeconomic_benefits/catalogs/pension_types/{id}/edit', [PensionTypeController::class, 'edit'])
    ->middleware('permission:socioeconomic-benefits.catalogs.pension-types.edit')
    ->name('socioeconomic-benefits.catalogs.pension-types.edit');
Route::put('/socioeconomic_benefits/catalogs/pension_types/{id}', [PensionTypeController::class, 'update'])
    ->middleware('permission:socioeconomic-benefits.catalogs.pension-types.update')
    ->name('socioeconomic-benefits.catalogs.pension-types.update');

Route::get('/socioeconomic_benefits/catalogs/work_risks', [WorkRiskController::class, 'index'])
    ->middleware('permission:socioeconomic-benefits.catalogs.work-risks.index')
    ->name('socioeconomic-benefits.catalogs.work-risks.index');
Route::get('/socioeconomic_benefits/catalogs/work_risks/create', [WorkRiskController::class, 'create'])
    ->middleware('permission:socioeconomic-benefits.catalogs.work-risks.create')
    ->name('socioeconomic-benefits.catalogs.work-risks.create');
Route::get('/socioeconomic_benefits/catalogs/work_risks/{id}/edit', [WorkRiskController::class, 'edit'])
    ->middleware('permission:socioeconomic-benefits.catalogs.work-risks.edit')
    ->name('socioeconomic-benefits.catalogs.work-risks.edit');
Route::put('/socioeconomic_benefits/catalogs/work_risks/{id}', [WorkRiskController::class, 'update'])
    ->middleware('permission:socioeconomic-benefits.catalogs.work-risks.update')
    ->name('socioeconomic-benefits.catalogs.work-risks.update');

Route::get('/socioeconomic_benefits/catalogs/ranks', [RankController::class, 'index'])
    ->middleware('permission:socioeconomic-benefits.catalogs.ranks.index')
    ->name('socioeconomic-benefits.catalogs.ranks.index');
Route::get('/socioeconomic_benefits/catalogs/ranks/create', [RankController::class, 'create'])
    ->middleware('permission:socioeconomic-benefits.catalogs.ranks.create')
    ->name('socioeconomic-benefits.catalogs.ranks.create');
Route::get('/socioeconomic_benefits/catalogs/ranks/{id}/edit', [RankController::class, 'edit'])
    ->middleware('permission:socioeconomic-benefits.catalogs.ranks.edit')
    ->name('socioeconomic-benefits.catalogs.ranks.edit');
Route::put('/socioeconomic_benefits/catalogs/ranks/{id}', [RankController::class, 'update'])
    ->middleware('permission:socioeconomic-benefits.catalogs.ranks.update')
    ->name('socioeconomic-benefits.catalogs.ranks.update');

// Reportes.
Route::get('/socioeconomic_benefits/reports', [ReportsController::class, 'index'])
    ->middleware('permission:socioeconomic-benefits.reports.index')
    ->name('socioeconomic-benefits.reports.index');
Route::get('/socioeconomic_benefits/reports/insured_altas', [InsuredReportsController::class, 'altas'])
    ->middleware('permission:socioeconomic-benefits.reports.insureds-altas')
    ->name('socioeconomic-benefits.reports.insureds-altas');
Route::get('/socioeconomic_benefits/reports/insured_bajas', [InsuredReportsController::class, 'bajas'])
    ->middleware('permission:socioeconomic-benefits.reports.insureds-bajas')
    ->name('socioeconomic-benefits.reports.insureds-bajas');
Route::get('/socioeconomic_benefits/reports/beneficiary_altas', [BeneficiaryReportsController::class, 'altas'])
    ->middleware('permission:socioeconomic-benefits.reports.beneficiaries-altas')
    ->name('socioeconomic-benefits.reports.beneficiaries-altas');
Route::get('/socioeconomic_benefits/reports/beneficiary_bajas', [BeneficiaryReportsController::class, 'bajas'])
    ->middleware('permission:socioeconomic-benefits.reports.beneficiaries-bajas')
    ->name('socioeconomic-benefits.reports.beneficiaries-bajas');
Route::get('/socioeconomic_benefits/reports/kpis_overview', [KpisOverviewReportsController::class, 'getInsuredsTotal'])
    ->middleware('permission:socioeconomic-benefits.reports.kpis-overview')
    ->name('socioeconomic-benefits.reports.kpis-overview');
Route::get('/socioeconomic_benefits/reports/insureds_by_adscripcion', [InsuredReportsController::class, 'byAdscripcion'])
    ->middleware('permission:socioeconomic-benefits.reports.insureds-by-adscripcion')
    ->name('socioeconomic-benefits.reports.insureds-by-adscripcion');
Route::get('/socioeconomic_benefits/medical-provider-reports', [MedicalProviderReportController::class, 'index'])
    ->middleware('permission:socioeconomic-benefits.reports.medical-provider')
    ->name('socioeconomic-benefits.medical-provider-reports.index');
Route::post('/socioeconomic_benefits/medical-provider-reports/generate', [MedicalProviderReportController::class, 'generate'])
    ->middleware('permission:socioeconomic-benefits.reports.medical-provider')
    ->name('socioeconomic-benefits.medical-provider-reports.generate');
Route::get('/socioeconomic_benefits/medical-provider-reports/{filename}', [MedicalProviderReportController::class, 'download'])
    ->middleware('permission:socioeconomic-benefits.reports.medical-provider')
    ->name('socioeconomic-benefits.medical-provider-reports.download');

// Rutas heredadas para imágenes por folio; el acceso sigue la consulta del expediente.
Route::get('/photo/insureds/{filename}', function ($filename) {
    abort_unless(preg_match('/^[A-Za-z0-9_-]{1,15}\.jpg$/i', $filename) === 1, 404);

    $path = app(NasMediaStorage::class)->insuredPhotoPathForFileNumber(substr($filename, 0, -4));
    abort_unless($path, 404);
    $stream = @fopen($path, 'rb');

    abort_unless($stream !== false, 404);

    return response()->stream(static function () use ($stream): void {
        try {
            fpassthru($stream);
        } finally {
            fclose($stream);
        }
    }, 200, [
        'Content-Type' => 'image/jpeg',
        'Cache-Control' => 'private, no-store',
        'X-Content-Type-Options' => 'nosniff',
    ]);
})
    ->middleware('permission:socioeconomic-benefits.insureds.show')
    ->name('socioeconomic-benefits.legacy.insureds.photo');

Route::get('/photo/beneficiaries/{filename}', function ($filename) {
    abort_unless(preg_match('/^[A-Za-z0-9_-]{1,15}\.jpg$/i', $filename) === 1, 404);

    $path = app(NasMediaStorage::class)->beneficiaryPhotoPathForFileNumber(substr($filename, 0, -4));
    abort_unless($path, 404);
    $stream = @fopen($path, 'rb');

    abort_unless($stream !== false, 404);

    return response()->stream(static function () use ($stream): void {
        try {
            fpassthru($stream);
        } finally {
            fclose($stream);
        }
    }, 200, [
        'Content-Type' => 'image/jpeg',
        'Cache-Control' => 'private, no-store',
        'X-Content-Type-Options' => 'nosniff',
    ]);
})
    ->middleware('permission:socioeconomic-benefits.beneficiaries.show')
    ->name('socioeconomic-benefits.legacy.beneficiaries.photo');
