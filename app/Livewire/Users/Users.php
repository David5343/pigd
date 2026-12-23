<?php

namespace App\Livewire\Users;

use App\Models\User;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class Users extends Component
{
    use WithPagination;
    public $search = '';
    public $numberRows = 10;

    #[On('create_token')]
    public function crearToken($id): void
    {
        $user = User::find($id);
        if ($user?->api_token === null) {
            //tokens por default no caducan
            //Creando nuevo token
            $token = $user->createToken($user->email);
            $api_token = $token->plainTextToken;
            $user->api_token = $api_token;
            $user->modified_by = auth()->user()->email;
            $user->save();

        } elseif ($user !== null) {
            //Eliminando token existente
            $user->tokens()->where('name', $user->email)->delete();
            //Creando nuevo token
            $token = $user->createToken($user->email);
            $api_token = $token->plainTextToken;
            $user->api_token = $api_token;
            $user->modified_by = auth()->user()->email;
            $user->save();
        }
    }
    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingNumberRows(): void
    {
        $this->resetPage();
    }

    public function updatedNumberRows(): void
    {
        if (! in_array((int) $this->numberRows, [10, 25, 50, 100], true)) {
            $this->numberRows = 10;
        }
    }

    #[On('user-created')]
    public function userCreated(): void
    {
        $this->resetPage();
    }

    public function openEditModal(int $userId): void
    {
        $this->dispatch('open-user-edit', userId: $userId);
    }

    #[On('user-updated')]
    public function userUpdated(): void
    {
        $this->resetPage();
    }

    public function openStatusModal(int $userId): void
    {
        $this->dispatch('open-user-status', userId: $userId);
    }

    #[On('user-status-updated')]
    public function userStatusUpdated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $numberRows = in_array((int) $this->numberRows, [10, 25, 50, 100], true)
            ? (int) $this->numberRows
            : 10;

        $users = User::query()
            ->with('roles')
            ->withTrashed()
            ->where(function ($query) {
                $query->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('email', 'like', '%'.$this->search.'%');
            })
            ->orderBy('name')
            ->paginate($numberRows);

        return view('livewire.users.users', ['users' => $users]);
    }
}
