<?php

namespace App\Livewire\Profile;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;

class UpdateProfilePhotoForm extends Component
{
    use WithFileUploads;

    public $photo = null;

    public function save(): void
    {
        $this->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:1024'],
        ]);

        Auth::user()->updateProfilePhoto($this->photo);

        $this->reset('photo');
        $this->dispatch('refresh-navigation-menu');
        $this->dispatch('profile-photo-updated');
    }

    public function render()
    {
        return view('livewire.profile.update-profile-photo-form');
    }
}
