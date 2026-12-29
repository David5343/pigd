<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Services\SocioeconomicBenefits\PensionerCredentialPdfReadiness;
use App\Services\SocioeconomicBenefits\PensionerExpedientData;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class PensionerExpedientModal extends Component
{
    public bool $isOpen = false;

    #[Locked]
    public bool $isPage = false;

    #[Locked]
    public ?array $expediente = null;

    public function mount(?int $pensionerId = null): void
    {
        if ($pensionerId !== null) {
            $this->isPage = true;
            $this->open($pensionerId);
        }
    }

    #[Locked]
    public ?string $credentialPdfErrorMessage = null;

    #[On('open-pensioner-expedient')]
    public function open(int $pensionerId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioners.show'), 403);

        $this->expediente = app(PensionerExpedientData::class)->forId($pensionerId);
        $this->credentialPdfErrorMessage = null;
        $this->isOpen = true;
    }

    public function prepareCredentialPdf(int $pensionerId, int $credentialId): ?string
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioners.credentials.pdf'), 403);
        abort_unless($this->isOpen && (int) ($this->expediente['id'] ?? 0) === $pensionerId, 404);

        $this->credentialPdfErrorMessage = app(PensionerCredentialPdfReadiness::class)
            ->errorFor($pensionerId, $credentialId);

        return $this->credentialPdfErrorMessage
            ? null
            : route('socioeconomic-benefits.pensioners.credentials.pdf', [$pensionerId, $credentialId]);
    }

    public function notifyCredentialPdfPopupBlocked(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioners.credentials.pdf'), 403);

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
        $view = view('livewire.socioeconomic-benefits.pensioner-expedient-modal');

        return $this->isPage
            ? $view->title('Abrir expediente electrónico | PIGD')->layout('layouts.app')
            : $view;
    }
}
