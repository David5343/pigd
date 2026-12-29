<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\Insured;
use App\Services\SocioeconomicBenefits\NasMediaStorage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

class InsuredPhotoCapture extends Component
{
    use WithFileUploads;

    public bool $isOpen = false;

    #[Locked]
    public bool $isPage = false;

    #[Locked]
    public ?array $titular = null;

    public $photo;

    public ?string $successMessage = null;

    public ?string $uploadError = null;

    public function mount(?int $insuredId = null): void
    {
        if ($insuredId !== null) {
            $this->isPage = true;
            $this->open($insuredId);
        }
    }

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
        $this->photo = null;
        $this->successMessage = null;
        $this->uploadError = null;
        $this->isOpen = true;
    }

    public function savePhoto(): void
    {
        $this->authorizePhotoAccess();
        abort_unless($this->isOpen && $this->titular, 404);

        $this->resetErrorBag('photo');
        $this->uploadError = null;

        $stage = 'validación';
        $reference = (string) Str::uuid();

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
            $stage = 'localización del titular';
            $titular = Insured::findOrFail($titularId);
            $stage = 'escritura en NAS';
            app(NasMediaStorage::class)->storeInsuredPhotoAndPersist(
                $this->photo,
                $titular,
                function (string $fileName) use ($titular, &$stage): void {
                    $stage = 'actualización de base de datos';
                    DB::transaction(function () use ($titular, $fileName): void {
                        $lockedTitular = Insured::query()->lockForUpdate()->findOrFail($titular->id);
                        $lockedTitular->photo = $fileName;
                        $lockedTitular->modified_by = auth()->user()->email;
                        $lockedTitular->save();
                    }, 3);
                }
            );

            $this->photo = null;
            $this->successMessage = 'La fotografía del titular se guardó correctamente.';
            if ($this->isPage) {
                $this->dispatch('insured-photo-updated-cross-tab', message: $this->successMessage);
            }
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::error('Error al guardar fotografía de titular.', [
                'reference' => $reference,
                'stage' => $stage,
                'insured_id' => $this->titular['id'] ?? null,
                'exception' => $exception,
            ]);
            $this->uploadError = "No se pudo guardar la fotografía durante {$stage}. "
                ."Referencia de soporte: {$reference}.";
        }
    }

    public function close(): void
    {
        if ($this->isPage) {
            return;
        }

        $this->isOpen = false;
        $this->titular = null;
        $this->photo = null;
        $this->successMessage = null;
        $this->uploadError = null;
    }

    private function authorizePhotoAccess(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.insureds.photo.capture'), 403);
    }

    public function render()
    {
        $view = view('livewire.socioeconomic-benefits.insured-photo-capture');

        return $this->isPage
            ? $view->title('Tomar fotografía | PIGD')->layout('layouts.app')
            : $view;
    }
}
