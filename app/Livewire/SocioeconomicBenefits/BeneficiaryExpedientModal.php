<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Services\SocioeconomicBenefits\BeneficiaryCredentialPdfReadiness;
use App\Services\SocioeconomicBenefits\BeneficiaryExpedientData;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class BeneficiaryExpedientModal extends Component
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

    #[On('open-socioeconomic-beneficiary-expedient')]
    public function open(int $beneficiaryId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.beneficiaries.show'), 403);

        $this->expediente = app(BeneficiaryExpedientData::class)->forId($beneficiaryId);
        $this->expediente['titularExpedienteRouteName'] = 'socioeconomic-benefits.insureds.show';
        $this->credentialPdfErrorMessage = null;
        $this->isOpen = true;
    }

    public function prepareCredentialPdf(int $beneficiaryId, int $credentialId): ?string
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.beneficiaries.credentials.pdf'), 403);
        abort_unless($this->isOpen && (int) ($this->expediente['id'] ?? 0) === $beneficiaryId, 404);

        $this->credentialPdfErrorMessage = app(BeneficiaryCredentialPdfReadiness::class)
            ->errorFor($beneficiaryId, $credentialId);

        return $this->credentialPdfErrorMessage
            ? null
            : route('socioeconomic-benefits.beneficiaries.credentials.pdf', [$beneficiaryId, $credentialId]);
    }

    public function notifyCredentialPdfPopupBlocked(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.beneficiaries.credentials.pdf'), 403);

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

    public function render()
    {
        $view = view('livewire.socioeconomic-benefits.beneficiary-expedient-modal');

        return $this->isPage
            ? $view->title('Abrir expediente electrónico | PIGD')->layout('layouts.app')
            : $view;
    }
}
