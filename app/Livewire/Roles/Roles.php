<?php

namespace App\Livewire\Roles;

use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

class Roles extends Component
{
    use WithPagination;
    public $search = '';
    public $numberRows = 10;

    public function updatingSearch()
    {
        $this->resetPage();
    }
    public function updatingNumberRows()
    {
        $this->resetPage();
    }

    public function updatedNumberRows(): void
    {
        if (! in_array((int) $this->numberRows, [10, 25, 50, 100], true)) {
            $this->numberRows = 10;
        }
    }

    #[On('role-created')]
    public function roleCreated(): void
    {
        $this->resetPage();
    }

    public function openEditModal(int $roleId): void
    {
        abort_unless(auth()->user()?->can('roles.edit'), 403);

        $this->dispatch('open-role-edit', roleId: $roleId);
    }

    #[On('role-updated')]
    public function roleUpdated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        abort_unless(auth()->user()?->can('roles.index'), 403);

        $numberRows = in_array((int) $this->numberRows, [10, 25, 50, 100], true)
            ? (int) $this->numberRows
            : 10;

        $roles = Role::query()
            ->withCount('permissions')
            ->where('name', 'like', '%'.$this->search.'%')
            ->orderBy('name')
            ->paginate($numberRows);

        return view('livewire.roles.roles',['lista'=>$roles]);
    }
}
