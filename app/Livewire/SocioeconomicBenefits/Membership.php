<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\Insured;
use Livewire\Component;
use Livewire\WithPagination;

class Membership extends Component
{
    use WithPagination;

    public $search = '';

    public $numberRows = 10;

    public bool $showingCreateModal = false;

    public ?string $successMessage = null;

    public array $successRows = [];

    public string $successTitle = 'Titular registrado';

    public int $createModalInstance = 0;

    public function openCreateModal(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.insureds.create'), 403);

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

        $this->dispatch('open-membership-edit', insuredId: $insuredId)
            ->to(MembershipEdit::class);
    }

    public function openDeactivation(int $insuredId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.insureds.deactivate'), 403);

        $this->successMessage = null;
        $this->successRows = [];
        $this->dispatch('open-insured-deactivation', insuredId: $insuredId)
            ->to(DeactivationForm::class);
    }

    public function openExpedient(int $insuredId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.insureds.show'), 403);

        $this->dispatch('open-socioeconomic-insured-expedient', insuredId: $insuredId)
            ->to(InsuredExpedientModal::class);
    }

    public function openFamilies(int $insuredId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.insureds.families.view'), 403);

        $this->dispatch('open-socioeconomic-insured-families', insuredId: $insuredId)
            ->to(InsuredFamiliesModal::class);
    }

    public function openCredentials(int $insuredId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.insureds.credentials.view'), 403);

        $this->dispatch('open-socioeconomic-insured-credentials', insuredId: $insuredId)
            ->to(InsuredCredentialsModal::class);
    }

    public function openPhotoCapture(int $insuredId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.insureds.photo.capture'), 403);

        $this->dispatch('open-insured-photo-capture', insuredId: $insuredId)
            ->to(InsuredPhotoCapture::class);
    }

    public function openSignatureCapture(int $insuredId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.insureds.signature.capture'), 403);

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

    #[\Livewire\Attributes\On('insured-updated-cross-tab')]
    #[\Livewire\Attributes\On('insured-deactivated-cross-tab')]
    #[\Livewire\Attributes\On('insured-photo-updated-cross-tab')]
    #[\Livewire\Attributes\On('insured-signature-updated-cross-tab')]
    #[\Livewire\Attributes\On('insured-credential-created-cross-tab')]
    #[\Livewire\Attributes\On('insured-created-cross-tab')]
    public function refreshAfterCrossTabUpdate(string $message): void
    {
        $this->successMessage = $message;
        $this->successRows = [];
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
            $searchLabel = 'folio, número de empleado o identificador';
        }

        $terms = $searchLength >= 3 && $searchMode === 'name'
            ? preg_split('/\s+/', $normalizedSearch, -1, PREG_SPLIT_NO_EMPTY)
            : [];
        $shouldFilter = $searchLength >= 3;
        $searchHint = match (true) {
            $searchLength === 0 => 'Busca por nombre, folio, número de empleado, RFC o CURP.',
            $searchLength < 3 => 'Escribe al menos 3 caracteres para iniciar la búsqueda.',
            default => 'Búsqueda detectada: '.$searchLabel.'.',
        };

        $numberRows = in_array((int) $this->numberRows, [10, 25, 50, 100], true)
            ? (int) $this->numberRows
            : 10;

        $lista = Insured::with('affiliationStatus')
            ->when($shouldFilter, function ($query) use ($searchMode, $normalizedSearch, $terms) {
                if ($searchMode === 'curp' || $searchMode === 'rfc') {
                    $query->where($searchMode, 'like', $normalizedSearch.'%');

                    return;
                }

                if ($searchMode === 'identifier') {
                    $query->where(function ($q) use ($normalizedSearch) {
                        $q->where('file_number', 'like', $normalizedSearch.'%')
                            ->orWhere('employee_number', 'like', $normalizedSearch.'%')
                            ->orWhere('rfc', 'like', $normalizedSearch.'%')
                            ->orWhere('curp', 'like', $normalizedSearch.'%');
                    });

                    return;
                }

                foreach ($terms as $term) {
                    $query->where(function ($q) use ($term) {
                        $containsTerm = '%'.$term.'%';

                        $q->where('last_name_1', 'like', $containsTerm)
                            ->orWhere('last_name_2', 'like', $containsTerm)
                            ->orWhere('name', 'like', $containsTerm);
                    });
                }
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($numberRows);

        return view('livewire.socioeconomic-benefits.membership', [
            'lista' => $lista,
            'searchHint' => $searchHint,
        ]);
    }
}
