<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\Insured;
use App\Services\SocioeconomicBenefits\NasMediaStorage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

class InsuredPhotoCapture extends Component
{
    use WithFileUploads;

    public bool $isOpen = false;

    public ?array $titular = null;

    public $photo;

    public ?string $currentPhotoUrl = null;

    public ?string $successMessage = null;

    public ?string $uploadError = null;

    #[On('open-insured-photo-capture')]
    public function open(int $insuredId): void
    {
        $this->authorizePhotoAccess();

        $record = Insured::findOrFail($insuredId);

        $this->titular = [
            'id' => $record->id,
            'file_number' => $record->file_number,
            'name' => collect([$record->last_name_1, $record->last_name_2, $record->name])
                ->filter(fn ($part) => filled($part))
                ->implode(' '),
        ];
        $this->currentPhotoUrl = $this->photoUrl($record);
        $this->photo = null;
        $this->successMessage = null;
        $this->uploadError = null;
        $this->isOpen = true;
    }

    public function savePhoto(): void
    {
        $this->authorizePhotoAccess();
        $this->resetErrorBag('photo');
        $this->uploadError = null;

        try {
            $this->validate([
                'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            ], [
                'photo.required' => 'Selecciona o captura una fotografía antes de guardarla.',
                'photo.image' => 'El archivo debe ser una imagen válida.',
                'photo.mimes' => 'La fotografía debe estar en formato JPG, PNG o WebP.',
                'photo.max' => 'La fotografía no debe superar los 5 MB.',
            ], [
                'photo' => 'fotografía',
            ]);

            $titularId = $this->titular['id'] ?? null;
            $titular = Insured::findOrFail($titularId);
            $fileName = app(NasMediaStorage::class)->storeInsuredPhoto($this->photo, $titular);

            DB::transaction(function () use ($titular, $fileName): void {
                $lockedTitular = Insured::query()->lockForUpdate()->findOrFail($titular->id);
                $lockedTitular->photo = $fileName;
                $lockedTitular->modified_by = auth()->user()->email;
                $lockedTitular->save();
            }, 3);

            $this->photo = null;
            $this->currentPhotoUrl = route('socioeconomic_benefits.insured-photo', $titular->id);
            $this->successMessage = 'La fotografía del titular se guardó correctamente.';
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::error('Error al guardar fotografía de titular: '.$exception->getMessage());
            $this->uploadError = 'No se pudo guardar la fotografía. Intenta nuevamente.';
        }
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->titular = null;
        $this->photo = null;
        $this->currentPhotoUrl = null;
        $this->successMessage = null;
        $this->uploadError = null;
    }

    private function authorizePhotoAccess(): void
    {
        abort_unless(auth()->user()?->hasAnyRole([
            'JefaturaCoordinacion',
            'PrestacionesSocioEconomicas',
            'JefaturaPrestaciones',
            'SuperAdmin',
        ]), 403);
    }

    private function photoUrl(Insured $titular): string
    {
        return app(NasMediaStorage::class)->insuredPhotoPath($titular)
            ? route('socioeconomic_benefits.insured-photo', $titular->id)
            : asset('images/icono_no_imagen.png');
    }

    public function render()
    {
        return view('livewire.socioeconomic-benefits.insured-photo-capture');
    }
}
