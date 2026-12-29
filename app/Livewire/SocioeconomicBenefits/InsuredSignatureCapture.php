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

class InsuredSignatureCapture extends Component
{
    use WithFileUploads;

    public bool $isOpen = false;

    #[Locked]
    public bool $isPage = false;

    #[Locked]
    public ?array $titular = null;

    public $signatureImage;

    public bool $hasLegacySignature = false;

    public ?string $successMessage = null;

    public ?string $captureError = null;

    public ?string $uploadError = null;

    public function mount(?int $insuredId = null): void
    {
        if ($insuredId !== null) {
            $this->isPage = true;
            $this->open($insuredId);
        }
    }

    #[On('open-insured-signature-capture')]
    public function open(int $insuredId): void
    {
        $this->authorizeSignatureAccess();

        $record = Insured::findOrFail($insuredId);

        $this->titular = [
            'id' => $record->id,
            'file_number' => $record->file_number,
            'name' => collect([$record->last_name_1, $record->last_name_2, $record->name])
                ->filter(fn ($part) => filled($part))
                ->implode(' '),
        ];
        $this->hasLegacySignature = filled($record->signature)
            && app(NasMediaStorage::class)->insuredSignaturePath($record) === null;
        $this->signatureImage = null;
        $this->successMessage = null;
        $this->captureError = null;
        $this->uploadError = null;
        $this->isOpen = true;
    }

    public function saveSignature(): void
    {
        $this->authorizeSignatureAccess();
        abort_unless($this->isOpen && $this->titular, 404);

        $this->resetErrorBag('signatureImage');
        $this->uploadError = null;

        $stage = 'validación';
        $reference = (string) Str::uuid();

        try {
            $this->validate([
                'signatureImage' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            ], [
                'signatureImage.required' => 'Captura o selecciona una imagen de firma antes de guardarla.',
                'signatureImage.image' => 'El archivo de firma no es una imagen válida.',
                'signatureImage.mimes' => 'La firma debe estar en formato PNG, JPG o WebP.',
                'signatureImage.max' => 'La firma no debe superar los 4 MB.',
            ], [
                'signatureImage' => 'firma',
            ]);

            $titularId = $this->titular['id'] ?? null;
            $stage = 'localización del titular';
            $titular = Insured::findOrFail($titularId);
            $stage = 'escritura en NAS';
            app(NasMediaStorage::class)->storeInsuredSignatureAndPersist(
                $this->signatureImage,
                $titular,
                function (string $fileName) use ($titular, &$stage): void {
                    $stage = 'actualización de base de datos';
                    DB::transaction(function () use ($titular, $fileName): void {
                        $lockedTitular = Insured::query()->lockForUpdate()->findOrFail($titular->id);
                        $lockedTitular->signature = $fileName;
                        $lockedTitular->modified_by = auth()->user()->email;
                        $lockedTitular->save();
                    }, 3);
                }
            );

            $this->signatureImage = null;
            $this->hasLegacySignature = false;
            $this->successMessage = 'La firma del titular se guardó correctamente.';
            if ($this->isPage) {
                $this->dispatch('insured-signature-updated-cross-tab', message: $this->successMessage);
            }
            $this->captureError = null;
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::error('Error al guardar firma de titular.', [
                'reference' => $reference,
                'stage' => $stage,
                'insured_id' => $this->titular['id'] ?? null,
                'exception' => $exception,
            ]);
            $this->uploadError = "No se pudo guardar la firma durante {$stage}. "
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
        $this->signatureImage = null;
        $this->hasLegacySignature = false;
        $this->successMessage = null;
        $this->captureError = null;
        $this->uploadError = null;
    }

    private function authorizeSignatureAccess(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.insureds.signature.capture'), 403);
    }

    public function render()
    {
        $view = view('livewire.socioeconomic-benefits.insured-signature-capture');

        return $this->isPage
            ? $view->title('Capturar firma | PIGD')->layout('layouts.app')
            : $view;
    }
}
