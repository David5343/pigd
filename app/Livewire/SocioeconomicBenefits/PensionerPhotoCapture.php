<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\Pensioner;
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

class PensionerPhotoCapture extends Component
{
    use WithFileUploads;

    public bool $isOpen = false;

    #[Locked]
    public bool $isPage = false;

    #[Locked]
    public ?array $pensioner = null;

    public $photo;

    public ?string $successMessage = null;

    public ?string $uploadError = null;

    public function mount(?int $pensionerId = null): void
    {
        if ($pensionerId !== null) {
            $this->isPage = true;
            $this->open($pensionerId);
        }
    }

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

        $stage = 'localización del pensionado';
        $reference = (string) Str::uuid();

        try {
            $pensioner = Pensioner::query()
                ->whereNull('deleted_at')
                ->findOrFail($this->pensioner['id']);
            $stage = 'escritura en NAS';
            app(NasMediaStorage::class)->storePensionerPhotoAndPersist(
                $this->photo,
                $pensioner,
                function (string $fileName) use ($pensioner, &$stage): void {
                    $stage = 'actualización de base de datos';
                    DB::transaction(function () use ($pensioner, $fileName): void {
                        $lockedPensioner = Pensioner::query()
                            ->whereNull('deleted_at')
                            ->lockForUpdate()
                            ->findOrFail($pensioner->id);
                        $lockedPensioner->photo = $fileName;
                        $lockedPensioner->modified_by = auth()->user()->email;
                        $lockedPensioner->save();
                    }, 3);
                }
            );

            $this->photo = null;
            $this->successMessage = 'La fotografía del pensionado se guardó correctamente.';
            if ($this->isPage) {
                $this->dispatch('pensioner-photo-updated-cross-tab', message: $this->successMessage);
            }
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::error('Error al guardar fotografía de pensionado.', [
                'reference' => $reference,
                'stage' => $stage,
                'pensioner_id' => $this->pensioner['id'] ?? null,
                'exception' => $exception,
            ]);
            $this->uploadError = "No se pudo guardar la fotografía durante {$stage}. "
                ."Referencia de soporte: {$reference}.";
        }
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->pensioner = null;
        $this->photo = null;
        $this->successMessage = null;
        $this->uploadError = null;
        $this->resetValidation();
    }

    private function authorizePhotoAccess(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioners.photo.capture'), 403);
    }

    public function render()
    {
        if ($this->isOpen) {
            $this->authorizePhotoAccess();
        }

        $view = view('livewire.socioeconomic-benefits.pensioner-photo-capture');

        return $this->isPage
            ? $view->title('Tomar fotografía | PIGD')->layout('layouts.app')
            : $view;
    }
}
