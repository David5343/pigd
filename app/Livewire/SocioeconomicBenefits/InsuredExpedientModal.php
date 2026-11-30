<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Services\SocioeconomicBenefits\InsuredExpedientData;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class InsuredExpedientModal extends Component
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

    #[On('open-socioeconomic-insured-expedient')]
    public function open(int $insuredId): void
    {
        abort_unless(auth()->user()?->hasAnyRole(self::VIEW_ROLES), 403);

        $this->expediente = app(InsuredExpedientData::class)->forId($insuredId);
        $this->expediente['beneficiaryExpedientOrigin'] = 'socioeconomic';
        $this->isOpen = true;
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->expediente = null;
    }

    public function render()
    {
        return view('livewire.socioeconomic-benefits.insured-expedient-modal');
    }
}
