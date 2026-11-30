<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class MedicalCatalogPermissionsSeeder extends Seeder
{
    private const PERMISSIONS = [
        'medical.catalogs.medication-units.index',
        'medical.catalogs.medication-units.create',
        'medical.catalogs.medication-units.edit',
        'medical.catalogs.medication-units.update',

        'medical.catalogs.catalog-years.index',
        'medical.catalogs.catalog-years.create',
        'medical.catalogs.catalog-years.edit',
        'medical.catalogs.catalog-years.update',

        'medical.catalogs.medications.index',
        'medical.catalogs.medications.create',
        'medical.catalogs.medications.edit',
        'medical.catalogs.medications.update',
        'medical.catalogs.medications.import',
        'medical.catalogs.medications.prices.update',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        DB::transaction(function (): void {
            foreach (self::PERMISSIONS as $name) {
                Permission::updateOrCreate(
                    ['name' => $name, 'guard_name' => 'web'],
                    ['category' => 'CoordinacionMedica']
                );
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
