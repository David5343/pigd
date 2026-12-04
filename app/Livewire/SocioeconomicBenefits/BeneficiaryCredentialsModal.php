<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Services\SocioeconomicBenefits\BeneficiaryExpedientData;
use App\Services\SocioeconomicBenefits\BeneficiaryCredentialPdfReadiness;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class BeneficiaryCredentialsModal extends Component
{
    public bool $isOpen = false;

    #[Locked]
    public ?array $expediente = null;

    #[Locked]
    public ?int $beneficiaryId = null;

    #[Locked]
    public bool $canCreateCredential = false;

    #[Locked]
    public bool $showCreateModal = false;

    public ?string $successMessage = null;

    #[Locked]
    public ?string $credentialPdfErrorMessage = null;

    #[On('open-beneficiary-credentials')]
    public function open(int $beneficiaryId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.beneficiaries.credentials.view'), 403);

        $this->expediente = app(BeneficiaryExpedientData::class)->credencialesForId($beneficiaryId);
        $this->beneficiaryId = $beneficiaryId;
        $this->canCreateCredential = auth()->user()?->can('socioeconomic-benefits.beneficiaries.credentials.issue') ?? false;
        $this->showCreateModal = false;
        $this->successMessage = null;
        $this->credentialPdfErrorMessage = null;
        $this->isOpen = true;
    }

    public function prepareCredentialPdf(int $beneficiaryId, int $credentialId): ?string
    {
        $this->authorizeCredentialPdf();
        abort_unless($this->isOpen && $this->beneficiaryId === $beneficiaryId, 404);

        $this->credentialPdfErrorMessage = app(BeneficiaryCredentialPdfReadiness::class)
            ->errorFor($beneficiaryId, $credentialId);

        return $this->credentialPdfErrorMessage
            ? null
            : route('socioeconomic-benefits.beneficiaries.credentials.pdf', [$beneficiaryId, $credentialId]);
    }

    public function notifyCredentialPdfPopupBlocked(): void
    {
        $this->authorizeCredentialPdf();

        $this->credentialPdfErrorMessage = 'El navegador bloqueó la ventana de impresión. Permite ventanas emergentes e inténtalo nuevamente.';
    }

    public function dismissCredentialPdfError(): void
    {
        $this->credentialPdfErrorMessage = null;
    }

    public function openCreateCredential(): void
    {
        $this->authorizeCredentialCreation();
        abort_unless($this->isOpen && $this->beneficiaryId, 404);

        $this->successMessage = null;
        $this->showCreateModal = true;
        $this->dispatch('open-beneficiary-credential-create-form', beneficiaryId: $this->beneficiaryId)
            ->to(BeneficiaryCredentialCreateForm::class);
    }

    public function handleEscape(): void
    {
        if ($this->credentialPdfErrorMessage) {
            $this->dismissCredentialPdfError();

            return;
        }

        if ($this->showCreateModal) {
            $this->dispatch('close-beneficiary-credential-create-form')
                ->to(BeneficiaryCredentialCreateForm::class);
            $this->showCreateModal = false;

            return;
        }

        $this->close();
    }

    #[On('beneficiary-credential-created')]
    public function credentialCreated(int $beneficiaryId, string $message): void
    {
        if (! $this->isOpen || $this->beneficiaryId !== $beneficiaryId) {
            return;
        }

        $this->expediente = app(BeneficiaryExpedientData::class)->credencialesForId($beneficiaryId);
        $this->successMessage = $message;
        $this->showCreateModal = false;
    }

    #[On('beneficiary-credential-create-closed')]
    public function credentialCreateClosed(): void
    {
        $this->showCreateModal = false;
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->expediente = null;
        $this->beneficiaryId = null;
        $this->canCreateCredential = false;
        $this->showCreateModal = false;
        $this->successMessage = null;
        $this->credentialPdfErrorMessage = null;
    }

    private function authorizeCredentialPdf(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.beneficiaries.credentials.pdf'), 403);
    }

    private function authorizeCredentialCreation(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.beneficiaries.credentials.issue'), 403);
    }

    public function render()
    {
        return view('livewire.socioeconomic-benefits.beneficiary-credentials-modal');
    }
}
