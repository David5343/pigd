<?php

use App\Http\Controllers\Catalogs\CatalogYearController;
use App\Http\Controllers\Catalogs\MedicationController;
use App\Http\Controllers\Catalogs\MedicationUnitController;
use Illuminate\Support\Facades\Route;

Route::group(['middleware' => ['role:Enlace|JefaturaCoordinacion|CoordinacionMedica|JefaturaAdministracion|SuperAdmin']], function () {
    // Rutas para unidades de medida
    Route::get('/medical_coordination/catalogs/medication_unit', [MedicationUnitController::class, 'index'])
        ->middleware('permission:medical.catalogs.medication-units.index')
        ->name('medication_unit.index');
    Route::get('/medical_coordination/catalogs/medication_unit/create', [MedicationUnitController::class, 'create'])
        ->middleware('permission:medical.catalogs.medication-units.create')
        ->name('medication_unit.create');
    Route::get('/medical_coordination/catalogs/medication_unit/{id}/edit', [MedicationUnitController::class, 'edit'])
        ->middleware('permission:medical.catalogs.medication-units.edit')
        ->name('medication_unit.edit');
    Route::put('/medical_coordination/catalogs/medication_unit/{id}', [MedicationUnitController::class, 'update'])
        ->middleware('permission:medical.catalogs.medication-units.update')
        ->name('medication_unit.update');
    // Rutas para catalogo de años
    Route::get('/medical_coordination/catalogs/catalog_year', [CatalogYearController::class, 'index'])
        ->middleware('permission:medical.catalogs.catalog-years.index')
        ->name('catalog_year.index');
    Route::get('/medical_coordination/catalogs/catalog_year/create', [CatalogYearController::class, 'create'])
        ->middleware('permission:medical.catalogs.catalog-years.create')
        ->name('catalog_year.create');
    Route::get('/medical_coordination/catalogs/catalog_year/{id}/edit', [CatalogYearController::class, 'edit'])
        ->middleware('permission:medical.catalogs.catalog-years.edit')
        ->name('catalog_year.edit');
    Route::put('/medical_coordination/catalogs/catalog_year/{id}', [CatalogYearController::class, 'update'])
        ->middleware('permission:medical.catalogs.catalog-years.update')
        ->name('catalog_year.update');
    // Rutas para medicamentos
    Route::get('/medical_coordination/catalogs/medication', [MedicationController::class, 'index'])
        ->middleware('permission:medical.catalogs.medications.index')
        ->name('medication.index');
    Route::get('/medical_coordination/catalogs/medication/create', [MedicationController::class, 'create'])
        ->middleware('permission:medical.catalogs.medications.create')
        ->name('medication.create');
    Route::get('/medical_coordination/catalogs/medication/{id}/edit', [MedicationController::class, 'edit'])
        ->middleware('permission:medical.catalogs.medications.edit')
        ->name('medication.edit');
    Route::put('/medical_coordination/catalogs/medication/{id}', [MedicationController::class, 'update'])
        ->middleware('permission:medical.catalogs.medications.update')
        ->name('medication.update');
    Route::get('/medical_coordination/catalogs/medication/import', [MedicationController::class, 'import'])
        ->middleware('permission:medical.catalogs.medications.import')
        ->name('medication.import');
});
