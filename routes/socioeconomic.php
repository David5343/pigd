<?php
use App\Http\Controllers\SocioeconomicBenefits\MembershipController;
use App\Http\Controllers\SocioeconomicBenefits\BeneficiaryController;
use App\Http\Controllers\Catalogs\DependencyController;
use App\Http\Controllers\Catalogs\SubdependencyController;
use App\Http\Controllers\Catalogs\PensionTypeController;
use App\Http\Controllers\Catalogs\RankController;
use App\Http\Controllers\Catalogs\WorkRiskController;
use App\Http\Controllers\SocioeconomicBenefits\BeneficiaryReportsController;
use App\Http\Controllers\SocioeconomicBenefits\InsuredReportsController;
use App\Http\Controllers\SocioeconomicBenefits\KpisOverviewReportsController;
use App\Http\Controllers\SocioeconomicBenefits\ReportsController;
use App\Http\Controllers\SocioeconomicBenefits\SocioeconomicBenefitsDashboardController;
use App\Http\Controllers\SocioeconomicBenefits\InsuredPhotoController;
use App\Http\Controllers\SocioeconomicBenefits\InsuredSignatureController;
use App\Http\Controllers\SocioeconomicBenefits\BeneficiaryPhotoController;
use App\Http\Controllers\SocioeconomicBenefits\InsuredCredentialPdfController;
use App\Http\Controllers\SocioeconomicBenefits\PensionerController;
use App\Http\Controllers\SocioeconomicBenefits\PensionerBeneficiaryController;
use App\Services\SocioeconomicBenefits\NasMediaStorage;
use Illuminate\Support\Facades\Route;

Route::get('/socioeconomic_benefits/insureds/{insuredId}/photo', [InsuredPhotoController::class, 'show'])
    ->middleware('role:JefaturaCoordinacion|PrestacionesSocioEconomicas|JefaturaPrestaciones|Enlace|CoordinacionMedica|JefaturaAdministracion|SuperAdmin')
    ->name('socioeconomic_benefits.insured-photo');
Route::get('/socioeconomic_benefits/beneficiaries/{beneficiaryId}/photo', [BeneficiaryPhotoController::class, 'show'])
    ->middleware('role:JefaturaCoordinacion|PrestacionesSocioEconomicas|JefaturaPrestaciones|Enlace|CoordinacionMedica|JefaturaAdministracion|SuperAdmin')
    ->name('socioeconomic_benefits.beneficiary-photo');
Route::get('/socioeconomic_benefits/insureds/{insuredId}/credentials/{credentialId}/pdf', [InsuredCredentialPdfController::class, 'show'])
    ->middleware('role:JefaturaCoordinacion|PrestacionesSocioEconomicas|JefaturaPrestaciones|Enlace|CoordinacionMedica|JefaturaAdministracion|SuperAdmin')
    ->name('socioeconomic_benefits.insured-credential-pdf');
Route::get('/socioeconomic_benefits/insureds/{insuredId}/signature', [InsuredSignatureController::class, 'show'])
    ->middleware('role:JefaturaCoordinacion|PrestacionesSocioEconomicas|JefaturaPrestaciones|Enlace|CoordinacionMedica|JefaturaAdministracion|SuperAdmin')
    ->name('socioeconomic_benefits.insured-signature');

Route::group(['middleware' => ['role:JefaturaCoordinacion|PrestacionesSocioEconomicas|JefaturaPrestaciones|SuperAdmin']], function () {
    // Portada del módulo de Prestaciones Socioeconómicas
    Route::get('/socioeconomic_benefits', [SocioeconomicBenefitsDashboardController::class, 'index'])
        ->name('socioeconomic_benefits.index');

    //Rutas para titulares
    Route::get('/socioeconomic_benefits/membership', [MembershipController::class, 'index'])->name('membership.index');
    Route::get('/socioeconomic_benefits/membership/create', [MembershipController::class, 'create'])->name('membership.create');
    Route::get('/socioeconomic_benefits/membership/{id}', [MembershipController::class, 'show'])->name('membership.show');
    Route::get('/socioeconomic_benefits/membership/{id}/edit', [MembershipController::class, 'edit'])->name('membership.edit');
    Route::put('/socioeconomic_benefits/membership/{id}', [MembershipController::class, 'update'])->name('membership.update');
    //Rutas para familiares
    Route::get('/socioeconomic_benefits/beneficiaries', [BeneficiaryController::class, 'index'])->name('beneficiaries.index');
    Route::get('/socioeconomic_benefits/beneficiaries/create', [BeneficiaryController::class, 'create'])->name('beneficiaries.create');
    Route::get('/socioeconomic_benefits/beneficiaries/{id}', [BeneficiaryController::class, 'show'])->name('beneficiaries.show');
    Route::get('/socioeconomic_benefits/beneficiaries/{id}/edit', [BeneficiaryController::class, 'edit'])->name('beneficiaries.edit');
    Route::put('/socioeconomic_benefits/beneficiaries/{id}', [BeneficiaryController::class, 'update'])->name('beneficiaries.update');
    //Rutas para pensionados
    Route::get('/socioeconomic_benefits/pensioners', [PensionerController::class, 'index'])->name('pensioners.index');
    //Rutas para beneficiarios de pensionados
    Route::get('/socioeconomic_benefits/pensioner-beneficiaries', [PensionerBeneficiaryController::class, 'index'])
        ->name('pensioner-beneficiaries.index');
    //Rutas para Dependencias
    Route::get('/socioeconomic_benefits/catalogs/dependencies', [DependencyController::class, 'index'])->name('dependencies.index');
    Route::get('/socioeconomic_benefits/catalogs/dependencies/create', [DependencyController::class, 'create'])->name('dependencies.create');
    Route::get('/socioeconomic_benefits/catalogs/dependencies/{id}/edit', [DependencyController::class, 'edit'])->name('dependencies.edit');
    Route::put('/socioeconomic_benefits/catalogs/dependencies/{id}', [DependencyController::class, 'update'])->name('dependencies.update');
        //Rutas para Subdependencias
    Route::get('/socioeconomic_benefits/catalogs/subdependencies', [SubdependencyController::class, 'index'])->name('subdependencies.index');
    Route::get('/socioeconomic_benefits/catalogs/subdependencies/create', [SubdependencyController::class, 'create'])->name('subdependencies.create');
    Route::get('/socioeconomic_benefits/catalogs/subdependencies/{id}/edit', [SubdependencyController::class, 'edit'])->name('subdependencies.edit');
    Route::put('/socioeconomic_benefits/catalogs/subdependencies/{id}', [SubdependencyController::class, 'update'])->name('subdependencies.update');
            //Rutas para Tipo de pensiones
    Route::get('/socioeconomic_benefits/catalogs/pension_types', [PensionTypeController::class, 'index'])->name('pension_types.index');
    Route::get('/socioeconomic_benefits/catalogs/pension_types/create', [PensionTypeController::class, 'create'])->name('pension_types.create');
    Route::get('/socioeconomic_benefits/catalogs/pension_types/{id}/edit', [PensionTypeController::class, 'edit'])->name('pension_types.edit');
    Route::put('/socioeconomic_benefits/catalogs/pension_types/{id}', [PensionTypeController::class, 'update'])->name('pension_types.update');
    //Rutas para Tipo de riesgos de trabajo
    Route::get('/socioeconomic_benefits/catalogs/work_risks', [WorkRiskController::class, 'index'])->name('work_risks.index');
    Route::get('/socioeconomic_benefits/catalogs/work_risks/create', [WorkRiskController::class, 'create'])->name('work_risks.create');
    Route::get('/socioeconomic_benefits/catalogs/work_risks/{id}/edit', [WorkRiskController::class, 'edit'])->name('work_risks.edit');
    Route::put('/socioeconomic_benefits/catalogs/work_risks/{id}', [WorkRiskController::class, 'update'])->name('work_risks.update');
        //Rutas para Categorias
    Route::get('/socioeconomic_benefits/catalogs/ranks', [RankController::class, 'index'])->name('ranks.index');
    Route::get('/socioeconomic_benefits/catalogs/ranks/create', [RankController::class, 'create'])->name('ranks.create');
    Route::get('/socioeconomic_benefits/catalogs/ranks/{id}/edit', [RankController::class, 'edit'])->name('ranks.edit');
    Route::put('/socioeconomic_benefits/catalogs/ranks/{id}', [RankController::class, 'update'])->name('ranks.update');
    //Rutas para reportes
    Route::get('/socioeconomic_benefits/reports', [ReportsController::class, 'index'])->name('reports.index');
    Route::get('/socioeconomic_benefits/reports/insured_altas', [InsuredReportsController::class, 'altas'])->name('reports.insureds-altas');
    Route::get('/socioeconomic_benefits/reports/insured_bajas', [InsuredReportsController::class, 'bajas'])->name('reports.insureds-bajas');
    Route::get('/socioeconomic_benefits/reports/beneficiary_altas', [BeneficiaryReportsController::class, 'altas'])->name('reports.beneficiaries-altas');
    Route::get('/socioeconomic_benefits/reports/beneficiary_bajas', [BeneficiaryReportsController::class, 'bajas'])->name('reports.beneficiaries-bajas');
    Route::get('/socioeconomic_benefits/reports/kpis_overview', [KpisOverviewReportsController::class, 'getInsuredsTotal'])->name('reports.kpis-overview');
    Route::get('/socioeconomic_benefits/reports/insureds_by_adscription', [InsuredReportsController::class, 'byAdscripcion'])->name('reports.insureds-by-adscription');
        });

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
});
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
});
