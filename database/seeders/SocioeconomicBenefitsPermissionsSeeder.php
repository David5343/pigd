<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class SocioeconomicBenefitsPermissionsSeeder extends Seeder
{
    private const LEGACY_EXPEDIENT_PDF_PERMISSION = 'socioeconomic-benefits.expedients.pdf';

    private const EXPEDIENT_PDF_PERMISSIONS = [
        'socioeconomic-benefits.insureds.expedient.pdf',
        'socioeconomic-benefits.beneficiaries.expedient.pdf',
        'socioeconomic-benefits.pensioners.expedient.pdf',
        'socioeconomic-benefits.pensioner-beneficiaries.expedient.pdf',
    ];

    private const PERMISSIONS = [
        'socioeconomic-benefits.index', // Visibilidad del dropdown de Prestaciones.

        'socioeconomic-benefits.insureds.index',
        'socioeconomic-benefits.insureds.create',
        'socioeconomic-benefits.insureds.show',
        'socioeconomic-benefits.insureds.expedient.pdf',
        'socioeconomic-benefits.insureds.edit',
        'socioeconomic-benefits.insureds.update',
        'socioeconomic-benefits.insureds.deactivate',
        'socioeconomic-benefits.insureds.families.view',
        'socioeconomic-benefits.insureds.credentials.view',
        'socioeconomic-benefits.insureds.credentials.issue',
        'socioeconomic-benefits.insureds.credentials.expire',
        'socioeconomic-benefits.insureds.photo',
        'socioeconomic-benefits.insureds.photo.capture',
        'socioeconomic-benefits.insureds.signature',
        'socioeconomic-benefits.insureds.signature.capture',
        'socioeconomic-benefits.insureds.credentials.pdf',
        'socioeconomic-benefits.legacy.insureds.photo',

        'socioeconomic-benefits.beneficiaries.index',
        'socioeconomic-benefits.beneficiaries.create',
        'socioeconomic-benefits.beneficiaries.show',
        'socioeconomic-benefits.beneficiaries.expedient.pdf',
        'socioeconomic-benefits.beneficiaries.edit',
        'socioeconomic-benefits.beneficiaries.update',
        'socioeconomic-benefits.beneficiaries.deactivate',
        'socioeconomic-benefits.beneficiaries.photo',
        'socioeconomic-benefits.beneficiaries.photo.capture',
        'socioeconomic-benefits.beneficiaries.credentials.view',
        'socioeconomic-benefits.beneficiaries.credentials.issue',
        'socioeconomic-benefits.beneficiaries.credentials.expire',
        'socioeconomic-benefits.beneficiaries.credentials.pdf',
        'socioeconomic-benefits.legacy.beneficiaries.photo',

        'socioeconomic-benefits.pensioners.index',
        'socioeconomic-benefits.pensioners.create',
        'socioeconomic-benefits.pensioners.show',
        'socioeconomic-benefits.pensioners.expedient.pdf',
        'socioeconomic-benefits.pensioners.edit',
        'socioeconomic-benefits.pensioners.update',
        'socioeconomic-benefits.pensioners.deactivate',
        'socioeconomic-benefits.pensioners.photo',
        'socioeconomic-benefits.pensioners.photo.capture',
        'socioeconomic-benefits.pensioners.signature',
        'socioeconomic-benefits.pensioners.signature.capture',
        'socioeconomic-benefits.pensioners.families.view',
        'socioeconomic-benefits.pensioners.credentials.view',
        'socioeconomic-benefits.pensioners.credentials.issue',
        'socioeconomic-benefits.pensioners.credentials.expire',
        'socioeconomic-benefits.pensioners.credentials.pdf',
        'socioeconomic-benefits.pensioner-beneficiaries.index',
        'socioeconomic-benefits.pensioner-beneficiaries.create',
        'socioeconomic-benefits.pensioner-beneficiaries.edit',
        'socioeconomic-benefits.pensioner-beneficiaries.update',
        'socioeconomic-benefits.pensioner-beneficiaries.show',
        'socioeconomic-benefits.pensioner-beneficiaries.expedient.pdf',
        'socioeconomic-benefits.pensioner-beneficiaries.photo',
        'socioeconomic-benefits.pensioner-beneficiaries.photo.capture',
        'socioeconomic-benefits.pensioner-beneficiaries.credentials.view',
        'socioeconomic-benefits.pensioner-beneficiaries.credentials.issue',
        'socioeconomic-benefits.pensioner-beneficiaries.credentials.expire',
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
        'socioeconomic-benefits.reports.medical-provider',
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

            $this->migrateLegacyExpedientPdfPermission();
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function migrateLegacyExpedientPdfPermission(): void
    {
        $legacyPermission = Permission::query()
            ->where('name', self::LEGACY_EXPEDIENT_PDF_PERMISSION)
            ->where('guard_name', 'web')
            ->first();

        if (! $legacyPermission) {
            return;
        }

        $permissionIds = Permission::query()
            ->whereIn('name', self::EXPEDIENT_PDF_PERMISSIONS)
            ->where('guard_name', 'web')
            ->pluck('id');

        $tableNames = config('permission.table_names');
        $columnNames = config('permission.column_names');
        $permissionKey = $columnNames['permission_pivot_key'] ?? 'permission_id';
        $roleKey = $columnNames['role_pivot_key'] ?? 'role_id';
        $modelKey = $columnNames['model_morph_key'] ?? 'model_id';

        $roleAssignments = DB::table($tableNames['role_has_permissions'])
            ->where($permissionKey, $legacyPermission->id)
            ->get([$roleKey]);
        $modelAssignments = DB::table($tableNames['model_has_permissions'])
            ->where($permissionKey, $legacyPermission->id)
            ->get();

        foreach ($permissionIds as $permissionId) {
            $roleRows = $roleAssignments
                ->map(fn ($assignment) => [
                    $permissionKey => $permissionId,
                    $roleKey => $assignment->{$roleKey},
                ])
                ->all();

            if ($roleRows !== []) {
                DB::table($tableNames['role_has_permissions'])->insertOrIgnore($roleRows);
            }

            foreach ($modelAssignments as $assignment) {
                $modelRow = [
                    $permissionKey => $permissionId,
                    'model_type' => $assignment->model_type,
                    $modelKey => $assignment->{$modelKey},
                ];

                if (config('permission.teams')) {
                    $teamKey = $columnNames['team_foreign_key'] ?? 'team_id';
                    $modelRow[$teamKey] = $assignment->{$teamKey};
                }

                DB::table($tableNames['model_has_permissions'])->insertOrIgnore($modelRow);
            }
        }

        DB::table($tableNames['role_has_permissions'])
            ->where($permissionKey, $legacyPermission->id)
            ->delete();
        DB::table($tableNames['model_has_permissions'])
            ->where($permissionKey, $legacyPermission->id)
            ->delete();

        $legacyPermission->delete();
    }
}
