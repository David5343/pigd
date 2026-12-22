<?php

namespace App\Livewire\Profile;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;

class UpdateProfilePhotoForm extends Component
{
    use WithFileUploads;

    public $photo = null;

    public ?string $successMessage = null;

    public function save(): void
    {
        $this->successMessage = null;

        $this->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:1024'],
        ]);

        Auth::user()->updateProfilePhoto($this->photo);

        $this->reset('photo');
        $this->successMessage = 'La foto de perfil se actualizó correctamente.';
        $this->dispatch('refresh-navigation-menu');
        $this->dispatch(
            'profile-photo-updated',
            photoUrl: Auth::user()->fresh()->profile_photo_url,
        );
    }

    public function render()
    {
        return view('livewire.profile.update-profile-photo-form');
    }
}
