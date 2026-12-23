<?php

namespace App\Livewire\Roles;

use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class RolesEdit extends Component
{
    #[Locked]
    public ?int $roleId = null;

    public string $name = '';

    public bool $showModal = false;

    public bool $editComplete = false;

    public string $editedRoleName = '';

    public function mount(?int $initialRoleId = null): void
    {
        if ($initialRoleId !== null) {
            $this->openModal($initialRoleId);
        }
    }

    #[On('open-role-edit')]
    public function openModal(int $roleId): void
    {
        abort_unless(auth()->user()?->can('roles.edit'), 403);

        $role = Role::query()
            ->where('guard_name', 'web')
            ->findOrFail($roleId);

        $this->roleId = $role->id;
        $this->name = $role->name;
        $this->editedRoleName = '';
        $this->editComplete = false;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function guardar(): void
    {
        abort_unless(auth()->user()?->can('roles.update'), 403);

        abort_unless($this->roleId !== null, 404);

        $role = Role::query()
            ->where('guard_name', 'web')
            ->findOrFail($this->roleId);

        $this->name = trim($this->name);
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:30', 'unique:roles,name,'.$role->id],
        ]);

        DB::transaction(function () use ($role, $validated): void {
            $role->name = $validated['name'];
            $role->save();
        });

        $this->editedRoleName = $role->name;
        $this->editComplete = true;
        $this->dispatch('role-updated');
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->editComplete = false;
        $this->roleId = null;
        $this->name = '';
        $this->editedRoleName = '';
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.roles.roles-edit');
    }
}
