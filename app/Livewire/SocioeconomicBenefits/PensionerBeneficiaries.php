<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\PensionerBeneficiary;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class PensionerBeneficiaries extends Component
{
    use WithPagination;

    public string $search = '';

    public int $numberRows = 10;

    #[Locked]
    public ?int $managedBeneficiaryId = null;

    public ?string $successMessage = null;

    public string $successTitle = 'Familiar de pensionado registrado';

    public function openCreateModal(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioner-beneficiaries.create'), 403);

        $this->managedBeneficiaryId = null;
        $this->successMessage = null;
        $this->dispatch('open-pensioner-beneficiary-create-form')
            ->to(PensionerBeneficiaryCreateForm::class);
    }

    #[On('pensioner-beneficiary-created')]
    #[On('pensioner-beneficiary-created-cross-tab')]
    public function beneficiaryCreated(string $message): void
    {
        $this->successTitle = 'Familiar de pensionado registrado';
        $this->successMessage = $message;
        $this->search = '';
        $this->resetPage();
    }

    public function dismissSuccessModal(): void
    {
        $this->successMessage = null;
    }

    public function openEditModal(int $beneficiaryId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioner-beneficiaries.edit'), 403);

        $this->managedBeneficiaryId = null;
        $this->successMessage = null;
        $this->dispatch('open-pensioner-beneficiary-edit-form', beneficiaryId: $beneficiaryId)
            ->to(PensionerBeneficiaryEditForm::class);
    }

    public function openManagePanel(int $beneficiaryId): void
    {
        $user = auth()->user();
        $abilities = [
            'socioeconomic-benefits.pensioner-beneficiaries.edit',
            'socioeconomic-benefits.pensioner-beneficiaries.photo.capture',
            'socioeconomic-benefits.pensioner-beneficiaries.credentials.view',
            'socioeconomic-benefits.pensioner-beneficiaries.show',
            'socioeconomic-benefits.pensioner-beneficiaries.expedient.pdf',
        ];

        abort_unless($user && collect($abilities)->contains(fn (string $ability) => $user->can($ability)), 403);

        PensionerBeneficiary::query()->whereNull('deleted_at')->findOrFail($beneficiaryId);
        $this->managedBeneficiaryId = $beneficiaryId;
    }

    public function closeManagePanel(): void
    {
        $this->managedBeneficiaryId = null;
    }

    #[On('pensioner-beneficiary-updated')]
    public function beneficiaryUpdated(string $message): void
    {
        $this->successTitle = 'Familiar de pensionado actualizado';
        $this->successMessage = $message;
        $this->managedBeneficiaryId = null;
        $this->resetPage();
    }

    public function openPhotoCapture(int $beneficiaryId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioner-beneficiaries.photo.capture'), 403);

        $this->managedBeneficiaryId = null;
        $this->dispatch('open-pensioner-beneficiary-photo-capture', beneficiaryId: $beneficiaryId)
            ->to(PensionerBeneficiaryPhotoCapture::class);
    }

    public function openCredentials(int $beneficiaryId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioner-beneficiaries.credentials.view'), 403);

        $this->managedBeneficiaryId = null;
        $this->dispatch('open-pensioner-beneficiary-credentials', beneficiaryId: $beneficiaryId)
            ->to(PensionerBeneficiaryCredentialsModal::class);
    }

    public function openExpedient(int $beneficiaryId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioner-beneficiaries.show'), 403);

        $this->managedBeneficiaryId = null;
        $this->dispatch('open-pensioner-beneficiary-expedient', beneficiaryId: $beneficiaryId)
            ->to(PensionerBeneficiaryExpedientModal::class);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
        $this->managedBeneficiaryId = null;
    }

    public function updatingNumberRows(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $terms = preg_split('/\s+/', trim($this->search), -1, PREG_SPLIT_NO_EMPTY);
        $numberRows = in_array($this->numberRows, [10, 25, 50, 100], true)
            ? $this->numberRows
            : 10;

        $query = PensionerBeneficiary::query()
            ->with(['pensioner' => fn ($query) => $query->whereNull('deleted_at')])
            ->whereNull('deleted_at');

        if ($terms !== []) {
            $query->where(function ($query) use ($terms) {
                foreach ($terms as $term) {
                    $term = "%{$term}%";

                    $query->where(function ($q) use ($term) {
                        $q->where('file_number', 'like', $term)
                            ->orWhere('name', 'like', $term)
                            ->orWhere('last_name_1', 'like', $term)
                            ->orWhere('last_name_2', 'like', $term)
                            ->orWhere('rfc', 'like', $term)
                            ->orWhere('curp', 'like', $term)
                            ->orWhere('relationship', 'like', $term)
                            ->orWhereHas('pensioner', function ($pensionerQuery) use ($term) {
                                $pensionerQuery->whereNull('deleted_at')
                                    ->where(function ($relatedQuery) use ($term) {
                                        $relatedQuery->where('noi_number', 'like', $term)
                                            ->orWhere('name', 'like', $term)
                                            ->orWhere('last_name_1', 'like', $term)
                                            ->orWhere('last_name_2', 'like', $term);
                                    });
                            });
                    });
                }
            });
        }

        $lista = $query
            ->orderBy('file_number')
            ->orderBy('id')
            ->paginate($numberRows);

        $managedBeneficiary = $this->managedBeneficiaryId
            ? PensionerBeneficiary::with(['pensioner' => fn ($query) => $query->whereNull('deleted_at')])
                ->whereNull('deleted_at')
                ->find($this->managedBeneficiaryId)
            : null;

        return view('livewire.socioeconomic-benefits.pensioner-beneficiaries', [
            'lista' => $lista,
            'managedBeneficiary' => $managedBeneficiary,
        ]);
    }
}
