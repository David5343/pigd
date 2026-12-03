<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Services\SocioeconomicBenefits\PensionerExpedientData;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class PensionerCredentialsModal extends Component
{
    public bool $isOpen = false;

    #[Locked]
    public ?array $expediente = null;

    #[On('open-pensioner-credentials')]
    public function open(int $pensionerId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioners.credentials.view'), 403);

        $this->expediente = app(PensionerExpedientData::class)->credencialesForId($pensionerId);
        $this->isOpen = true;
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->expediente = null;
    }

    public function render()
    {
        return view('livewire.socioeconomic-benefits.pensioner-credentials-modal');
    }
}
