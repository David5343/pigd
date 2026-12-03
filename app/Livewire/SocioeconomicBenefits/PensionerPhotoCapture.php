<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\Pensioner;
use App\Services\SocioeconomicBenefits\NasMediaStorage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

class PensionerPhotoCapture extends Component
{
    use WithFileUploads;

    public bool $isOpen = false;

    #[Locked]
    public ?array $pensioner = null;

    public $photo;

    public ?string $currentPhotoUrl = null;

    public ?string $successMessage = null;

    public ?string $uploadError = null;

    #[On('open-pensioner-photo-capture')]
    public function open(int $pensionerId): void
    {
        $this->authorizePhotoAccess();

        $record = Pensioner::query()
            ->whereNull('deleted_at')
            ->findOrFail($pensionerId);

        $this->pensioner = [
            'id' => $record->id,
            'noi_number' => $record->noi_number,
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
        abort_unless($this->isOpen && $this->pensioner, 404);

        $this->resetErrorBag('photo');
        $this->uploadError = null;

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

        try {
            $pensioner = Pensioner::query()
                ->whereNull('deleted_at')
                ->findOrFail($this->pensioner['id']);
            $fileName = app(NasMediaStorage::class)->storePensionerPhoto($this->photo, $pensioner);

            DB::transaction(function () use ($pensioner, $fileName): void {
                $lockedPensioner = Pensioner::query()
                    ->whereNull('deleted_at')
                    ->lockForUpdate()
                    ->findOrFail($pensioner->id);
                $lockedPensioner->photo = $fileName;
                $lockedPensioner->modified_by = auth()->user()->email;
                $lockedPensioner->save();
            }, 3);

            $this->photo = null;
            $this->currentPhotoUrl = route('socioeconomic-benefits.pensioners.photo', $pensioner->id);
            $this->successMessage = 'La fotografía del pensionado se guardó correctamente.';
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::error('Error al guardar fotografía de pensionado.', [
                'exception' => $exception::class,
            ]);
            $this->uploadError = 'No se pudo guardar la fotografía. Intenta nuevamente.';
        }
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->pensioner = null;
        $this->photo = null;
        $this->currentPhotoUrl = null;
        $this->successMessage = null;
        $this->uploadError = null;
        $this->resetValidation();
    }

    private function authorizePhotoAccess(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioners.photo.capture'), 403);
    }

    private function photoUrl(Pensioner $pensioner): string
    {
        return app(NasMediaStorage::class)->pensionerPhotoPath($pensioner)
            ? route('socioeconomic-benefits.pensioners.photo', $pensioner->id)
            : asset('images/icono_no_imagen.png');
    }

    public function render()
    {
        if ($this->isOpen) {
            $this->authorizePhotoAccess();
        }

        return view('livewire.socioeconomic-benefits.pensioner-photo-capture');
    }
}
