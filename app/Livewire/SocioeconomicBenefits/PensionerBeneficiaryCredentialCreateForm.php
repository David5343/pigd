<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\CredentialPensionerBeneficiary;
use App\Models\SocioeconomicBenefits\PensionerBeneficiary;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

class PensionerBeneficiaryCredentialCreateForm extends Component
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

    #[On('open-pensioner-beneficiary-credential-create-form')]
    public function open(int $beneficiaryId): void
    {
        $this->authorizeCredentialIssue();
        $this->beneficiaryId = $beneficiaryId;
        $this->loadBeneficiaryState();
        $this->expiresAt = '';
        $this->saveError = null;
        $this->successMessage = null;
        $this->resetValidation();
        $this->isOpen = true;
    }

    #[On('close-pensioner-beneficiary-credential-create-form')]
    public function close(): void
    {
        $wasOpen = $this->isOpen;
        $this->isOpen = false;
        $this->beneficiaryId = null;
        $this->familiar = null;
        $this->eligibilityIssues = [];
        $this->issuedDate = '';
        $this->expiresAt = '';
        $this->saveError = null;
        $this->successMessage = null;
        $this->resetValidation();

        if ($wasOpen && ! $this->isPage) {
            $this->dispatch('pensioner-beneficiary-credential-create-closed')
                ->to(PensionerBeneficiaryCredentialsModal::class);
        }
    }

    public function createCredential(): void
    {
        $this->authorizeCredentialIssue();
        abort_unless($this->isOpen && $this->beneficiaryId, 404);
        $this->saveError = null;

        $validated = $this->validate([
            'expiresAt' => ['required', 'date_format:Y-m-d', 'after:today'],
        ], [
            'expiresAt.required' => 'Selecciona la fecha de vigencia.',
            'expiresAt.date_format' => 'La fecha de vigencia no es válida.',
            'expiresAt.after' => 'La fecha de vigencia debe ser posterior al día de hoy.',
        ]);

        try {
            $beneficiaryId = $this->beneficiaryId;
            $credential = DB::transaction(function () use ($beneficiaryId, $validated): CredentialPensionerBeneficiary {
                $beneficiary = PensionerBeneficiary::query()
                    ->whereNull('deleted_at')
                    ->lockForUpdate()
                    ->findOrFail($beneficiaryId);

                CredentialPensionerBeneficiary::query()
                    ->where('beneficiary_id', $beneficiaryId)
                    ->where('credential_status', 'VIGENTE')
                    ->whereDate('expires_at', '<=', Carbon::today()->toDateString())
                    ->update(['credential_status' => 'VENCIDA']);

                $issues = $this->credentialEligibilityIssues($beneficiary);
                if ($issues !== []) {
                    $this->eligibilityIssues = $issues;
                    throw ValidationException::withMessages([
                        'eligibility' => 'No se puede generar la credencial. Revisa los requisitos pendientes.',
                    ]);
                }

                $credential = new CredentialPensionerBeneficiary;
                $credential->beneficiary_id = $beneficiaryId;
                $credential->issued_at = now()->toDateTimeString();
                $credential->expires_at = Carbon::createFromFormat('Y-m-d', $validated['expiresAt'])
                    ->startOfDay()
                    ->toDateTimeString();
                $credential->credential_status = 'VIGENTE';
                $credential->status = 'active';
                $credential->modified_by = auth()->user()->email;
                $credential->save();

                return $credential;
            }, 3);

            $message = 'La credencial del familiar de pensionado se registró correctamente con vigencia hasta '
                .Carbon::parse($credential->expires_at)->format('d/m/Y').'.';

            if ($this->isPage) {
                $this->successMessage = $message;
                $this->expiresAt = '';
                $this->loadBeneficiaryState();
                $this->dispatch(
                    'pensioner-beneficiary-credential-created-cross-tab',
                    beneficiaryId: $beneficiaryId,
                    message: $message
                );
            } else {
                $this->dispatch(
                    'pensioner-beneficiary-credential-created',
                    beneficiaryId: $beneficiaryId,
                    message: $message
                )->to(PensionerBeneficiaryCredentialsModal::class);
                $this->close();
            }
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (QueryException $exception) {
            Log::error('Error al registrar credencial de familiar de pensionado.', [
                'exception' => $exception::class,
                'sql_state' => $exception->errorInfo[0] ?? null,
            ]);
            $this->saveError = 'No se pudo registrar la credencial. Intenta nuevamente.';
        } catch (Throwable $exception) {
            Log::error('Error inesperado al registrar credencial de familiar de pensionado.', [
                'exception' => $exception::class,
            ]);
            $this->saveError = 'Ocurrió un error al registrar la credencial. Intenta nuevamente.';
        }
    }

    private function loadBeneficiaryState(): void
    {
        $beneficiary = PensionerBeneficiary::query()
            ->whereNull('deleted_at')
            ->findOrFail($this->beneficiaryId);

        $this->familiar = [
            'name' => collect([$beneficiary->last_name_1, $beneficiary->last_name_2, $beneficiary->name])
                ->filter(fn ($part) => filled($part))
                ->implode(' '),
            'file_number' => $beneficiary->file_number,
            'affiliate_status' => $beneficiary->affiliate_status,
            'credential_dependency' => CredentialPensionerBeneficiary::CREDENTIAL_DEPENDENCY,
        ];
        $this->issuedDate = now()->toDateString();
        $this->eligibilityIssues = $this->credentialEligibilityIssues($beneficiary);
    }

    private function credentialEligibilityIssues(PensionerBeneficiary $beneficiary): array
    {
        $issues = [];

        if ($beneficiary->affiliate_status !== 'Activo' || $beneficiary->status !== 'active') {
            $issues[] = 'El familiar debe tener estatus de afiliación Activo.';
        }

        if (blank($beneficiary->file_number) || blank($beneficiary->name)) {
            $issues[] = 'Se requiere folio de afiliación y nombre del familiar.';
        }

        if (blank($beneficiary->curp) && ! $beneficiary->allowsCredentialWithoutCurp()) {
            $issues[] = 'La CURP es obligatoria, excepto para un recién nacido registrado como R/N con parentesco Hijo o Hija.';
        }

        if (CredentialPensionerBeneficiary::query()
            ->where('beneficiary_id', $beneficiary->id)
            ->where('credential_status', 'VIGENTE')
            ->whereDate('expires_at', '>', Carbon::today()->toDateString())
            ->exists()) {
            $issues[] = 'Este familiar ya cuenta con una credencial vigente.';
        }

        return $issues;
    }

    private function authorizeCredentialIssue(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioner-beneficiaries.credentials.issue'), 403);
    }

    public function render()
    {
        if ($this->isOpen) {
            $this->authorizeCredentialIssue();
        }

        $view = view('livewire.socioeconomic-benefits.pensioner-beneficiary-credential-create-form');

        return $this->isPage
            ? $view->title('Nueva credencial | PIGD')->layout('layouts.app')
            : $view;
    }
}
