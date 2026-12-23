<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    config(['institutional_notice.enabled' => false]);
});

function userWithRolePermission(string $permissionName): User
{
    $user = User::factory()->create();
    $permission = Permission::firstOrCreate(
        ['name' => $permissionName, 'guard_name' => 'web'],
        ['category' => 'Tecnologias'],
    );
    $user->givePermissionTo($permission);

    return $user;
}

it('authorizes the roles list by roles.index without requiring a particular role', function () {
    DB::beginTransaction();

    try {
        $user = userWithRolePermission('roles.index');

        $this->actingAs($user)->get(route('roles.index'))->assertOk();
    } finally {
        DB::rollBack();
    }
});

it('denies the roles list when the user lacks roles.index', function () {
    DB::beginTransaction();

    try {
        $this->actingAs(User::factory()->create())
            ->get(route('roles.index'))
            ->assertForbidden();
    } finally {
        DB::rollBack();
    }
});

it('authorizes role creation and editing routes with their own permissions', function () {
    DB::beginTransaction();

    try {
        $role = Role::create([
            'name' => 'RouteRole'.bin2hex(random_bytes(4)),
            'guard_name' => 'web',
        ]);

        $this->actingAs(userWithRolePermission('roles.create'))
            ->get(route('roles.create'))
            ->assertOk();

        $this->actingAs(userWithRolePermission('roles.edit'))
            ->get(route('roles.edit', $role->id))
            ->assertOk();

        $this->actingAs(User::factory()->create())
            ->get(route('roles.create'))
            ->assertForbidden();
    } finally {
        DB::rollBack();
    }
});

it('authorizes role-permission management with roles.manage', function () {
    DB::beginTransaction();

    try {
        $this->actingAs(userWithRolePermission('roles.manage'))
            ->get(route('roles.manage'))
            ->assertOk();

        $this->actingAs(User::factory()->create())
            ->get(route('roles.manage'))
            ->assertForbidden();
    } finally {
        DB::rollBack();
    }
});
