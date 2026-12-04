<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Services\SocioeconomicBenefits\PensionerExpedientData;
use App\Services\SocioeconomicBenefits\PensionerCredentialPdfReadiness;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class PensionerCredentialsModal extends Component
{
    public bool $isOpen = false;

    #[Locked]
    public ?array $expediente = null;

    #[Locked]
    public ?int $pensionerId = null;

    #[Locked]
    public bool $canCreateCredential = false;

    #[Locked]
    public bool $showCreateCredentialModal = false;

    public ?string $successMessage = null;

    #[Locked]
    public ?string $credentialPdfErrorMessage = null;

    #[On('open-pensioner-credentials')]
    public function open(int $pensionerId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioners.credentials.view'), 403);

        $this->expediente = app(PensionerExpedientData::class)->credencialesForId($pensionerId);
        $this->pensionerId = $pensionerId;
        $this->canCreateCredential = auth()->user()?->can('socioeconomic-benefits.pensioners.credentials.issue') ?? false;
        $this->showCreateCredentialModal = false;
        $this->successMessage = null;
        $this->credentialPdfErrorMessage = null;
        $this->isOpen = true;
    }

    public function prepareCredentialPdf(int $pensionerId, int $credentialId): ?string
    {
        $this->authorizeCredentialPdf();
        abort_unless($this->isOpen && $this->pensionerId === $pensionerId, 404);

        $this->credentialPdfErrorMessage = app(PensionerCredentialPdfReadiness::class)
            ->errorFor($pensionerId, $credentialId);

        return $this->credentialPdfErrorMessage
            ? null
            : route('socioeconomic-benefits.pensioners.credentials.pdf', [$pensionerId, $credentialId]);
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
        abort_unless($this->isOpen && $this->pensionerId, 404);

        $this->successMessage = null;
        $this->showCreateCredentialModal = true;
        $this->dispatch('open-pensioner-credential-create-form', pensionerId: $this->pensionerId)
            ->to(PensionerCredentialCreateForm::class);
    }

    public function handleEscape(): void
    {
        if ($this->credentialPdfErrorMessage) {
            $this->dismissCredentialPdfError();

            return;
        }

        if ($this->showCreateCredentialModal) {
            $this->dispatch('close-pensioner-credential-create-form')
                ->to(PensionerCredentialCreateForm::class);
            $this->showCreateCredentialModal = false;

            return;
        }

        $this->close();
    }

    #[On('pensioner-credential-created')]
    public function credentialCreated(int $pensionerId, string $message): void
    {
        if (! $this->isOpen || $this->pensionerId !== $pensionerId) {
            return;
        }

        $this->expediente = app(PensionerExpedientData::class)->credencialesForId($pensionerId);
        $this->successMessage = $message;
        $this->showCreateCredentialModal = false;
    }

    #[On('pensioner-credential-create-closed')]
    public function credentialCreateClosed(): void
    {
        $this->showCreateCredentialModal = false;
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->expediente = null;
        $this->pensionerId = null;
        $this->canCreateCredential = false;
        $this->showCreateCredentialModal = false;
        $this->successMessage = null;
        $this->credentialPdfErrorMessage = null;
    }

    private function authorizeCredentialPdf(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioners.credentials.pdf'), 403);
    }

    private function authorizeCredentialIssue(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioners.credentials.issue'), 403);
    }

    public function render()
    {
        return view('livewire.socioeconomic-benefits.pensioner-credentials-modal');
    }
}
