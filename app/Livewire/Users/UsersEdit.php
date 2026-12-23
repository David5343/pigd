<?php

namespace App\Livewire\Users;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class UsersEdit extends Component
{
    #[Locked]
    public ?int $userId = null;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $role = '';

    public array $roles = [];

    public bool $showModal = false;

    public bool $editComplete = false;

    public string $editedUserEmail = '';

    public function mount(?int $initialUserId = null): void
    {
        $this->loadRoles();

        if ($initialUserId !== null) {
            $this->openModal($initialUserId);
        }
    }

    #[On('open-user-edit')]
    public function openModal(int $userId): void
    {
        $user = User::withTrashed()->with('roles')->findOrFail($userId);

        $this->userId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->password = '';
        $this->role = $user->roles->first()?->name ?? '';
        $this->editedUserEmail = '';
        $this->editComplete = false;
        $this->resetValidation();
        $this->loadRoles();
        $this->showModal = true;
    }

    public function guardar(): void
    {
        abort_unless($this->userId !== null, 404);

        $user = User::withTrashed()->findOrFail($this->userId);
        $this->name = trim($this->name);
        $this->email = trim($this->email);
        $this->password = trim($this->password);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:50'],
            'email' => ['required', 'string', 'email', 'max:50', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'max:9'],
            'role' => ['required', 'string', Rule::exists('roles', 'name')],
        ]);

        DB::transaction(function () use ($user, $validated): void {
            $user->name = $validated['name'];
            $user->email = $validated['email'];

            if ($validated['password'] !== '') {
                $user->password = Hash::make($validated['password']);
            }

            $user->save();
            $user->syncRoles([$validated['role']]);
        });

        $this->editedUserEmail = $user->email;
        $this->editComplete = true;
        $this->dispatch('user-updated');
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->editComplete = false;
        $this->reset('userId', 'name', 'email', 'password', 'role', 'editedUserEmail');
        $this->resetValidation();
    }

    private function loadRoles(): void
    {
        $this->roles = Role::query()->orderBy('name')->pluck('name')->toArray();
    }

    public function render()
    {
        return view('livewire.users.users-edit');
    }
}
