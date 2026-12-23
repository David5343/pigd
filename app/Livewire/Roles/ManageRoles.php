<?php

namespace App\Livewire\Roles;

use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class ManageRoles extends Component
{
    public $roles;
    public $permissionsGrouped = [];
    public $selectedRole;
    public array $selectedPermissions = [];

    public function mount()
    {
        $this->roles = Role::all();
        $this->permissionsGrouped = Permission::all()->groupBy('category')->map(fn($permissions) => $permissions->toArray())->toArray();
    
        // Seleccionar automáticamente el primer rol si existe
        if ($this->roles->isNotEmpty()) {
            $this->selectedRole = $this->roles->first()->id;
            $this->loadPermissions();
        }
    }

    public function updatedSelectedRole()
    {
        $this->loadPermissions();
    }
    private function loadPermissions()
    {
        $role = Role::find($this->selectedRole);
        $this->selectedPermissions = $role ? $role->permissions->pluck('id')->toArray() : [];
    }
    public function savePermissions(): void
    {
        abort_unless(
            auth()->user()?->hasAnyRole(['Tecnologías', 'SuperAdmin']),
            403
        );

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
            'Los permisos seleccionados se sincronizaron correctamente con el rol.'
        );
    }

    public function render()
    {
        return view('livewire.roles.manage-roles');
    }
}

