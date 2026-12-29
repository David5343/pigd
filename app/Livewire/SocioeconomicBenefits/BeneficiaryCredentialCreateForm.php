<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\Beneficiary;
use App\Models\SocioeconomicBenefits\CredentialBeneficiary;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

class BeneficiaryCredentialCreateForm extends Component
{
    public bool $isOpen = false;

    #[Locked]
    public bool $isPage = false;

    #[Locked]
    public ?int $beneficiaryId = null;

    #[Locked]
    public ?array $familiar = null;

    #[Locked]
    public array $eligibilityIssues = [];

    #[Locked]
    public string $issuedDate = '';

    public string $expiresAt = '';

    public ?string $saveError = null;

    public ?string $successMessage = null;

    public function mount(?int $beneficiaryId = null): void
    {
        if ($beneficiaryId !== null) {
            $this->isPage = true;
            $this->open($beneficiaryId);
        }
    }

    #[On('open-beneficiary-credential-create-form')]
    public function open(int $beneficiaryId): void
    {
        $this->authorizeCredentialCreation();
        $this->successMessage = null;

        $beneficiary = Beneficiary::findOrFail($beneficiaryId);
        $this->beneficiaryId = $beneficiary->id;
        $this->familiar = [
            'name' => collect([$beneficiary->last_name_1, $beneficiary->last_name_2, $beneficiary->name])
                ->filter(fn ($part) => filled($part))
                ->implode(' '),
            'file_number' => $beneficiary->file_number,
            'affiliate_status' => $beneficiary->affiliate_status,
        ];
        $this->eligibilityIssues = $this->credentialEligibilityIssues($beneficiary);
        $this->issuedDate = now()->toDateString();
        $this->expiresAt = '';
        $this->saveError = null;
        $this->resetValidation();
        $this->isOpen = true;
    }

    #[On('close-beneficiary-credential-create-form')]
    public function close(): void
    {
        $wasOpen = $this->isOpen;
        $this->isOpen = false;
        if (! $this->isPage) {
            $this->beneficiaryId = null;
        }
        $this->familiar = null;
        $this->eligibilityIssues = [];
        $this->issuedDate = '';
        $this->expiresAt = '';
        $this->saveError = null;
        $this->resetValidation();

        if ($wasOpen) {
            $this->dispatch('beneficiary-credential-create-closed')
                ->to(BeneficiaryCredentialsModal::class);
        }
    }

    public function createCredential(): void
    {
        $this->authorizeCredentialCreation();
        abort_unless($this->isOpen && $this->beneficiaryId, 404);
        $this->saveError = null;

        $validated = $this->validate([
            'expiresAt' => ['required', 'date_format:Y-m-d'],
        ], [
            'expiresAt.required' => 'Selecciona la fecha de vigencia.',
            'expiresAt.date_format' => 'La fecha de vigencia no es válida.',
        ], [
            'expiresAt' => 'fecha de vigencia',
        ]);

        try {
            $beneficiaryId = $this->beneficiaryId;

            $credential = DB::transaction(function () use ($beneficiaryId, $validated): CredentialBeneficiary {
                $beneficiary = Beneficiary::query()->lockForUpdate()->findOrFail($beneficiaryId);
                $issues = $this->credentialEligibilityIssues($beneficiary);

                if ($issues !== []) {
                    $this->eligibilityIssues = $issues;

                    throw ValidationException::withMessages([
                        'credential' => 'No se puede generar la credencial. Revisa los requisitos pendientes.',
                    ]);
                }

                $credential = new CredentialBeneficiary;
                $credential->issued_at = now()->toDateTimeString();
                $credential->expires_at = Carbon::createFromFormat('Y-m-d', $validated['expiresAt'])
                    ->startOfDay()
                    ->toDateTimeString();
                $credential->beneficiary_id = $beneficiary->id;
                $credential->expiration_types = 'PERSONALIZADO';
                $credential->credential_status = 'VIGENTE';
                $credential->status = 'active';
                $credential->modified_by = auth()->user()->email;
                $credential->save();

                return $credential;
            }, 3);

            $message = 'La credencial del familiar se registró correctamente con vigencia hasta '
                .Carbon::parse($credential->expires_at)->format('d/m/Y').'.';
            $this->dispatch(
                'beneficiary-credential-created',
                beneficiaryId: $beneficiaryId,
                message: $message
            )->to(BeneficiaryCredentialsModal::class);
            if ($this->isPage) {
                $this->successMessage = $message;
                $this->dispatch('beneficiary-credential-created-cross-tab', message: $message);
            }
            $this->close();
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (QueryException $exception) {
            Log::error('Error al registrar credencial de familiar.', [
                'exception' => $exception::class,
                'sql_state' => $exception->errorInfo[0] ?? null,
            ]);
            $this->saveError = 'No se pudo registrar la credencial. Intenta nuevamente.';
        } catch (Throwable $exception) {
            Log::error('Error inesperado al registrar credencial de familiar.', [
                'exception' => $exception::class,
            ]);
            $this->saveError = 'Ocurrió un error al registrar la credencial. Intenta nuevamente.';
        }
    }

    private function authorizeCredentialCreation(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.beneficiaries.credentials.issue'), 403);
    }

    private function credentialEligibilityIssues(Beneficiary $beneficiary): array
    {
        $issues = [];

        if (blank($beneficiary->curp) && ! $beneficiary->allowsCredentialWithoutCurp()) {
            $issues[] = 'La CURP es obligatoria, excepto para un recién nacido registrado como R/N con parentesco Hijo o Hija.';
        }

        if (CredentialBeneficiary::query()
            ->where('beneficiary_id', $beneficiary->id)
            ->where('credential_status', 'VIGENTE')
            ->exists()) {
            $issues[] = 'Este familiar ya cuenta con una credencial vigente.';
        }

        return $issues;
    }

    public function render()
    {
        $view = view('livewire.socioeconomic-benefits.beneficiary-credential-create-form');

        return $this->isPage
            ? $view->title('Nueva credencial | PIGD')->layout('layouts.app')
            : $view;
    }
}
