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

class PensionerSignatureCapture extends Component
{
    use WithFileUploads;

    public bool $isOpen = false;

    #[Locked]
    public ?array $pensioner = null;

    public $signatureImage;

    public bool $hasLegacySignature = false;

    public ?string $successMessage = null;

    public ?string $captureError = null;

    public ?string $uploadError = null;

    #[On('open-pensioner-signature-capture')]
    public function open(int $pensionerId): void
    {
        $this->authorizeSignatureAccess();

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
        $this->hasLegacySignature = filled($record->signature)
            && app(NasMediaStorage::class)->pensionerSignaturePath($record) === null;
        $this->signatureImage = null;
        $this->successMessage = null;
        $this->captureError = null;
        $this->uploadError = null;
        $this->isOpen = true;
    }

    public function saveSignature(): void
    {
        $this->authorizeSignatureAccess();
        abort_unless($this->isOpen && $this->pensioner, 404);

        $this->resetErrorBag('signatureImage');
        $this->uploadError = null;

        $this->validate([
            'signatureImage' => ['required', 'image', 'mimes:png', 'max:4096'],
        ], [
            'signatureImage.required' => 'Captura la firma antes de guardarla.',
            'signatureImage.image' => 'El archivo de firma no es una imagen válida.',
            'signatureImage.mimes' => 'La firma debe recibirse en formato PNG.',
            'signatureImage.max' => 'La firma no debe superar los 4 MB.',
        ], [
            'signatureImage' => 'firma',
        ]);

        try {
            $pensioner = Pensioner::query()
                ->whereNull('deleted_at')
                ->findOrFail($this->pensioner['id']);
            $fileName = app(NasMediaStorage::class)->storePensionerSignature($this->signatureImage, $pensioner);

            DB::transaction(function () use ($pensioner, $fileName): void {
                $lockedPensioner = Pensioner::query()
                    ->whereNull('deleted_at')
                    ->lockForUpdate()
                    ->findOrFail($pensioner->id);
                $lockedPensioner->signature = $fileName;
                $lockedPensioner->modified_by = auth()->user()->email;
                $lockedPensioner->save();
            }, 3);

            $this->signatureImage = null;
            $this->hasLegacySignature = false;
            $this->successMessage = 'La firma del pensionado se guardó correctamente.';
            $this->captureError = null;
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::error('Error al guardar firma de pensionado: '.$exception->getMessage());
            $this->uploadError = 'No se pudo guardar la firma. Intenta nuevamente.';
        }
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->pensioner = null;
        $this->signatureImage = null;
        $this->hasLegacySignature = false;
        $this->successMessage = null;
        $this->captureError = null;
        $this->uploadError = null;
    }

    private function authorizeSignatureAccess(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioners.signature.capture'), 403);
    }

    public function render()
    {
        if ($this->isOpen) {
            $this->authorizeSignatureAccess();
        }

        return view('livewire.socioeconomic-benefits.pensioner-signature-capture');
    }
}
