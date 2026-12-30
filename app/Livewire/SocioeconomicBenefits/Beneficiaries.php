<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\Beneficiary;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class Beneficiaries extends Component
{
    use WithPagination;

    public $search = '';

    public $numberRows = 10;

    public ?string $successMessage = null;

    public string $successTitle = 'Familiar registrado';

    public function openCreateModal(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.beneficiaries.create'), 403);

        $this->successMessage = null;
        $this->dispatch('open-beneficiary-create-form')
            ->to(BeneficiaryCreateForm::class);
    }

    public function openEditModal(int $beneficiaryId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.beneficiaries.edit'), 403);

        $this->successMessage = null;
        $this->dispatch('open-beneficiary-edit-form', beneficiaryId: $beneficiaryId)
            ->to(BeneficiaryEditForm::class);
    }

    #[On('beneficiary-updated-cross-tab')]
    #[On('beneficiary-deactivated-cross-tab')]
    #[On('beneficiary-photo-updated-cross-tab')]
    #[On('beneficiary-credential-created-cross-tab')]
    public function refreshAfterCrossTabUpdate(string $message): void
    {
        $this->successTitle = 'Familiar actualizado';
        $this->successMessage = $message;
        $this->resetPage();
    }

    public function openDeactivation(int $beneficiaryId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.beneficiaries.deactivate'), 403);

        $this->successMessage = null;
        $this->dispatch('open-beneficiary-deactivation', beneficiaryId: $beneficiaryId)
            ->to(BeneficiaryDeactivationForm::class);
    }

    public function openPhotoCapture(int $beneficiaryId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.beneficiaries.photo.capture'), 403);

        $this->dispatch('open-beneficiary-photo-capture', beneficiaryId: $beneficiaryId)
            ->to(BeneficiaryPhotoCapture::class);
    }

    public function openCredentials(int $beneficiaryId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.beneficiaries.credentials.view'), 403);

        $this->dispatch('open-beneficiary-credentials', beneficiaryId: $beneficiaryId)
            ->to(BeneficiaryCredentialsModal::class);
    }

    public function openExpedient(int $beneficiaryId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.beneficiaries.show'), 403);

        $this->dispatch('open-socioeconomic-beneficiary-expedient', beneficiaryId: $beneficiaryId)
            ->to(BeneficiaryExpedientModal::class);
    }

    #[On('beneficiary-created')]
    #[On('beneficiary-created-cross-tab')]
    public function beneficiaryCreated(string $message): void
    {
        $this->successTitle = 'Familiar registrado';
        $this->successMessage = $message;
        $this->search = '';
        $this->resetPage();
    }

    #[On('beneficiary-updated')]
    public function beneficiaryUpdated(string $message): void
    {
        $this->successTitle = 'Familiar actualizado';
        $this->successMessage = $message;
        $this->resetPage();
    }

    #[On('beneficiary-deactivated')]
    public function beneficiaryDeactivated(string $message): void
    {
        $this->successTitle = 'Familiar dado de baja';
        $this->successMessage = $message;
        $this->resetPage();
    }

    public function dismissSuccessModal(): void
    {
        $this->successMessage = null;
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingNumberRows(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $search = trim((string) $this->search);
        $searchLength = mb_strlen($search);
        $normalizedSearch = mb_strtoupper($search);
        $searchMode = 'name';
        $searchLabel = 'nombre';

        if (preg_match('/^[A-Z][AEIOUX][A-Z]{2}\d{6}[HM][A-Z]{2}[B-DF-HJ-NP-TV-Z]{3}[A-Z0-9]\d$/', $normalizedSearch)) {
            $searchMode = 'curp';
            $searchLabel = 'CURP';
        } elseif (preg_match('/^[A-ZÑ&]{3,4}\d{6}[A-Z0-9]{3}$/', $normalizedSearch)) {
            $searchMode = 'rfc';
            $searchLabel = 'RFC';
        } elseif (preg_match('/^(?=.*\d)[A-Z0-9-]+$/', $normalizedSearch)) {
            $searchMode = 'identifier';
            $searchLabel = 'folio o identificador';
        }

        $terms = $searchLength >= 3 && $searchMode === 'name'
            ? preg_split('/\s+/', $normalizedSearch, -1, PREG_SPLIT_NO_EMPTY)
            : [];
        $shouldFilter = $searchLength >= 3;
        $searchHint = match (true) {
            $searchLength === 0 => 'Busca por nombre, folio, RFC o CURP.',
            $searchLength < 3 => 'Escribe al menos 3 caracteres para iniciar la búsqueda.',
            default => 'Búsqueda detectada: '.$searchLabel.'.',
        };

        $numberRows = in_array((int) $this->numberRows, [10, 25, 50, 100], true)
            ? (int) $this->numberRows
            : 10;

        $query = Beneficiary::query();

        if ($shouldFilter) {
            if ($searchMode === 'curp' || $searchMode === 'rfc') {
                $query->where($searchMode, 'like', $normalizedSearch.'%');
            } elseif ($searchMode === 'identifier') {
                $query->where(function ($q) use ($normalizedSearch) {
                    $q->where('file_number', 'like', $normalizedSearch.'%')
                        ->orWhere('rfc', 'like', $normalizedSearch.'%')
                        ->orWhere('curp', 'like', $normalizedSearch.'%');
                });
            } else {
                foreach ($terms as $term) {
                    $query->where(function ($q) use ($term) {
                        $containsTerm = '%'.$term.'%';

                        $q->where('name', 'like', $containsTerm)
                            ->orWhere('last_name_1', 'like', $containsTerm)
                            ->orWhere('last_name_2', 'like', $containsTerm);
                    });
                }
            }
        }

        $lista = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($numberRows);

        return view('livewire.socioeconomic-benefits.beneficiaries', [
            'lista' => $lista,
            'searchHint' => $searchHint,
        ]);
    }
}
