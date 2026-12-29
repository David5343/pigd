<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Services\SocioeconomicBenefits\InsuredExpedientData;
use App\Services\SocioeconomicBenefits\InsuredCredentialPdfReadiness;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class InsuredExpedientModal extends Component
{
    public bool $isOpen = false;

    #[Locked]
    public bool $isPage = false;

    #[Locked]
    public ?array $expediente = null;

    #[Locked]
    public ?string $credentialPdfErrorMessage = null;

    public function mount(?int $insuredId = null): void
    {
        if ($insuredId !== null) {
            $this->isPage = true;
            $this->open($insuredId);
        }
    }

    #[On('open-socioeconomic-insured-expedient')]
    public function open(int $insuredId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.insureds.show'), 403);

        $this->expediente = app(InsuredExpedientData::class)->forId($insuredId);
        $this->expediente['beneficiaryExpedientOrigin'] = 'socioeconomic';
        $this->credentialPdfErrorMessage = null;
        $this->isOpen = true;
    }

    public function prepareCredentialPdf(int $insuredId, int $credentialId): ?string
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.insureds.credentials.pdf'), 403);
        abort_unless($this->isOpen && (int) ($this->expediente['id'] ?? 0) === $insuredId, 404);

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
        $view = view('livewire.socioeconomic-benefits.insured-expedient-modal');

        return $this->isPage
            ? $view->title('Abrir expediente electrónico | PIGD')->layout('layouts.app')
            : $view;
    }
}
