<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\CredentialPensioner;
use App\Services\SocioeconomicBenefits\PensionerCredentialPdfReadiness;
use App\Services\SocioeconomicBenefits\PensionerExpedientData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

class PensionerCredentialsModal extends Component
{
    public bool $isOpen = false;

    #[Locked]
    public bool $isPage = false;

    #[Locked]
    public ?array $expediente = null;

    #[Locked]
    public ?int $pensionerId = null;

    #[Locked]
    public ?int $credentialIdPendingExpiry = null;

    #[Locked]
    public bool $canCreateCredential = false;

    #[Locked]
    public bool $showCreateCredentialModal = false;

    public ?string $successMessage = null;

    public function mount(?int $pensionerId = null): void
    {
        if ($pensionerId !== null) {
            $this->isPage = true;
            $this->open($pensionerId);
        }
    }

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
        $this->credentialIdPendingExpiry = null;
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

    public function requestCredentialExpiry(int $credentialId): void
    {
        $this->authorizeCredentialExpiry();
        abort_unless($this->isOpen && $this->pensionerId, 404);

        $credential = CredentialPensioner::query()
            ->where('pensioner_id', $this->pensionerId)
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

        $this->expireCredential($credentialId);
    }

    public function expireCredential(int $credentialId): void
    {
        $this->authorizeCredentialExpiry();
        abort_unless($this->isOpen && $this->pensionerId, 404);
        abort_unless($this->credentialIdPendingExpiry === $credentialId, 403);

        $this->credentialIdPendingExpiry = null;

        try {
            $credentialNumber = DB::transaction(function () use ($credentialId): string {
                $credential = CredentialPensioner::query()
                    ->where('pensioner_id', $this->pensionerId)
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

            $this->expediente = app(PensionerExpedientData::class)
                ->credencialesForId($this->pensionerId);
            $this->successMessage = "La credencial {$credentialNumber} se venció correctamente.";
        } catch (Throwable $exception) {
            Log::error('Error al vencer una credencial de pensionado desde el historial.', [
                'pensioner_id' => $this->pensionerId,
                'credential_id' => $credentialId,
                'exception' => $exception::class,
            ]);

            $this->successMessage = 'No se pudo vencer la credencial. Verifica el estatus e inténtalo nuevamente.';
        }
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
        if ($this->credentialIdPendingExpiry) {
            $this->cancelCredentialExpiry();

            return;
        }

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
        $this->credentialIdPendingExpiry = null;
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

    private function authorizeCredentialExpiry(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioners.credentials.expire'), 403);
    }

    public function render()
    {
        $view = view('livewire.socioeconomic-benefits.pensioner-credentials-modal');

        return $this->isPage
            ? $view->title('Ver historial de credenciales | PIGD')->layout('layouts.app')
            : $view;
    }
}
