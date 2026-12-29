<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Services\SocioeconomicBenefits\InsuredExpedientData;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class InsuredFamiliesModal extends Component
{
    public bool $isOpen = false;

    #[Locked]
    public bool $isPage = false;

    public ?array $expediente = null;

    public function mount(?int $insuredId = null): void
    {
        if ($insuredId !== null) {
            $this->isPage = true;
            $this->open($insuredId);
        }
    }

    #[On('open-socioeconomic-insured-families')]
    public function open(int $insuredId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.insureds.families.view'), 403);

        $this->expediente = app(InsuredExpedientData::class)->familiaresForId($insuredId);
        $this->isOpen = true;
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->expediente = null;
    }

    public function render()
    {
        $view = view('livewire.socioeconomic-benefits.insured-families-modal');

        return $this->isPage
            ? $view->title('Ver familiares vinculados | PIGD')->layout('layouts.app')
            : $view;
    }
}
