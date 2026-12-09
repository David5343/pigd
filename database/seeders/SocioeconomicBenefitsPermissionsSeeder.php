<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class SocioeconomicBenefitsPermissionsSeeder extends Seeder
{
    private const PERMISSIONS = [
        'socioeconomic-benefits.index', // Visibilidad del dropdown de Prestaciones.
        'socioeconomic-benefits.expedients.pdf',

        'socioeconomic-benefits.insureds.index',
        'socioeconomic-benefits.insureds.create',
        'socioeconomic-benefits.insureds.show',
        'socioeconomic-benefits.insureds.edit',
        'socioeconomic-benefits.insureds.update',
        'socioeconomic-benefits.insureds.families.view',
        'socioeconomic-benefits.insureds.credentials.view',
        'socioeconomic-benefits.insureds.credentials.issue',
        'socioeconomic-benefits.insureds.photo',
        'socioeconomic-benefits.insureds.photo.capture',
        'socioeconomic-benefits.insureds.signature',
        'socioeconomic-benefits.insureds.signature.capture',
        'socioeconomic-benefits.insureds.credentials.pdf',
        'socioeconomic-benefits.legacy.insureds.photo',

        'socioeconomic-benefits.beneficiaries.index',
        'socioeconomic-benefits.beneficiaries.create',
        'socioeconomic-benefits.beneficiaries.show',
        'socioeconomic-benefits.beneficiaries.edit',
        'socioeconomic-benefits.beneficiaries.update',
        'socioeconomic-benefits.beneficiaries.photo',
        'socioeconomic-benefits.beneficiaries.photo.capture',
        'socioeconomic-benefits.beneficiaries.credentials.view',
        'socioeconomic-benefits.beneficiaries.credentials.issue',
        'socioeconomic-benefits.beneficiaries.credentials.pdf',
        'socioeconomic-benefits.legacy.beneficiaries.photo',

        'socioeconomic-benefits.pensioners.index',
        'socioeconomic-benefits.pensioners.create',
        'socioeconomic-benefits.pensioners.show',
        'socioeconomic-benefits.pensioners.edit',
        'socioeconomic-benefits.pensioners.update',
        'socioeconomic-benefits.pensioners.photo',
        'socioeconomic-benefits.pensioners.photo.capture',
        'socioeconomic-benefits.pensioners.signature',
        'socioeconomic-benefits.pensioners.signature.capture',
        'socioeconomic-benefits.pensioners.families.view',
        'socioeconomic-benefits.pensioners.credentials.view',
        'socioeconomic-benefits.pensioners.credentials.issue',
        'socioeconomic-benefits.pensioners.credentials.pdf',
        'socioeconomic-benefits.pensioner-beneficiaries.index',
        'socioeconomic-benefits.pensioner-beneficiaries.create',
        'socioeconomic-benefits.pensioner-beneficiaries.edit',
        'socioeconomic-benefits.pensioner-beneficiaries.update',
        'socioeconomic-benefits.pensioner-beneficiaries.show',
        'socioeconomic-benefits.pensioner-beneficiaries.photo',
        'socioeconomic-benefits.pensioner-beneficiaries.photo.capture',
        'socioeconomic-benefits.pensioner-beneficiaries.credentials.view',
        'socioeconomic-benefits.pensioner-beneficiaries.credentials.issue',
        'socioeconomic-benefits.pensioner-beneficiaries.credentials.pdf',

        'socioeconomic-benefits.catalogs.dependencies.index',
        'socioeconomic-benefits.catalogs.dependencies.create',
        'socioeconomic-benefits.catalogs.dependencies.edit',
        'socioeconomic-benefits.catalogs.dependencies.update',
        'socioeconomic-benefits.catalogs.subdependencies.index',
        'socioeconomic-benefits.catalogs.subdependencies.create',
        'socioeconomic-benefits.catalogs.subdependencies.edit',
        'socioeconomic-benefits.catalogs.subdependencies.update',
        'socioeconomic-benefits.catalogs.pension-types.index',
        'socioeconomic-benefits.catalogs.pension-types.create',
        'socioeconomic-benefits.catalogs.pension-types.edit',
        'socioeconomic-benefits.catalogs.pension-types.update',
        'socioeconomic-benefits.catalogs.work-risks.index',
        'socioeconomic-benefits.catalogs.work-risks.create',
        'socioeconomic-benefits.catalogs.work-risks.edit',
        'socioeconomic-benefits.catalogs.work-risks.update',
        'socioeconomic-benefits.catalogs.ranks.index',
        'socioeconomic-benefits.catalogs.ranks.create',
        'socioeconomic-benefits.catalogs.ranks.edit',
        'socioeconomic-benefits.catalogs.ranks.update',

        'socioeconomic-benefits.reports.index', // Índice de reportes y gráficas.
        'socioeconomic-benefits.reports.insureds-altas',
        'socioeconomic-benefits.reports.insureds-bajas',
        'socioeconomic-benefits.reports.beneficiaries-altas',
        'socioeconomic-benefits.reports.beneficiaries-bajas',
        'socioeconomic-benefits.reports.kpis-overview',
        'socioeconomic-benefits.reports.insureds-by-adscripcion',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        DB::transaction(function (): void {
            foreach (self::PERMISSIONS as $name) {
                Permission::updateOrCreate(
                    ['name' => $name, 'guard_name' => 'web'],
                    ['category' => 'PrestacionesSocioEconomicas']
                );
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
