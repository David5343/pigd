<?php

namespace App\Livewire\Roles;

use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class RolesCreate extends Component
{
    #[Validate('required|string|max:30|unique:roles,name')]
    public $name = '';

    public bool $showModal = false;

    public bool $creationComplete = false;

    public string $createdRoleName = '';

    public function mount(bool $initiallyOpen = false): void
    {
        $this->showModal = $initiallyOpen;
    }

    #[On('open-role-create')]
    public function openModal(): void
    {
        $this->reset('name', 'createdRoleName', 'creationComplete');
        $this->resetValidation();
        $this->showModal = true;
    }

    public function guardar(): void
    {
        $this->name = trim($this->name);
        $this->validate();

        $role = DB::transaction(fn () => Role::create([
            'name' => $this->name,
            'guard_name' => 'web',
        ]));

        $this->createdRoleName = $role->name;
        $this->creationComplete = true;
        $this->dispatch('role-created', roleId: $role->id, name: $role->name);
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->creationComplete = false;
        $this->createdRoleName = '';
        $this->name = '';
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.roles.roles-create');
    }
}
