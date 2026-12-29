<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\PensionerBeneficiary;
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

class PensionerBeneficiaryPhotoCapture extends Component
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

    #[On('open-pensioner-beneficiary-photo-capture')]
    public function open(int $beneficiaryId): void
    {
        $this->authorizePhotoAccess();

        $beneficiary = PensionerBeneficiary::query()
            ->whereNull('deleted_at')
            ->findOrFail($beneficiaryId);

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
        $this->resetValidation();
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

        $stage = 'localización del familiar de pensionado';
        $reference = (string) Str::uuid();

        try {
            $beneficiary = PensionerBeneficiary::query()
                ->whereNull('deleted_at')
                ->findOrFail($this->familiar['id']);

            $fileNumber = trim((string) $beneficiary->file_number);
            if (preg_match('/^[A-Za-z0-9_-]{1,15}$/', $fileNumber) !== 1) {
                $this->uploadError = 'El familiar necesita un folio válido para guardar la fotografía.';

                return;
            }

            if (PensionerBeneficiary::query()
                ->where('file_number', $fileNumber)
                ->where('id', '!=', $beneficiary->id)
                ->exists()) {
                $this->uploadError = 'El folio está asignado a otro familiar de pensionado. No se guardó la fotografía.';

                return;
            }

            $stage = 'escritura en NAS';
            app(NasMediaStorage::class)->storePensionerBeneficiaryPhotoAndPersist(
                $this->photo,
                $beneficiary,
                function (string $fileName) use ($beneficiary, $fileNumber, &$stage): void {
                    $stage = 'actualización de base de datos';
                    DB::transaction(function () use ($beneficiary, $fileNumber, $fileName): void {
                        $lockedBeneficiary = PensionerBeneficiary::query()
                            ->whereNull('deleted_at')
                            ->lockForUpdate()
                            ->findOrFail($beneficiary->id);
                        if (trim((string) $lockedBeneficiary->file_number) !== $fileNumber) {
                            throw new \RuntimeException('El folio del familiar cambió durante la captura.');
                        }
                        if (PensionerBeneficiary::query()
                            ->where('file_number', $fileNumber)
                            ->where('id', '!=', $lockedBeneficiary->id)
                            ->exists()) {
                            throw new \RuntimeException('El folio está asignado a otro familiar de pensionado.');
                        }

                        $lockedBeneficiary->photo = $fileName;
                        $lockedBeneficiary->modified_by = auth()->user()->email;
                        $lockedBeneficiary->save();
                    }, 3);
                }
            );

            $this->photo = null;
            $this->successMessage = 'La fotografía del familiar de pensionado se guardó correctamente.';
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::error('Error al guardar fotografía de familiar de pensionado.', [
                'reference' => $reference,
                'stage' => $stage,
                'pensioner_beneficiary_id' => $this->familiar['id'] ?? null,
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
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioner-beneficiaries.photo.capture'), 403);
    }

    public function render()
    {
        if ($this->isOpen) {
            $this->authorizePhotoAccess();
        }

        $view = view('livewire.socioeconomic-benefits.pensioner-beneficiary-photo-capture');

        return $this->isPage
            ? $view->title('Tomar fotografía | PIGD')->layout('layouts.app')
            : $view;
    }
}
