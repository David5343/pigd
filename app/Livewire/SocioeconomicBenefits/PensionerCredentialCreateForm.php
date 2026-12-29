<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\CredentialPensioner;
use App\Models\SocioeconomicBenefits\Pensioner;
use App\Services\SocioeconomicBenefits\NasMediaStorage;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

class PensionerCredentialCreateForm extends Component
{
    public bool $isOpen = false;

    #[Locked]
    public bool $isPage = false;

    #[Locked]
    public ?int $pensionerId = null;

    #[Locked]
    public ?array $pensioner = null;

    #[Locked]
    public array $eligibilityIssues = [];

    #[Locked]
    public string $issuedDate = '';

    public string $expiresAt = '';

    public ?string $saveError = null;

    public ?string $successMessage = null;

    public function mount(?int $pensionerId = null): void
    {
        if ($pensionerId !== null) {
            $this->isPage = true;
            $this->open($pensionerId);
        }
    }

    #[On('open-pensioner-credential-create-form')]
    public function open(int $pensionerId): void
    {
        $this->authorizeCredentialIssue();

        $this->pensionerId = $pensionerId;
        $this->loadPensionerState();
        $this->expiresAt = '';
        $this->saveError = null;
        $this->resetValidation();
        $this->isOpen = true;
    }

    #[On('close-pensioner-credential-create-form')]
    public function close(): void
    {
        $wasOpen = $this->isOpen;
        $this->isOpen = false;
        if (! $this->isPage) {
            $this->pensionerId = null;
        }
        $this->pensioner = null;
        $this->eligibilityIssues = [];
        $this->issuedDate = '';
        $this->expiresAt = '';
        $this->saveError = null;
        $this->resetValidation();

        if ($wasOpen) {
            $this->dispatch('pensioner-credential-create-closed')
                ->to(PensionerCredentialsModal::class);
        }
    }

    public function createCredential(): void
    {
        $this->authorizeCredentialIssue();
        abort_unless($this->isOpen && $this->pensionerId, 404);
        $this->saveError = null;

        $validated = $this->validate([
            'expiresAt' => ['required', 'date_format:Y-m-d', 'after:today'],
        ], [
            'expiresAt.required' => 'Selecciona la fecha de vigencia.',
            'expiresAt.date_format' => 'La fecha de vigencia no es válida.',
            'expiresAt.after' => 'La fecha de vigencia debe ser posterior al día de hoy.',
        ], [
            'expiresAt' => 'fecha de vigencia',
        ]);

        try {
            $pensionerId = $this->pensionerId;

            $credential = DB::transaction(function () use ($pensionerId, $validated): CredentialPensioner {
                $pensioner = Pensioner::query()
                    ->whereNull('deleted_at')
                    ->lockForUpdate()
                    ->findOrFail($pensionerId);

                CredentialPensioner::query()
                    ->where('pensioner_id', $pensioner->id)
                    ->where('credential_status', 'VIGENTE')
                    ->whereDate('expires_at', '<=', Carbon::today()->toDateString())
                    ->update(['credential_status' => 'VENCIDA']);

                $issues = $this->credentialEligibilityIssues($pensioner);

                if ($issues !== []) {
                    $this->eligibilityIssues = $issues;

                    throw ValidationException::withMessages([
                        'eligibility' => 'No se puede generar la credencial. Revisa los requisitos pendientes.',
                    ]);
                }

                $credential = new CredentialPensioner;
                $credential->pensioner_id = $pensioner->id;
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

            $this->dispatch(
                'pensioner-credential-created',
                pensionerId: $pensionerId,
                message: 'La credencial se registró correctamente con vigencia hasta '
                    .Carbon::parse($credential->expires_at)->format('d/m/Y').'.'
            )->to(PensionerCredentialsModal::class);
            if ($this->isPage) {
                $this->successMessage = 'La credencial se registró correctamente.';
                $this->dispatch('pensioner-credential-created-cross-tab', message: $this->successMessage);
            }
            $this->close();
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (QueryException $exception) {
            Log::error('Error al registrar credencial de pensionado.', [
                'exception' => $exception::class,
                'sql_state' => $exception->errorInfo[0] ?? null,
            ]);
            $this->saveError = 'No se pudo registrar la credencial. Intenta nuevamente.';
        } catch (Throwable $exception) {
            Log::error('Error inesperado al registrar credencial de pensionado.', [
                'exception' => $exception::class,
            ]);
            $this->saveError = 'Ocurrió un error al registrar la credencial. Intenta nuevamente.';
        }
    }

    private function loadPensionerState(): void
    {
        $pensioner = Pensioner::query()
            ->whereNull('deleted_at')
            ->findOrFail($this->pensionerId);

        $this->pensioner = [
            'id' => $pensioner->id,
            'name' => collect([$pensioner->last_name_1, $pensioner->last_name_2, $pensioner->name])
                ->filter(fn ($part) => filled($part))
                ->implode(' '),
            'noi_number' => $pensioner->noi_number,
            'status' => $pensioner->status,
            'credential_dependency' => CredentialPensioner::CREDENTIAL_DEPENDENCY,
        ];
        $this->issuedDate = now()->toDateString();
        $this->eligibilityIssues = $this->credentialEligibilityIssues($pensioner);
    }

    private function credentialEligibilityIssues(Pensioner $pensioner): array
    {
        $issues = [];

        if ($pensioner->status !== 'Activo') {
            $issues[] = 'El pensionado debe tener estatus Activo.';
        }

        foreach ([
            'Falta el número de pensión (NOI).' => $pensioner->noi_number,
            'Falta el RFC del pensionado.' => $pensioner->rfc,
            'Falta la CURP del pensionado.' => $pensioner->curp,
            'Falta el nombre del pensionado.' => $pensioner->name,
        ] as $message => $value) {
            if (blank($value)) {
                $issues[] = $message;
            }
        }

        if (blank($pensioner->last_name_1) && blank($pensioner->last_name_2)) {
            $issues[] = 'Debe existir al menos uno de los apellidos del pensionado.';
        }

        $mediaStorage = app(NasMediaStorage::class);

        if (! $mediaStorage->pensionerPhotoPath($pensioner)) {
            $issues[] = 'No se encontró la fotografía del pensionado en la carpeta compartida.';
        }

        if (! $mediaStorage->pensionerSignaturePath($pensioner)) {
            $issues[] = 'No se encontró la firma del pensionado en la carpeta compartida.';
        }

        if (
            $pensioner->id
            && CredentialPensioner::query()
                ->where('pensioner_id', $pensioner->id)
                ->where('credential_status', 'VIGENTE')
                ->whereDate('expires_at', '>', Carbon::today()->toDateString())
                ->exists()
        ) {
            $issues[] = 'El pensionado ya cuenta con una credencial vigente.';
        }

        return $issues;
    }

    private function authorizeCredentialIssue(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioners.credentials.issue'), 403);
    }

    public function render()
    {
        if ($this->isOpen) {
            $this->authorizeCredentialIssue();
        }

        $view = view('livewire.socioeconomic-benefits.pensioner-credential-create-form');

        return $this->isPage
            ? $view->title('Nueva credencial | PIGD')->layout('layouts.app')
            : $view;
    }
}
