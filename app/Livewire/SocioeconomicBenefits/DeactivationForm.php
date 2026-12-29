<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Models\Catalogs\AffiliationStatus;
use App\Models\SocioeconomicBenefits\Beneficiary;
use App\Models\SocioeconomicBenefits\CredentialInsured;
use App\Models\SocioeconomicBenefits\Insured;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

class DeactivationForm extends Component
{
    private const INSURED_MOTIVES = [
        'Acta administrativa',
        'Renuncia voluntaria',
        'Defunción',
        'Pensión',
        'Desincorporación al Fideicomiso',
    ];

    public bool $isOpen = false;

    #[Locked]
    public bool $isPage = false;

    #[Locked]
    public ?int $insuredId = null;

    #[Locked]
    public string $insuredName = '';

    #[Locked]
    public string $fileNumber = '';

    public string $inactiveDate = '';

    public string $inactiveDateDependency = '';

    public string $inactiveMotive = '';

    public string $inactiveReference = '';

    public ?string $saveError = null;

    public ?string $successMessage = null;

    public array $successRows = [];

    public function mount(?int $insuredId = null): void
    {
        if ($insuredId !== null) {
            $this->isPage = true;
            $this->openForInsured($insuredId);
        }
    }

    #[On('open-insured-deactivation')]
    public function openForInsured(int $insuredId): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.insureds.deactivate'), 403);
        $this->successMessage = null;
        $this->successRows = [];

        $insured = Insured::with('affiliationStatus')->findOrFail($insuredId);
        $this->assertCanDeactivateStatus($insured->affiliationStatus?->name);

        $this->resetForm();
        $this->insuredId = $insured->id;
        $this->insuredName = $this->fullName($insured);
        $this->fileNumber = (string) $insured->file_number;
        $this->inactiveDate = today()->toDateString();
        $this->inactiveDateDependency = today()->toDateString();
        $this->isOpen = true;
    }

    public function close(): void
    {
        if ($this->isPage) {
            return;
        }

        $this->resetForm();
    }

    public function save(): void
    {
        abort_unless($this->isOpen && $this->insuredId, 404);
        abort_unless(auth()->user()?->can('socioeconomic-benefits.insureds.deactivate'), 403);

        $validated = $this->validate([
            'inactiveDate' => ['required', 'date'],
            'inactiveDateDependency' => ['required', 'date'],
            'inactiveMotive' => [
                'required',
                Rule::in(self::INSURED_MOTIVES),
            ],
            'inactiveReference' => ['nullable', 'string', 'max:250'],
        ], [
            'inactiveDate.required' => 'La fecha de baja es obligatoria.',
            'inactiveDate.date' => 'La fecha de baja no es válida.',
            'inactiveDateDependency.required' => 'La fecha de baja en la dependencia es obligatoria.',
            'inactiveDateDependency.date' => 'La fecha de baja en la dependencia no es válida.',
            'inactiveMotive.required' => 'Selecciona el motivo de baja.',
            'inactiveMotive.in' => 'El motivo de baja seleccionado no es válido.',
            'inactiveReference.max' => 'La referencia no puede exceder 250 caracteres.',
        ]);

        try {
            $result = $this->deactivateInsured($validated);
            if ($this->isPage) {
                $this->successMessage = $result['message'];
                $this->successRows = $result['records'];
                $this->dispatch('insured-deactivated-cross-tab', message: $result['message']);
            } else {
                $this->dispatch(
                    'insured-deactivated',
                    message: $result['message'],
                    records: $result['records']
                )->to(Membership::class);
            }
            $this->close();
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::error('Error al registrar una baja desde la web.', [
                'record_type' => 'insured',
                'record_id' => $this->insuredId,
                'exception' => $exception::class,
            ]);
            $this->saveError = 'No se pudo registrar la baja. Verifica los datos e intenta nuevamente.';
        }
    }

    private function deactivateInsured(array $validated): array
    {
        $insuredId = $this->insuredId;

        return DB::transaction(function () use ($validated, $insuredId): array {
            $insured = Insured::query()
                ->with('affiliationStatus')
                ->lockForUpdate()
                ->findOrFail($insuredId);

            $this->assertCanDeactivateStatus($insured->affiliationStatus?->name);

            $statusBaja = AffiliationStatus::query()
                ->where('name', 'Baja')
                ->whereNull('deleted_at')
                ->firstOrFail();
            $beneficiaryStatus = $validated['inactiveMotive'] === 'Defunción'
                ? AffiliationStatus::query()
                    ->where('name', 'Baja por aplicar')
                    ->whereNull('deleted_at')
                    ->firstOrFail()
                : null;

            $insured->inactive_date = $validated['inactiveDate'];
            $insured->inactive_date_dependency = $validated['inactiveDateDependency'];
            $insured->inactive_motive = $validated['inactiveMotive'];
            $insured->inactive_reference = filled($validated['inactiveReference'] ?? null)
                ? trim($validated['inactiveReference'])
                : null;
            $insured->affiliation_status_id = $statusBaja->id;
            $insured->modified_by = auth()->user()->email;
            $insured->save();

            $beneficiaries = Beneficiary::query()
                ->where('insured_id', $insured->id)
                ->lockForUpdate()
                ->get();

            $records = [[
                'type' => 'Titular',
                'file_number' => (string) $insured->file_number,
                'full_name' => $this->fullName($insured),
                'status' => $statusBaja->name,
            ]];

            foreach ($beneficiaries as $beneficiary) {
                $beneficiary->inactive_date = $validated['inactiveDate'];
                $beneficiary->inactive_motive = $validated['inactiveMotive'].' del titular';
                $beneficiary->affiliate_status = $beneficiaryStatus?->name ?? 'Baja';
                $beneficiary->modified_by = auth()->user()->email;
                $beneficiary->save();

                $records[] = [
                    'type' => 'Familiar',
                    'file_number' => (string) $beneficiary->file_number,
                    'full_name' => $this->fullName($beneficiary),
                    'status' => $beneficiary->affiliate_status,
                ];
            }

            if ($validated['inactiveMotive'] === 'Defunción') {
                CredentialInsured::query()
                    ->where('insured_id', $insured->id)
                    ->update([
                        'credential_status' => 'VENCIDA',
                        'expires_at' => now()->startOfDay(),
                        'modified_by' => auth()->user()->email,
                    ]);
            }

            return [
                'message' => 'La baja se registró correctamente para '.count($records).' registro(s).',
                'records' => $records,
            ];
        }, 3);
    }

    private function assertCanDeactivateStatus(?string $status): void
    {
        if (in_array(Str::lower(trim((string) $status)), ['baja', 'baja por aplicar'], true)) {
            throw ValidationException::withMessages([
                'inactiveMotive' => 'El titular ya tiene un estatus de baja.',
            ]);
        }
    }

    private function fullName(Insured|Beneficiary $record): string
    {
        return collect([$record->last_name_1, $record->last_name_2, $record->name])
            ->filter(fn ($part) => filled($part))
            ->implode(' ');
    }

    private function resetForm(): void
    {
        $this->isOpen = false;
        $this->insuredId = null;
        $this->insuredName = '';
        $this->fileNumber = '';
        $this->inactiveDate = '';
        $this->inactiveDateDependency = '';
        $this->inactiveMotive = '';
        $this->inactiveReference = '';
        $this->saveError = null;
        $this->resetValidation();
    }

    public function render()
    {
        $view = view('livewire.socioeconomic-benefits.deactivation-form', [
            'insuredMotives' => self::INSURED_MOTIVES,
        ]);

        return $this->isPage
            ? $view->title('Dar de baja al titular | PIGD')->layout('layouts.app')
            : $view;
    }
}
