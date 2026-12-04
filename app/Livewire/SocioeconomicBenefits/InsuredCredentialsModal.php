<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Services\SocioeconomicBenefits\InsuredExpedientData;
use App\Services\SocioeconomicBenefits\InsuredCredentialPdfReadiness;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class InsuredCredentialsModal extends Component
{
    public bool $isOpen = false;

    #[Locked]
    public ?array $expediente = null;

    #[Locked]
    public ?int $insuredId = null;

    #[Locked]
    public bool $canCreateCredential = false;

    #[Locked]
    public bool $showCreateCredentialModal = false;

    public ?string $successMessage = null;

    #[Locked]
    public ?string $credentialPdfErrorMessage = null;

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
        $this->successMessage = null;
        $this->credentialPdfErrorMessage = null;
    }

    private function authorizeCredentialIssue(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.insureds.credentials.issue'), 403);
    }

    public function render()
    {
        return view('livewire.socioeconomic-benefits.insured-credentials-modal');
    }
}
