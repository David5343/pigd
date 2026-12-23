<?php

namespace App\Livewire\Users;

use App\Models\User;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class UsersStatus extends Component
{
    #[Locked]
    public ?int $userId = null;

    public string $userName = '';

    public bool $isDisabled = false;

    public bool $showModal = false;

    public bool $statusChanged = false;

    public string $resultMessage = '';

    #[On('open-user-status')]
    public function openModal(int $userId): void
    {
        $user = User::withTrashed()->findOrFail($userId);

        $this->userId = $user->id;
        $this->userName = $user->name;
        $this->isDisabled = $user->trashed();
        $this->statusChanged = false;
        $this->resultMessage = '';
        $this->showModal = true;
    }

    public function confirmStatusChange(): void
    {
        abort_unless($this->userId !== null, 404);

        $user = User::withTrashed()->findOrFail($this->userId);

        if ($user->trashed()) {
            $user->restore();
            $this->resultMessage = 'El usuario quedó habilitado nuevamente.';
        } else {
            $user->delete();
            $this->resultMessage = 'El usuario fue deshabilitado.';
        }

        $this->statusChanged = true;
        $this->isDisabled = $user->trashed();
        $this->dispatch('user-status-updated');
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->reset('userId', 'userName', 'isDisabled', 'statusChanged', 'resultMessage');
    }

    public function render()
    {
        return view('livewire.users.users-status');
    }
}
