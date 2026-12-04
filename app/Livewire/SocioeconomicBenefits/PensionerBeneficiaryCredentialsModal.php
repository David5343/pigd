<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Services\SocioeconomicBenefits\PensionerBeneficiaryCredentialHistory;
use App\Services\SocioeconomicBenefits\PensionerBeneficiaryCredentialPdfReadiness;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class PensionerBeneficiaryCredentialsModal extends Component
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

    #[On('open-pensioner-beneficiary-credentials')]
    public function open(int $beneficiaryId): void
    {
        $this->authorizeHistoryAccess();

        $this->expediente = app(PensionerBeneficiaryCredentialHistory::class)->forId($beneficiaryId);
        $this->beneficiaryId = $beneficiaryId;
        $this->canCreateCredential = auth()->user()?->can('socioeconomic-benefits.pensioner-beneficiaries.credentials.issue') ?? false;
        $this->showCreateModal = false;
        $this->successMessage = null;
        $this->credentialPdfErrorMessage = null;
        $this->isOpen = true;
    }

    public function prepareCredentialPdf(int $beneficiaryId, int $credentialId): ?string
    {
        $this->authorizeCredentialPdf();
        abort_unless($this->isOpen && $this->beneficiaryId === $beneficiaryId, 404);

        $this->credentialPdfErrorMessage = app(PensionerBeneficiaryCredentialPdfReadiness::class)
            ->errorFor($beneficiaryId, $credentialId);

        return $this->credentialPdfErrorMessage
            ? null
            : route('socioeconomic-benefits.pensioner-beneficiaries.credentials.pdf', [$beneficiaryId, $credentialId]);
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
        $this->authorizeCredentialIssue();
        abort_unless($this->isOpen && $this->beneficiaryId, 404);

        $this->successMessage = null;
        $this->showCreateModal = true;
        $this->dispatch('open-pensioner-beneficiary-credential-create-form', beneficiaryId: $this->beneficiaryId)
            ->to(PensionerBeneficiaryCredentialCreateForm::class);
    }

    public function handleEscape(): void
    {
        if ($this->credentialPdfErrorMessage) {
            $this->dismissCredentialPdfError();
            return;
        }

        if ($this->showCreateModal) {
            $this->dispatch('close-pensioner-beneficiary-credential-create-form')
                ->to(PensionerBeneficiaryCredentialCreateForm::class);
            $this->showCreateModal = false;
            return;
        }

        $this->close();
    }

    #[On('pensioner-beneficiary-credential-created')]
    public function credentialCreated(int $beneficiaryId, string $message): void
    {
        if (! $this->isOpen || $this->beneficiaryId !== $beneficiaryId) {
            return;
        }

        $this->authorizeHistoryAccess();
        $this->expediente = app(PensionerBeneficiaryCredentialHistory::class)->forId($beneficiaryId);
        $this->successMessage = $message;
        $this->showCreateModal = false;
    }

    #[On('pensioner-beneficiary-credential-create-closed')]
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
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioner-beneficiaries.credentials.pdf'), 403);
    }

    private function authorizeCredentialIssue(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioner-beneficiaries.credentials.issue'), 403);
    }

    private function authorizeHistoryAccess(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioner-beneficiaries.credentials.view'), 403);
    }

    public function render()
    {
        if ($this->isOpen) {
            $this->authorizeHistoryAccess();
        }

        return view('livewire.socioeconomic-benefits.pensioner-beneficiary-credentials-modal');
    }
}
