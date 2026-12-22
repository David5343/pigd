<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\Insured;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class Membership extends Component
{
    use WithPagination;

    public $search = '';

    public $numberRows = 10;

    #[Locked]
    public ?int $managedInsuredId = null;

    public bool $showingCreateModal = false;

    public ?string $successMessage = null;

    public array $successRows = [];

    public string $successTitle = 'Titular registrado';

    public int $createModalInstance = 0;

    public function openCreateModal(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.insureds.create'), 403);

        $this->managedInsuredId = null;
        $this->successMessage = null;
        $this->successRows = [];
        $this->createModalInstance++;
        $this->showingCreateModal = true;
    }

    public function closeCreateModal(): void
    {
        $this->showingCreateModal = false;
    }

    public function openEditModal(int $insuredId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.insureds.edit'), 403);

        $this->managedInsuredId = null;
        $this->dispatch('open-membership-edit', insuredId: $insuredId)
            ->to(MembershipEdit::class);
    }

    public function openManagePanel(int $insuredId): void
    {
        $user = auth()->user();
        $abilities = [
            'socioeconomic-benefits.insureds.edit',
            'socioeconomic-benefits.insureds.photo.capture',
            'socioeconomic-benefits.insureds.signature.capture',
            'socioeconomic-benefits.insureds.families.view',
            'socioeconomic-benefits.insureds.credentials.view',
            'socioeconomic-benefits.insureds.show',
            'socioeconomic-benefits.insureds.expedient.pdf',
            'socioeconomic-benefits.insureds.deactivate',
        ];

        abort_unless($user && collect($abilities)->contains(fn (string $ability) => $user->can($ability)), 403);

        Insured::query()->findOrFail($insuredId);
        $this->managedInsuredId = $insuredId;
    }

    public function closeManagePanel(): void
    {
        $this->managedInsuredId = null;
    }

    public function openDeactivation(int $insuredId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.insureds.deactivate'), 403);

        $this->managedInsuredId = null;
        $this->successMessage = null;
        $this->successRows = [];
        $this->dispatch('open-insured-deactivation', insuredId: $insuredId)
            ->to(DeactivationForm::class);
    }

    public function openExpedient(int $insuredId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.insureds.show'), 403);

        $this->managedInsuredId = null;
        $this->dispatch('open-socioeconomic-insured-expedient', insuredId: $insuredId)
            ->to(InsuredExpedientModal::class);
    }

    public function openFamilies(int $insuredId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.insureds.families.view'), 403);

        $this->managedInsuredId = null;
        $this->dispatch('open-socioeconomic-insured-families', insuredId: $insuredId)
            ->to(InsuredFamiliesModal::class);
    }

    public function openCredentials(int $insuredId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.insureds.credentials.view'), 403);

        $this->managedInsuredId = null;
        $this->dispatch('open-socioeconomic-insured-credentials', insuredId: $insuredId)
            ->to(InsuredCredentialsModal::class);
    }

    public function openPhotoCapture(int $insuredId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.insureds.photo.capture'), 403);

        $this->managedInsuredId = null;
        $this->dispatch('open-insured-photo-capture', insuredId: $insuredId)
            ->to(InsuredPhotoCapture::class);
    }

    public function openSignatureCapture(int $insuredId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.insureds.signature.capture'), 403);

        $this->managedInsuredId = null;
        $this->dispatch('open-insured-signature-capture', insuredId: $insuredId)
            ->to(InsuredSignatureCapture::class);
    }

    public function insuredCreated(string $message): void
    {
        $this->successTitle = 'Titular registrado';
        $this->successMessage = $message;
        $this->successRows = [];
        $this->showingCreateModal = false;
        $this->resetPage();
    }

    #[\Livewire\Attributes\On('insured-updated')]
    public function insuredUpdated(string $message): void
    {
        $this->successTitle = 'Titular actualizado';
        $this->successMessage = $message;
        $this->successRows = [];
        $this->resetPage();
    }

    #[\Livewire\Attributes\On('insured-deactivated')]
    public function insuredDeactivated(string $message, array $records): void
    {
        $this->successTitle = 'Titular dado de baja';
        $this->successMessage = $message;
        $this->successRows = $records;
        $this->resetPage();
    }

    public function dismissSuccessModal(): void
    {
        $this->successMessage = null;
        $this->successRows = [];
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
        $this->managedInsuredId = null;
    }

    public function updatingNumberRows(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $terms = preg_split('/\s+/', trim($this->search), -1, PREG_SPLIT_NO_EMPTY);
        $numberRows = in_array((int) $this->numberRows, [10, 25, 50, 100], true)
            ? (int) $this->numberRows
            : 10;

        $lista = Insured::with('affiliationStatus')
            ->where(function ($query) use ($terms) {
                foreach ($terms as $term) {
                    $term = "%{$term}%";

                    $query->where(function ($q) use ($term) {
                        $q->where('last_name_1', 'like', $term)
                            ->orWhere('last_name_2', 'like', $term)
                            ->orWhere('name', 'like', $term)
                            ->orWhere('employee_number', 'like', $term)
                            ->orWhere('rfc', 'like', $term)
                            ->orWhere('curp', 'like', $term)
                            ->orWhere('file_number', 'like', $term);
                    });
                }
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($numberRows);

        $managedInsured = $this->managedInsuredId
            ? Insured::with('affiliationStatus')->find($this->managedInsuredId)
            : null;

        return view('livewire.socioeconomic-benefits.membership', [
            'lista' => $lista,
            'managedInsured' => $managedInsured,
        ]);
    }
}
