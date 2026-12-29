<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\CredentialPensionerBeneficiary;
use App\Services\SocioeconomicBenefits\PensionerBeneficiaryCredentialHistory;
use App\Services\SocioeconomicBenefits\PensionerBeneficiaryCredentialPdfReadiness;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

class PensionerBeneficiaryCredentialsModal extends Component
{
    public bool $isOpen = false;

    #[Locked]
    public bool $isPage = false;

    #[Locked]
    public ?array $expediente = null;

    #[Locked]
    public ?int $beneficiaryId = null;

    #[Locked]
    public ?int $credentialIdPendingExpiry = null;

    #[Locked]
    public bool $canCreateCredential = false;

    #[Locked]
    public bool $showCreateModal = false;

    public ?string $successMessage = null;

    #[Locked]
    public ?string $credentialPdfErrorMessage = null;

    public function mount(?int $beneficiaryId = null): void
    {
        if ($beneficiaryId !== null) {
            $this->isPage = true;
            $this->open($beneficiaryId);
        }
    }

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
        $this->credentialIdPendingExpiry = null;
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

    public function requestCredentialExpiry(int $credentialId): void
    {
        $this->authorizeCredentialExpiry();
        abort_unless($this->isOpen && $this->beneficiaryId, 404);

        $credential = CredentialPensionerBeneficiary::query()
            ->where('beneficiary_id', $this->beneficiaryId)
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
        abort_unless($this->isOpen && $this->beneficiaryId, 404);
        abort_unless($this->credentialIdPendingExpiry === $credentialId, 403);

        $this->credentialIdPendingExpiry = null;

        try {
            $credentialNumber = DB::transaction(function () use ($credentialId): string {
                $credential = CredentialPensionerBeneficiary::query()
                    ->where('beneficiary_id', $this->beneficiaryId)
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

            $this->expediente = app(PensionerBeneficiaryCredentialHistory::class)
                ->forId($this->beneficiaryId);
            $this->successMessage = "La credencial {$credentialNumber} se venció correctamente.";
        } catch (Throwable $exception) {
            Log::error('Error al vencer una credencial de familiar de pensionado desde el historial.', [
                'beneficiary_id' => $this->beneficiaryId,
                'credential_id' => $credentialId,
                'exception' => $exception::class,
            ]);

            $this->successMessage = 'No se pudo vencer la credencial. Verifica el estatus e inténtalo nuevamente.';
        }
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
        if ($this->credentialIdPendingExpiry) {
            $this->cancelCredentialExpiry();

            return;
        }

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
        $this->credentialIdPendingExpiry = null;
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

    private function authorizeCredentialExpiry(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioner-beneficiaries.credentials.expire'), 403);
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

        $view = view('livewire.socioeconomic-benefits.pensioner-beneficiary-credentials-modal');

        return $this->isPage
            ? $view->title('Ver historial de credenciales | PIGD')->layout('layouts.app')
            : $view;
    }
}
