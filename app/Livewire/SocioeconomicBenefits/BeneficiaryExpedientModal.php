<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Services\SocioeconomicBenefits\BeneficiaryExpedientData;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class BeneficiaryExpedientModal extends Component
{
    private const VIEW_ROLES = [
        'JefaturaCoordinacion',
        'PrestacionesSocioEconomicas',
        'JefaturaPrestaciones',
        'SuperAdmin',
    ];

    public bool $isOpen = false;

    #[Locked]
    public ?array $expediente = null;

    #[On('open-socioeconomic-beneficiary-expedient')]
    public function open(int $beneficiaryId): void
    {
        abort_unless(auth()->user()?->hasAnyRole(self::VIEW_ROLES), 403);

        $this->expediente = app(BeneficiaryExpedientData::class)->forId($beneficiaryId);
        $this->expediente['titularExpedienteRouteName'] = 'membership.show';
        $this->isOpen = true;
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->expediente = null;
    }

    public function render()
    {
        return view('livewire.socioeconomic-benefits.beneficiary-expedient-modal');
    }
}
