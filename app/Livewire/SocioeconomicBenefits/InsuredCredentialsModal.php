<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\CredentialInsured;
use App\Services\SocioeconomicBenefits\InsuredCredentialPdfReadiness;
use App\Services\SocioeconomicBenefits\InsuredExpedientData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

class InsuredCredentialsModal extends Component
{
    public bool $isOpen = false;

    #[Locked]
    public bool $isPage = false;

    #[Locked]
    public ?array $expediente = null;

    #[Locked]
    public ?int $insuredId = null;

    #[Locked]
    public ?int $credentialIdPendingExpiry = null;

    #[Locked]
    public bool $canCreateCredential = false;

    #[Locked]
    public bool $showCreateCredentialModal = false;

    public ?string $successMessage = null;

    #[Locked]
    public ?string $credentialPdfErrorMessage = null;

    public function mount(?int $insuredId = null): void
    {
        if ($insuredId !== null) {
            $this->isPage = true;
            $this->open($insuredId);
        }
    }

    #[On('open-socioeconomic-insured-credentials')]
    public function open(int $insuredId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.insureds.credentials.view'), 403);

        $this->expediente = app(InsuredExpedientData::class)->credencialesForId($insuredId);
        $this->insuredId = $insuredId;
        $this->canCreateCredential = auth()->user()?->can('socioeconomic-benefits.insureds.credentials.issue') ?? false;
        $this->showCreateCredentialModal = false;
        $this->successMessage = null;
        $this->credentialPdfErrorMessage = null;
        $this->credentialIdPendingExpiry = null;
        $this->isOpen = true;
    }

    public function prepareCredentialPdf(int $insuredId, int $credentialId): ?string
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.insureds.credentials.pdf'), 403);
        abort_unless($this->isOpen && $this->insuredId === $insuredId, 404);

        $this->credentialPdfErrorMessage = app(InsuredCredentialPdfReadiness::class)
            ->errorFor($insuredId, $credentialId);

        return $this->credentialPdfErrorMessage
            ? null
            : route('socioeconomic-benefits.insureds.credentials.pdf', [$insuredId, $credentialId]);
    }

    public function notifyCredentialPdfPopupBlocked(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.insureds.credentials.pdf'), 403);

        $this->credentialPdfErrorMessage = 'El navegador bloqueó la ventana de impresión. Permite ventanas emergentes e inténtalo nuevamente.';
    }

    public function dismissCredentialPdfError(): void
    {
        $this->credentialPdfErrorMessage = null;
    }

    public function requestCredentialExpiry(int $credentialId): void
    {
        $this->authorizeCredentialExpiry();
        abort_unless($this->isOpen && $this->insuredId, 404);

        $credential = CredentialInsured::query()
            ->where('insured_id', $this->insuredId)
            ->findOrFail($credentialId);

        abort_unless(mb_strtoupper(trim((string) $credential->credential_status)) === 'VIGENTE', 422);

        $this->credentialIdPendingExpiry = $credentialId;
    }

    public function cancelCredentialExpiry(): void
    {
        $this->credentialIdPendingExpiry = null;
    }

    public function confirmCredentialExpiry(): void
    {
        $credentialId = $this->credentialIdPendingExpiry;
        abort_unless($credentialId, 404);

        $this->credentialIdPendingExpiry = null;
        $this->expireCredential($credentialId);
    }

    public function expireCredential(int $credentialId): void
    {
        $this->authorizeCredentialExpiry();
        abort_unless($this->isOpen && $this->insuredId, 404);

        try {
            $credentialNumber = DB::transaction(function () use ($credentialId): string {
                $credential = CredentialInsured::query()
                    ->where('insured_id', $this->insuredId)
                    ->lockForUpdate()
                    ->findOrFail($credentialId);

                if (mb_strtoupper(trim((string) $credential->credential_status)) !== 'VIGENTE') {
                    abort(422, 'Solo se pueden vencer credenciales con estatus VIGENTE.');
                }

                $credential->credential_status = 'VENCIDA';
                $credential->expires_at = now()->startOfDay();
                $credential->modified_by = auth()->user()?->email;
                $credential->save();

                return (string) $credential->id;
            }, 3);

            $this->expediente = app(InsuredExpedientData::class)
                ->credencialesForId($this->insuredId);
            $this->successMessage = "La credencial {$credentialNumber} se venció correctamente.";
        } catch (Throwable $exception) {
            Log::error('Error al vencer una credencial de titular desde el historial.', [
                'insured_id' => $this->insuredId,
                'credential_id' => $credentialId,
                'exception' => $exception::class,
            ]);

            $this->successMessage = 'No se pudo vencer la credencial. Verifica el estatus e inténtalo nuevamente.';
        }
    }

    public function openCreateCredential(): void
    {
        $this->authorizeCredentialIssue();
        abort_unless($this->isOpen && $this->insuredId, 404);

        $this->successMessage = null;
        $this->showCreateCredentialModal = true;
        $this->dispatch('open-insured-credential-create-form', insuredId: $this->insuredId)
            ->to(InsuredCredentialCreateForm::class);
    }

    public function handleEscape(): void
    {
        if ($this->credentialIdPendingExpiry) {
            $this->cancelCredentialExpiry();

            return;
        }

        if ($this->credentialPdfErrorMessage) {
            $this->dismissCredentialPdfError();

            return;
        }

        if ($this->showCreateCredentialModal) {
            $this->dispatch('close-insured-credential-create-form')
                ->to(InsuredCredentialCreateForm::class);
            $this->showCreateCredentialModal = false;

            return;
        }

        $this->close();
    }

    #[On('credential-created')]
    public function credentialCreated(int $insuredId, string $message): void
    {
        if (! $this->isOpen || $this->insuredId !== $insuredId) {
            return;
        }

        $this->expediente = app(InsuredExpedientData::class)->credencialesForId($insuredId);
        $this->successMessage = $message;
        $this->showCreateCredentialModal = false;
    }

    #[On('credential-create-closed')]
    public function credentialCreateClosed(): void
    {
        $this->showCreateCredentialModal = false;
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->expediente = null;
        $this->insuredId = null;
        $this->canCreateCredential = false;
        $this->showCreateCredentialModal = false;
        $this->credentialIdPendingExpiry = null;
        $this->successMessage = null;
        $this->credentialPdfErrorMessage = null;
    }

    private function authorizeCredentialIssue(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.insureds.credentials.issue'), 403);
    }

    private function authorizeCredentialExpiry(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.insureds.credentials.expire'), 403);
    }

    public function render()
    {
        $view = view('livewire.socioeconomic-benefits.insured-credentials-modal');

        return $this->isPage
            ? $view->title('Ver historial de credenciales | PIGD')->layout('layouts.app')
            : $view;
    }
}
