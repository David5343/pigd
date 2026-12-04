<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Services\SocioeconomicBenefits\PensionerBeneficiaryExpedientData;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class PensionerBeneficiaryExpedientModal extends Component
{
    public bool $isOpen = false;

    #[Locked]
    public ?array $expediente = null;

    #[On('open-pensioner-beneficiary-expedient')]
    public function open(int $beneficiaryId): void
    {
        $this->authorizeExpedientAccess();

        $this->expediente = app(PensionerBeneficiaryExpedientData::class)->forId($beneficiaryId);
        $this->isOpen = true;
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->expediente = null;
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

        return view('livewire.socioeconomic-benefits.pensioner-beneficiary-expedient-modal');
    }
}
