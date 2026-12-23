<?php

namespace App\Livewire\Roles;

use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class ManageRoles extends Component
{
    public $selectedRole;
    public array $selectedPermissions = [];

    public function mount(): void
    {
        $firstRoleId = Role::query()->orderBy('id')->value('id');

        if ($firstRoleId !== null) {
            $this->selectedRole = $firstRoleId;
            $this->loadPermissions();
        }
    }

    public function updatedSelectedRole(): void
    {
        $this->authorizeManagement();
        $this->loadPermissions();
    }

    private function loadPermissions(): void
    {
        $this->selectedPermissions = $this->selectedRole
            ? Role::query()->find($this->selectedRole)?->permissions()->pluck('permissions.id')->all() ?? []
            : [];
    }

    public function savePermissions(): void
    {
        $this->authorizeManagement();

        $validated = $this->validate([
            'selectedRole' => ['required', 'integer', 'exists:roles,id'],
            'selectedPermissions' => ['array'],
            'selectedPermissions.*' => ['integer', 'distinct', 'exists:permissions,id'],
        ]);

        $role = Role::findOrFail($validated['selectedRole']);
        $permissions = Permission::query()
            ->whereIn('id', $validated['selectedPermissions'])
            ->get();

        DB::transaction(fn () => $role->syncPermissions($permissions));

        $this->loadPermissions();
        $this->dispatch(
            'permissions-synced',
            message: 'Los permisos seleccionados se sincronizaron correctamente con el rol.'
        );
    }

    public function render()
    {
        $this->authorizeManagement();

        $roles = Role::query()->orderBy('name')->get(['id', 'name']);
        $permissionsGrouped = Permission::query()
            ->orderBy('category')
            ->orderBy('name')
            ->get(['id', 'name', 'category'])
            ->groupBy('category')
            ->map(fn ($permissions) => $permissions->toArray())
            ->toArray();

        return view('livewire.roles.manage-roles', compact('roles', 'permissionsGrouped'));
    }

    private function authorizeManagement(): void
    {
        abort_unless(auth()->user()?->can('roles.manage'), 403);
    }
}

