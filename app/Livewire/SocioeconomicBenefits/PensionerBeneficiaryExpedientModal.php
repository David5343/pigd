<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Services\SocioeconomicBenefits\PensionerBeneficiaryCredentialPdfReadiness;
use App\Services\SocioeconomicBenefits\PensionerBeneficiaryExpedientData;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class PensionerBeneficiaryExpedientModal extends Component
{
    public bool $isOpen = false;

    #[Locked]
    public bool $isPage = false;

    #[Locked]
    public ?array $expediente = null;

    #[Locked]
    public ?string $credentialPdfErrorMessage = null;

    public function mount(?int $beneficiaryId = null): void
    {
        if ($beneficiaryId !== null) {
            $this->isPage = true;
            $this->open($beneficiaryId);
        }
    }

    #[On('open-pensioner-beneficiary-expedient')]
    public function open(int $beneficiaryId): void
    {
        $this->authorizeExpedientAccess();

        $this->expediente = app(PensionerBeneficiaryExpedientData::class)->forId($beneficiaryId);
        $this->credentialPdfErrorMessage = null;
        $this->isOpen = true;
    }

    public function prepareCredentialPdf(int $beneficiaryId, int $credentialId): ?string
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioner-beneficiaries.credentials.pdf'), 403);
        abort_unless($this->isOpen && (int) ($this->expediente['id'] ?? 0) === $beneficiaryId, 404);

        $this->credentialPdfErrorMessage = app(PensionerBeneficiaryCredentialPdfReadiness::class)
            ->errorFor($beneficiaryId, $credentialId);

        return $this->credentialPdfErrorMessage
            ? null
            : route('socioeconomic-benefits.pensioner-beneficiaries.credentials.pdf', [$beneficiaryId, $credentialId]);
    }

    public function notifyCredentialPdfPopupBlocked(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioner-beneficiaries.credentials.pdf'), 403);
        $this->credentialPdfErrorMessage = 'El navegador bloqueó la ventana de impresión. Permite ventanas emergentes e inténtalo nuevamente.';
    }

    public function dismissCredentialPdfError(): void
    {
        $this->credentialPdfErrorMessage = null;
    }

    public function handleEscape(): void
    {
        if ($this->credentialPdfErrorMessage) {
            $this->dismissCredentialPdfError();

            return;
        }

        $this->close();
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->expediente = null;
        $this->credentialPdfErrorMessage = null;
    }

    private function authorizeExpedientAccess(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioner-beneficiaries.show'), 403);
    }

    public function render()
    {
        if ($this->isOpen) {
            $this->authorizeExpedientAccess();
        }

        $view = view('livewire.socioeconomic-benefits.pensioner-beneficiary-expedient-modal');

        return $this->isPage
            ? $view->title('Abrir expediente electrónico | PIGD')->layout('layouts.app')
            : $view;
    }
}
