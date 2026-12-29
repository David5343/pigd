<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\Beneficiary;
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

class BeneficiaryPhotoCapture extends Component
{
    use WithFileUploads;

    public bool $isOpen = false;

    #[Locked]
    public bool $isPage = false;

    #[Locked]
    public ?array $familiar = null;

    public $photo;

    public ?string $successMessage = null;

    public ?string $uploadError = null;

    public function mount(?int $beneficiaryId = null): void
    {
        if ($beneficiaryId !== null) {
            $this->isPage = true;
            $this->open($beneficiaryId);
        }
    }

    #[On('open-beneficiary-photo-capture')]
    public function open(int $beneficiaryId): void
    {
        $this->authorizePhotoAccess();

        $beneficiary = Beneficiary::findOrFail($beneficiaryId);

        $this->familiar = [
            'id' => $beneficiary->id,
            'file_number' => $beneficiary->file_number,
            'name' => collect([$beneficiary->last_name_1, $beneficiary->last_name_2, $beneficiary->name])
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
        abort_unless($this->isOpen && $this->familiar, 404);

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

        $stage = 'localización del familiar';
        $reference = (string) Str::uuid();

        try {
            $beneficiary = Beneficiary::findOrFail($this->familiar['id']);
            $stage = 'escritura en NAS';
            app(NasMediaStorage::class)->storeBeneficiaryPhotoAndPersist(
                $this->photo,
                $beneficiary,
                function (string $fileName) use ($beneficiary, &$stage): void {
                    $stage = 'actualización de base de datos';
                    DB::transaction(function () use ($beneficiary, $fileName): void {
                        $lockedBeneficiary = Beneficiary::query()->lockForUpdate()->findOrFail($beneficiary->id);
                        $lockedBeneficiary->photo = $fileName;
                        $lockedBeneficiary->modified_by = auth()->user()->email;
                        $lockedBeneficiary->save();
                    }, 3);
                }
            );

            $this->photo = null;
            $this->successMessage = 'La fotografía del familiar se guardó correctamente.';
            if ($this->isPage) {
                $this->dispatch('beneficiary-photo-updated-cross-tab', message: $this->successMessage);
            }
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::error('Error al guardar fotografía de familiar.', [
                'reference' => $reference,
                'stage' => $stage,
                'beneficiary_id' => $this->familiar['id'] ?? null,
                'exception' => $exception,
            ]);
            $this->uploadError = "No se pudo guardar la fotografía durante {$stage}. "
                ."Referencia de soporte: {$reference}.";
        }
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->familiar = null;
        $this->photo = null;
        $this->successMessage = null;
        $this->uploadError = null;
        $this->resetValidation();
    }

    private function authorizePhotoAccess(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.beneficiaries.photo.capture'), 403);
    }

    public function render()
    {
        $view = view('livewire.socioeconomic-benefits.beneficiary-photo-capture');

        return $this->isPage
            ? $view->title('Tomar fotografía | PIGD')->layout('layouts.app')
            : $view;
    }
}
