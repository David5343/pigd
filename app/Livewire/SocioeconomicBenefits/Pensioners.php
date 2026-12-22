<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\Pensioner;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class Pensioners extends Component
{
    use WithPagination;

    public string $search = '';

    public int $numberRows = 10;

    #[Locked]
    public ?int $managedPensionerId = null;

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

        $this->managedPensionerId = null;
        $this->dispatch('open-pensioner-edit-form', pensionerId: $pensionerId)
            ->to(PensionerEditForm::class);
    }

    public function openManagePanel(int $pensionerId): void
    {
        $user = auth()->user();
        $abilities = [
            'socioeconomic-benefits.pensioners.edit',
            'socioeconomic-benefits.pensioners.photo.capture',
            'socioeconomic-benefits.pensioners.signature.capture',
            'socioeconomic-benefits.pensioners.families.view',
            'socioeconomic-benefits.pensioners.credentials.view',
            'socioeconomic-benefits.pensioners.show',
            'socioeconomic-benefits.pensioners.expedient.pdf',
            'socioeconomic-benefits.pensioners.deactivate',
        ];

        abort_unless($user && collect($abilities)->contains(fn (string $ability) => $user->can($ability)), 403);

        Pensioner::query()->whereNull('deleted_at')->findOrFail($pensionerId);
        $this->managedPensionerId = $pensionerId;
    }

    public function closeManagePanel(): void
    {
        $this->managedPensionerId = null;
    }

    public function openDeactivationModal(int $pensionerId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioners.deactivate'), 403);

        $this->managedPensionerId = null;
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

        $this->managedPensionerId = null;
        $this->dispatch('open-pensioner-families', pensionerId: $pensionerId)
            ->to(PensionerFamiliesModal::class);
    }

    public function openExpedient(int $pensionerId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioners.show'), 403);

        $this->managedPensionerId = null;
        $this->dispatch('open-pensioner-expedient', pensionerId: $pensionerId)
            ->to(PensionerExpedientModal::class);
    }

    public function openCredentials(int $pensionerId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioners.credentials.view'), 403);

        $this->managedPensionerId = null;
        $this->dispatch('open-pensioner-credentials', pensionerId: $pensionerId)
            ->to(PensionerCredentialsModal::class);
    }

    public function openPhotoCapture(int $pensionerId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioners.photo.capture'), 403);

        $this->managedPensionerId = null;
        $this->dispatch('open-pensioner-photo-capture', pensionerId: $pensionerId)
            ->to(PensionerPhotoCapture::class);
    }

    public function openSignatureCapture(int $pensionerId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioners.signature.capture'), 403);

        $this->managedPensionerId = null;
        $this->dispatch('open-pensioner-signature-capture', pensionerId: $pensionerId)
            ->to(PensionerSignatureCapture::class);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
        $this->managedPensionerId = null;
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

        $lista = Pensioner::query()
            ->with('pensionType')
            ->whereNull('deleted_at')
            ->where(function ($query) use ($terms) {
                foreach ($terms as $term) {
                    $term = "%{$term}%";

                    $query->where(function ($q) use ($term) {
                        $q->where('noi_number', 'like', $term)
                            ->orWhere('last_name_1', 'like', $term)
                            ->orWhere('last_name_2', 'like', $term)
                            ->orWhere('name', 'like', $term)
                            ->orWhere('rfc', 'like', $term)
                            ->orWhere('curp', 'like', $term)
                            ->orWhereHas('pensionType', fn ($typeQuery) => $typeQuery->where('name', 'like', $term));
                    });
                }
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($numberRows);

        $managedPensioner = $this->managedPensionerId
            ? Pensioner::with('pensionType')->whereNull('deleted_at')->find($this->managedPensionerId)
            : null;

        return view('livewire.socioeconomic-benefits.pensioners', [
            'lista' => $lista,
            'managedPensioner' => $managedPensioner,
        ]);
    }
}
