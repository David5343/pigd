<?php

namespace App\Livewire\Users;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class UsersCreate extends Component
{
    public $roles = [];

    #[Validate('required|string|max:50')]
    public $name = '';

    #[Validate('required|string|email|max:50|unique:users')]
    public $email = '';

    #[Validate('required|string|min:8|max:9')]
    public $password = '';

    #[Validate('required')]
    public $role = '';

    public bool $showModal = false;

    public bool $creationComplete = false;

    public string $createdUserEmail = '';

    public function mount(bool $initiallyOpen = false): void
    {
        $this->roles = Role::query()->orderBy('name')->pluck('name')->toArray();

        if ($initiallyOpen) {
            $this->openModal();
        }
    }

    #[On('open-user-create')]
    public function openModal(): void
    {
        $this->reset('name', 'email', 'password', 'role', 'createdUserEmail', 'creationComplete');
        $this->resetValidation();
        $this->roles = Role::query()->orderBy('name')->pluck('name')->toArray();
        $this->showModal = true;
    }

    public function guardar(): void
    {
        $this->validate();

        $user = DB::transaction(function () {
            $user = new User();
            $user->name = trim($this->name);
            $user->email = trim($this->email);
            $user->password = Hash::make(trim($this->password));
            $user->save();

            $user->assignRole($this->role);

            return $user;
        });

        $this->createdUserEmail = $user->email;
        $this->creationComplete = true;
        $this->dispatch('user-created', userId: $user->id);
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->reset('name', 'email', 'password', 'role', 'createdUserEmail', 'creationComplete');
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.users.users-create');
    }
}
