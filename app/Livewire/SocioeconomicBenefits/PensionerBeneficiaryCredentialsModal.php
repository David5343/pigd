<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Services\SocioeconomicBenefits\PensionerBeneficiaryCredentialHistory;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class PensionerBeneficiaryCredentialsModal extends Component
{
    public bool $isOpen = false;

    #[Locked]
    public ?array $expediente = null;

    #[On('open-pensioner-beneficiary-credentials')]
    public function open(int $beneficiaryId): void
    {
        $this->authorizeHistoryAccess();

        $this->expediente = app(PensionerBeneficiaryCredentialHistory::class)->forId($beneficiaryId);
        $this->isOpen = true;
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->expediente = null;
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
