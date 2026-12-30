<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\Pensioner;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class Pensioners extends Component
{
    use WithPagination;

    public string $search = '';

    public int $numberRows = 10;

    public ?string $successMessage = null;

    public function openCreateModal(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioners.create'), 403);

        $this->managedPensionerId = null;
        $this->dispatch('open-pensioner-create-modal')
            ->to(PensionerCreateForm::class);
    }

    public function openEditModal(int $pensionerId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioners.edit'), 403);

        $this->dispatch('open-pensioner-edit-form', pensionerId: $pensionerId)
            ->to(PensionerEditForm::class);
    }

    public function openDeactivationModal(int $pensionerId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioners.deactivate'), 403);

        $this->successMessage = null;
        $this->dispatch('open-pensioner-deactivation', pensionerId: $pensionerId)
            ->to(PensionerDeactivationForm::class);
    }

    #[On('pensioner-deactivated')]
    public function pensionerDeactivated(string $message): void
    {
        $this->successMessage = $message;
        $this->resetPage();
    }

    #[On('pensioner-updated-cross-tab')]
    #[On('pensioner-deactivated-cross-tab')]
    #[On('pensioner-photo-updated-cross-tab')]
    #[On('pensioner-signature-updated-cross-tab')]
    #[On('pensioner-credential-created-cross-tab')]
    #[On('pensioner-created-cross-tab')]
    public function refreshAfterCrossTabUpdate(string $message): void
    {
        $this->successMessage = $message;
        $this->resetPage();
    }

    public function dismissSuccessMessage(): void
    {
        $this->successMessage = null;
    }

    #[On('pensioner-created')]
    public function refreshAfterPensionerCreated(): void
    {
        $this->search = '';
        $this->resetPage();
    }

    #[On('pensioner-updated')]
    public function refreshAfterPensionerUpdated(): void
    {
        $this->search = '';
        $this->resetPage();
    }

    public function openFamilies(int $pensionerId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioners.families.view'), 403);

        $this->dispatch('open-pensioner-families', pensionerId: $pensionerId)
            ->to(PensionerFamiliesModal::class);
    }

    public function openExpedient(int $pensionerId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioners.show'), 403);

        $this->dispatch('open-pensioner-expedient', pensionerId: $pensionerId)
            ->to(PensionerExpedientModal::class);
    }

    public function openCredentials(int $pensionerId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioners.credentials.view'), 403);

        $this->dispatch('open-pensioner-credentials', pensionerId: $pensionerId)
            ->to(PensionerCredentialsModal::class);
    }

    public function openPhotoCapture(int $pensionerId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioners.photo.capture'), 403);

        $this->dispatch('open-pensioner-photo-capture', pensionerId: $pensionerId)
            ->to(PensionerPhotoCapture::class);
    }

    public function openSignatureCapture(int $pensionerId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioners.signature.capture'), 403);

        $this->dispatch('open-pensioner-signature-capture', pensionerId: $pensionerId)
            ->to(PensionerSignatureCapture::class);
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
        $search = trim($this->search);
        $searchLength = mb_strlen($search);
        $normalizedSearch = mb_strtoupper($search);
        $searchMode = 'name';
        $searchLabel = 'nombre o tipo de pensión';

        if (preg_match('/^[A-Z][AEIOUX][A-Z]{2}\d{6}[HM][A-Z]{2}[B-DF-HJ-NP-TV-Z]{3}[A-Z0-9]\d$/', $normalizedSearch)) {
            $searchMode = 'curp';
            $searchLabel = 'CURP';
        } elseif (preg_match('/^[A-ZÑ&]{3,4}\d{6}[A-Z0-9]{3}$/', $normalizedSearch)) {
            $searchMode = 'rfc';
            $searchLabel = 'RFC';
        } elseif (preg_match('/^(?=.*\d)[A-Z0-9-]+$/', $normalizedSearch)) {
            $searchMode = 'identifier';
            $searchLabel = 'número de pensión o folio';
        }

        $terms = $searchLength >= 3 && $searchMode === 'name'
            ? preg_split('/\s+/', $normalizedSearch, -1, PREG_SPLIT_NO_EMPTY)
            : [];
        $shouldFilter = $searchLength >= 3;
        $searchHint = match (true) {
            $searchLength === 0 => 'Busca por nombre, número de pensión, folio, RFC, CURP o tipo de pensión.',
            $searchLength < 3 => 'Escribe al menos 3 caracteres para iniciar la búsqueda.',
            default => 'Búsqueda detectada: '.$searchLabel.'.',
        };

        $numberRows = in_array($this->numberRows, [10, 25, 50, 100], true)
            ? $this->numberRows
            : 10;

        $query = Pensioner::query()
            ->with('pensionType')
            ->whereNull('deleted_at');

        if ($shouldFilter) {
            if ($searchMode === 'curp' || $searchMode === 'rfc') {
                $query->where($searchMode, 'like', $normalizedSearch.'%');
            } elseif ($searchMode === 'identifier') {
                $query->where(function ($q) use ($normalizedSearch) {
                    $q->where('noi_number', 'like', $normalizedSearch.'%')
                        ->orWhere('file_number', 'like', $normalizedSearch.'%')
                        ->orWhere('rfc', 'like', $normalizedSearch.'%')
                        ->orWhere('curp', 'like', $normalizedSearch.'%');
                });
            } else {
                foreach ($terms as $term) {
                    $query->where(function ($q) use ($term) {
                        $containsTerm = '%'.$term.'%';

                        $q->where('name', 'like', $containsTerm)
                            ->orWhere('last_name_1', 'like', $containsTerm)
                            ->orWhere('last_name_2', 'like', $containsTerm)
                            ->orWhereHas('pensionType', fn ($typeQuery) => $typeQuery->where('name', 'like', $containsTerm));
                    });
                }
            }
        }

        $lista = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($numberRows);

        return view('livewire.socioeconomic-benefits.pensioners', [
            'lista' => $lista,
            'searchHint' => $searchHint,
        ]);
    }
}
