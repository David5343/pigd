<?php

use App\Livewire\Users\Users;
use App\Livewire\Users\UsersCreate;
use App\Livewire\Users\UsersEdit;
use App\Livewire\Users\UsersStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(Tests\TestCase::class);

it('uses the default page size when an unsupported user page size is submitted', function () {
    Livewire::test(Users::class)
        ->set('numberRows', '999')
        ->assertViewHas('users', fn ($users) => $users->perPage() === 10);
});

it('opens the independent user creation modal from its event', function () {
    DB::beginTransaction();

    try {
        Role::create([
            'name' => 'UserCreateRole'.bin2hex(random_bytes(4)),
            'guard_name' => 'web',
        ]);

        Livewire::test(UsersCreate::class)
            ->assertSet('showModal', false)
            ->dispatch('open-user-create')
            ->assertSet('showModal', true);
    } finally {
        DB::rollBack();
    }
});

it('creates a user from the independent modal and notifies the list', function () {
    DB::beginTransaction();

    try {
        $roleName = 'UserCreateRole'.bin2hex(random_bytes(4));
        Role::create(['name' => $roleName, 'guard_name' => 'web']);
        $email = 'new-user-'.bin2hex(random_bytes(4)).'@example.test';

        Livewire::test(UsersCreate::class)
            ->dispatch('open-user-create')
            ->set('name', 'Nuevo Usuario')
            ->set('email', $email)
            ->set('password', 'password1')
            ->set('role', $roleName)
            ->call('guardar')
            ->assertSet('creationComplete', true)
            ->assertDispatched('user-created');

        $user = User::where('email', $email)->firstOrFail();
        expect($user->hasRole($roleName))->toBeTrue();
    } finally {
        DB::rollBack();
    }
});

it('opens the independent user edit modal with the selected user values', function () {
    DB::beginTransaction();

    try {
        $roleName = 'UserEditRole'.bin2hex(random_bytes(4));
        $role = Role::create(['name' => $roleName, 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        Livewire::test(UsersEdit::class)
            ->dispatch('open-user-edit', userId: $user->id)
            ->assertSet('showModal', true)
            ->assertSet('userId', $user->id)
            ->assertSet('name', $user->name)
            ->assertSet('email', $user->email)
            ->assertSet('role', $roleName);
    } finally {
        DB::rollBack();
    }
});

it('updates a user from the independent modal and notifies the list', function () {
    DB::beginTransaction();

    try {
        $roleName = 'UserEditRole'.bin2hex(random_bytes(4));
        Role::create(['name' => $roleName, 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole(Role::findByName($roleName, 'web'));
        $updatedEmail = 'updated-'.bin2hex(random_bytes(4)).'@example.test';

        Livewire::test(UsersEdit::class)
            ->dispatch('open-user-edit', userId: $user->id)
            ->set('name', 'Usuario Actualizado')
            ->set('email', $updatedEmail)
            ->set('role', $roleName)
            ->call('guardar')
            ->assertSet('editComplete', true)
            ->assertDispatched('user-updated');

        expect($user->fresh()->name)->toBe('Usuario Actualizado')
            ->and($user->fresh()->email)->toBe($updatedEmail)
            ->and($user->fresh()->hasRole($roleName))->toBeTrue();
    } finally {
        DB::rollBack();
    }
});

it('opens the status modal with an action based on the current user state', function () {
    DB::beginTransaction();

    try {
        $user = User::factory()->create();

        Livewire::test(UsersStatus::class)
            ->dispatch('open-user-status', userId: $user->id)
            ->assertSet('showModal', true)
            ->assertSet('userId', $user->id)
            ->assertSet('userName', $user->name)
            ->assertSet('isDisabled', false);

        $user->delete();

        Livewire::test(UsersStatus::class)
            ->dispatch('open-user-status', userId: $user->id)
            ->assertSet('isDisabled', true);
    } finally {
        DB::rollBack();
    }
});

it('disables and restores a user through the independent status modal', function () {
    DB::beginTransaction();

    try {
        $user = User::factory()->create();

        Livewire::test(UsersStatus::class)
            ->dispatch('open-user-status', userId: $user->id)
            ->call('confirmStatusChange')
            ->assertSet('statusChanged', true)
            ->assertDispatched('user-status-updated');

        expect(User::withTrashed()->findOrFail($user->id)->trashed())->toBeTrue();

        Livewire::test(UsersStatus::class)
            ->dispatch('open-user-status', userId: $user->id)
            ->assertSet('isDisabled', true)
            ->call('confirmStatusChange')
            ->assertSet('statusChanged', true)
            ->assertDispatched('user-status-updated');

        expect(User::withTrashed()->findOrFail($user->id)->trashed())->toBeFalse();
    } finally {
        DB::rollBack();
    }
});

it('searches users by name or email', function () {
    DB::beginTransaction();

    try {
        $suffix = bin2hex(random_bytes(4));
        User::factory()->create([
            'name' => 'UserSearch'.$suffix,
            'email' => 'first-'.$suffix.'@example.test',
        ]);
        User::factory()->create([
            'name' => 'AnotherUser'.$suffix,
            'email' => 'user-search-'.$suffix.'@example.test',
        ]);
        User::factory()->create([
            'name' => 'Unrelated'.$suffix,
            'email' => 'unrelated-'.$suffix.'@example.test',
        ]);

        Livewire::test(Users::class)
            ->set('search', 'UserSearch'.$suffix)
            ->assertViewHas('users', fn ($users) => $users->total() === 1)
            ->set('search', 'user-search-'.$suffix)
            ->assertViewHas('users', fn ($users) => $users->total() === 1);
    } finally {
        DB::rollBack();
    }
});
