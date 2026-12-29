<?php

namespace App\Livewire;

use Livewire\Component;

class Slider extends Component
{
    public $images = [];

    public function mount(): void
    {
        $files = glob(public_path('images/sliders/*')) ?: [];

        $files = array_filter($files, function ($file) {
            return is_file($file)
                && strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'webp';
        });

        natsort($files);

        $this->images = array_values(array_map(
            fn ($file) => asset('images/sliders/' . basename($file)),
            $files
        ));
    }

    public function render()
    {
        return view('livewire.slider');
    }
}
