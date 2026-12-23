<?php

use App\Livewire\Roles\ManageRoles;
use App\Livewire\Roles\RolesEdit;
use App\Livewire\Roles\RolesCreate;
use App\Livewire\Roles\Roles;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(Tests\TestCase::class);

it('saves the selected permissions for a role as one batch', function () {
    DB::beginTransaction();

    try {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('SuperAdmin', 'web'));

        $suffix = bin2hex(random_bytes(4));
        $role = Role::create(['name' => 'ManageRoles'.$suffix, 'guard_name' => 'web']);
        $permissionA = Permission::create([
            'name' => 'socioeconomic-benefits.test-a-'.$suffix,
            'guard_name' => 'web',
            'category' => 'PrestacionesSocioEconomicas',
        ]);
        $permissionB = Permission::create([
            'name' => 'socioeconomic-benefits.test-b-'.$suffix,
            'guard_name' => 'web',
            'category' => 'PrestacionesSocioEconomicas',
        ]);
        $permissionToRemove = Permission::create([
            'name' => 'socioeconomic-benefits.test-remove-'.$suffix,
            'guard_name' => 'web',
            'category' => 'PrestacionesSocioEconomicas',
        ]);
        $role->givePermissionTo($permissionToRemove);

        Livewire::actingAs($user)
            ->test(ManageRoles::class)
            ->set('selectedRole', $role->id)
            ->set('selectedPermissions', [$permissionA->id, $permissionB->id])
            ->call('savePermissions')
            ->assertDispatched(
                'permissions-synced',
                'Los permisos seleccionados se sincronizaron correctamente con el rol.'
            );

        expect($role->fresh()->permissions->modelKeys())
            ->toEqualCanonicalizing([$permissionA->id, $permissionB->id]);
    } finally {
        DB::rollBack();
    }
});

it('denies permission synchronization to users without an administrator role', function () {
    DB::beginTransaction();

    try {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'ManageRoles'.bin2hex(random_bytes(4)), 'guard_name' => 'web']);
        $permission = Permission::create([
            'name' => 'socioeconomic-benefits.test-'.bin2hex(random_bytes(4)),
            'guard_name' => 'web',
            'category' => 'PrestacionesSocioEconomicas',
        ]);

        Livewire::actingAs($user)
            ->test(ManageRoles::class)
            ->set('selectedRole', $role->id)
            ->set('selectedPermissions', [$permission->id])
            ->call('savePermissions')
            ->assertForbidden();

        expect($role->fresh()->permissions)->toBeEmpty();
    } finally {
        DB::rollBack();
    }
});

it('resets role pagination when the page size changes', function () {
    DB::beginTransaction();

    try {
        for ($index = 0; $index < 12; $index++) {
            Role::create([
                'name' => 'PaginatedRole'.bin2hex(random_bytes(4)),
                'guard_name' => 'web',
            ]);
        }

        Livewire::test(Roles::class)
            ->call('setPage', 2)
            ->set('numberRows', '25')
            ->assertSet('paginators.page', 1);
    } finally {
        DB::rollBack();
    }
});

it('uses the default role page size when an unsupported size is submitted', function () {
    Livewire::test(Roles::class)
        ->set('numberRows', '999')
        ->assertViewHas('lista', fn ($roles) => $roles->perPage() === 10);
});

it('opens the create-role modal and creates the role from its independent component', function () {
    DB::beginTransaction();

    try {
        $name = 'ModalRole'.bin2hex(random_bytes(4));

        Livewire::test(RolesCreate::class)
            ->dispatch('open-role-create')
            ->assertSet('showModal', true)
            ->set('name', $name)
            ->call('guardar')
            ->assertSet('creationComplete', true)
            ->assertDispatched('role-created');

        expect(Role::where('name', $name)->where('guard_name', 'web')->exists())->toBeTrue();
    } finally {
        DB::rollBack();
    }
});

it('opens the edit-role component and updates the selected role', function () {
    DB::beginTransaction();

    try {
        $role = Role::create([
            'name' => 'RoleBeforeEdit'.bin2hex(random_bytes(4)),
            'guard_name' => 'web',
        ]);
        $newName = 'RoleAfterEdit'.bin2hex(random_bytes(4));

        Livewire::test(RolesEdit::class)
            ->dispatch('open-role-edit', roleId: $role->id)
            ->assertSet('showModal', true)
            ->assertSet('name', $role->name)
            ->set('name', $newName)
            ->call('guardar')
            ->assertSet('editComplete', true)
            ->assertDispatched('role-updated');

        expect($role->fresh()->name)->toBe($newName);
    } finally {
        DB::rollBack();
    }
});

it('rejects a duplicate name when editing a role', function () {
    DB::beginTransaction();

    try {
        $suffix = bin2hex(random_bytes(4));
        $role = Role::create(['name' => 'Editable'.$suffix, 'guard_name' => 'web']);
        $existingRole = Role::create(['name' => 'Existing'.$suffix, 'guard_name' => 'web']);

        Livewire::test(RolesEdit::class)
            ->dispatch('open-role-edit', roleId: $role->id)
            ->set('name', $existingRole->name)
            ->call('guardar')
            ->assertHasErrors(['name' => 'unique']);

        expect($role->fresh()->name)->toBe('Editable'.$suffix);
    } finally {
        DB::rollBack();
    }
});

it('keeps permission switches focused within their visible control area', function () {
    DB::beginTransaction();

    try {
        Permission::create([
            'name' => 'permission-switch-test-'.bin2hex(random_bytes(4)),
            'guard_name' => 'web',
            'category' => 'Test',
        ]);

        Livewire::test(ManageRoles::class)
            ->assertSee('peer absolute inset-0 z-10 m-0 h-full w-full cursor-pointer opacity-0')
            ->assertDontSee('peer sr-only');
    } finally {
        DB::rollBack();
    }
});
