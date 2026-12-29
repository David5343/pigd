<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Models\Catalogs\County;
use App\Models\Catalogs\PensionType;
use App\Models\Catalogs\State;
use App\Models\Catalogs\Subdependency;
use App\Models\Catalogs\WorkRisk;
use App\Models\SocioeconomicBenefits\Pensioner;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class PensionerEditForm extends Component
{
    public bool $isOpen = false;

    #[Locked]
    public bool $isPage = false;

    #[Locked]
    public ?int $pensionerId = null;

    #[Locked]
    public ?array $pensionerData = null;

    public array $pensionerForm = [];

    public bool $sin_apellido_paterno = false;

    public bool $sin_apellido_materno = false;

    public $state_id = '';

    public ?string $successMessage = null;

    public string $successTitle = 'Pensionado actualizado';

    public function mount(?int $pensionerId = null): void
    {
        if ($pensionerId !== null) {
            $this->isPage = true;
            $this->open($pensionerId);

            return;
        }

        $this->resetForm();
    }

    #[On('open-pensioner-edit-form')]
    public function open(int $pensionerId): void
    {
        $this->authorizeEdit();

        $record = Pensioner::query()
            ->whereNull('deleted_at')
            ->with('county')
            ->findOrFail($pensionerId);

        $this->pensionerId = $record->id;
        $this->pensionerData = [
            'id' => $record->id,
            'noi_number' => $record->noi_number,
            'status' => $record->status,
        ];
        $this->pensionerForm = [
            'noi_number' => $record->noi_number ?? '',
            'file_number' => $record->file_number ?? '',
            'start_date' => $record->start_date ?? '',
            'pension_types_id' => $record->pension_types_id ?? '',
            'work_risks_id' => $record->work_risks_id ?? '',
            'subdependency_id' => $record->subdependency_id ?? '',
            'observations' => $record->observations ?? '',
            'last_name_1' => $record->last_name_1 ?? '',
            'last_name_2' => $record->last_name_2 ?? '',
            'name' => $record->name ?? '',
            'birthday' => $record->birthday ?? '',
            'sex' => $record->sex ?? '',
            'marital_status' => $record->marital_status ?? '',
            'rfc' => $record->rfc ?? '',
            'curp' => $record->curp ?? '',
            'phone' => $record->phone ?? '',
            'email' => $record->email ?? '',
            'address' => $record->address ?? '',
            'county_id' => $record->county_id ?? '',
        ];
        $this->sin_apellido_paterno = blank($record->last_name_1);
        $this->sin_apellido_materno = blank($record->last_name_2);
        $this->state_id = $record->county?->state_id ?? '';
        $this->successTitle = 'Pensionado actualizado';
        $this->successMessage = null;
        $this->isOpen = true;
        $this->resetValidation();
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->resetForm();
    }

    public function savePensioner(): void
    {
        $this->authorizeUpdate();

        if (! $this->isOpen || ! $this->pensionerId) {
            abort(404);
        }

        $validated = $this->validate();

        try {
            $pensioner = DB::transaction(function () use ($validated): Pensioner {
                $lockedPensioner = Pensioner::query()
                    ->whereNull('deleted_at')
                    ->lockForUpdate()
                    ->findOrFail($this->pensionerId);
                $attributes = $this->prepareAttributes($validated['pensionerForm']);
                $this->validateNoDuplicatePensioner($attributes, $lockedPensioner);

                $lockedPensioner->fill($attributes);
                $lockedPensioner->modified_by = mb_substr((string) auth()->user()?->email, 0, 55);
                $lockedPensioner->save();

                return $lockedPensioner;
            }, 3);
        } catch (QueryException $exception) {
            report($exception);
            $this->addError('save', 'No se pudo actualizar el pensionado. Revisa los datos e inténtalo de nuevo.');

            return;
        }

        $nombre = $this->fullName(
            $pensioner->last_name_1,
            $pensioner->last_name_2,
            $pensioner->name
        );
        $this->successMessage = $nombre
            ? "El expediente de {$nombre} se actualizó correctamente."
            : 'El expediente del pensionado se actualizó correctamente.';
        $this->successTitle = 'Pensionado actualizado';
        $this->isOpen = false;
        $this->resetForm();
        if ($this->isPage) {
            $this->dispatch('pensioner-updated-cross-tab', message: $this->successMessage);
        } else {
            $this->dispatch('pensioner-updated')->to(Pensioners::class);
        }
    }

    public function dismissSuccessModal(): void
    {
        $this->successMessage = null;
    }

    public function updatedPensionerForm(mixed $value, ?string $key): void
    {
        if ($key === 'pension_types_id') {
            $this->pensionerForm['work_risks_id'] = '';
            $this->resetValidation('pensionerForm.work_risks_id');
        }

        if (in_array($key, [
            'noi_number',
            'start_date',
            'pension_types_id',
            'work_risks_id',
            'subdependency_id',
            'name',
            'last_name_1',
            'last_name_2',
            'file_number',
            'birthday',
            'sex',
            'marital_status',
            'observations',
            'rfc',
            'curp',
            'phone',
            'email',
            'address',
            'county_id',
        ], true)) {
            $this->validateOnly(
                'pensionerForm.'.$key,
                $this->rules(),
                $this->messages(),
                $this->validationAttributes()
            );
        }
    }

    public function updatedSinApellidoPaterno(): void
    {
        if ($this->sin_apellido_paterno) {
            $this->pensionerForm['last_name_1'] = '';
            $this->resetValidation('pensionerForm.last_name_1');
        }
    }

    public function updatedSinApellidoMaterno(): void
    {
        if ($this->sin_apellido_materno) {
            $this->pensionerForm['last_name_2'] = '';
            $this->resetValidation('pensionerForm.last_name_2');
        }
    }

    public function updatedStateId(): void
    {
        $this->pensionerForm['county_id'] = '';
    }

    protected function rules(): array
    {
        $pensionTypeId = $this->pensionerForm['pension_types_id'] ?? null;
        $currentPensioner = $this->pensionerId
            ? Pensioner::query()->with('county')->whereKey($this->pensionerId)->first()
            : null;
        $currentPensionTypeId = $currentPensioner?->pension_types_id;
        $currentWorkRiskId = $currentPensioner?->work_risks_id;
        $currentCountyId = $currentPensioner?->county_id;
        $currentCountyStateId = $currentPensioner?->county?->state_id;

        return [
            'pensionerForm.noi_number' => [
                'required',
                'string',
                'max:15',
                Rule::unique('pensioners', 'noi_number')->ignore($this->pensionerId),
            ],
            'pensionerForm.start_date' => ['required', 'date'],
            'pensionerForm.pension_types_id' => [
                'required',
                Rule::exists('pension_types', 'id')
                    ->where(fn ($query) => $query
                        ->where(function ($query) use ($currentPensionTypeId) {
                            $query->where(function ($activeQuery) {
                                $activeQuery->where('status', 'active')->whereNull('deleted_at');
                            });

                            if (filled($currentPensionTypeId)) {
                                $query->orWhere('id', $currentPensionTypeId);
                            }
                        })),
            ],
            'pensionerForm.work_risks_id' => $this->pensionTypeRequiresWorkRisk()
                ? [
                    'required',
                    Rule::exists('work_risks', 'id')
                        ->where(fn ($query) => $query
                            ->where('pension_type_id', $pensionTypeId)
                            ->where(function ($query) use ($currentWorkRiskId) {
                                $query->where(function ($activeQuery) {
                                    $activeQuery->where('status', 'active')->whereNull('deleted_at');
                                });

                                if (filled($currentWorkRiskId)) {
                                    $query->orWhere('id', $currentWorkRiskId);
                                }
                            })),
                ]
                : ['nullable', 'prohibited'],
            'pensionerForm.subdependency_id' => ['required', 'exists:subdependencies,id'],
            'pensionerForm.name' => ['required', 'string', 'min:2', 'max:30'],
            'pensionerForm.last_name_1' => $this->sin_apellido_paterno
                ? ['nullable']
                : ['required', 'string', 'min:2', 'max:20'],
            'pensionerForm.last_name_2' => $this->sin_apellido_materno
                ? ['nullable']
                : ['required', 'string', 'min:2', 'max:20'],
            'pensionerForm.file_number' => ['nullable', 'string', 'max:10'],
            'pensionerForm.observations' => ['nullable', 'string', 'max:255'],
            'pensionerForm.birthday' => ['nullable', 'date'],
            'pensionerForm.sex' => ['nullable', 'string', 'max:10'],
            'pensionerForm.marital_status' => ['nullable', 'string', 'max:255'],
            'pensionerForm.rfc' => ['required', 'string', 'max:15'],
            'pensionerForm.curp' => ['nullable', 'string', 'max:20'],
            'pensionerForm.phone' => ['nullable', 'string', 'max:15'],
            'pensionerForm.email' => ['nullable', 'email', 'max:255'],
            'pensionerForm.address' => ['nullable', 'string', 'max:255'],
            'pensionerForm.county_id' => [
                'nullable',
                Rule::exists('counties', 'id')
                    ->where(function ($query) use ($currentCountyId, $currentCountyStateId) {
                        $query->where(function ($activeQuery) {
                            $activeQuery
                                ->where('state_id', $this->state_id)
                                ->where('status', 'active');
                        });

                        if (
                            filled($currentCountyId)
                            && (string) $currentCountyStateId === (string) $this->state_id
                        ) {
                            $query->orWhere('id', $currentCountyId);
                        }
                    }),
            ],
        ];
    }

    private function pensionTypeRequiresWorkRisk(): bool
    {
        $pensionTypeId = $this->pensionerForm['pension_types_id'] ?? null;

        if (blank($pensionTypeId)) {
            return false;
        }

        $pensionTypeName = PensionType::query()
            ->whereKey($pensionTypeId)
            ->value('name');

        return is_string($pensionTypeName)
            && strcasecmp(trim($pensionTypeName), 'Riesgo de Trabajo') === 0;
    }

    protected function messages(): array
    {
        return [
            'pensionerForm.noi_number.required' => 'El número de pensión es obligatorio.',
            'pensionerForm.noi_number.unique' => 'Ese número de pensión ya está registrado.',
            'pensionerForm.start_date.required' => 'La fecha de inicio de pensión es obligatoria.',
            'pensionerForm.pension_types_id.required' => 'Selecciona el tipo de pensión.',
            'pensionerForm.work_risks_id.required' => 'Selecciona el tipo de riesgo de trabajo.',
            'pensionerForm.work_risks_id.exists' => 'Selecciona un riesgo correspondiente al tipo de pensión.',
            'pensionerForm.subdependency_id.required' => 'La adscripción es obligatoria.',
            'pensionerForm.name.required' => 'El nombre es obligatorio.',
            'pensionerForm.name.min' => 'El nombre debe tener al menos 2 caracteres.',
            'pensionerForm.rfc.required' => 'El RFC es obligatorio.',
            'pensionerForm.last_name_1.required' => 'Indica el primer apellido o marca «Sin apellido paterno».',
            'pensionerForm.last_name_1.min' => 'El primer apellido debe tener al menos 2 caracteres.',
            'pensionerForm.last_name_1.max' => 'El primer apellido no puede exceder 20 caracteres.',
            'pensionerForm.last_name_2.required' => 'Indica el segundo apellido o marca «Sin apellido materno».',
            'pensionerForm.last_name_2.min' => 'El segundo apellido debe tener al menos 2 caracteres.',
            'pensionerForm.last_name_2.max' => 'El segundo apellido no puede exceder 20 caracteres.',
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'pensionerForm.noi_number' => 'número de pensión',
            'pensionerForm.start_date' => 'fecha de inicio de pensión',
            'pensionerForm.pension_types_id' => 'tipo de pensión',
            'pensionerForm.work_risks_id' => 'tipo de riesgo de trabajo',
            'pensionerForm.subdependency_id' => 'adscripción',
            'pensionerForm.name' => 'nombre',
            'pensionerForm.last_name_1' => 'primer apellido',
            'pensionerForm.last_name_2' => 'segundo apellido',
            'pensionerForm.rfc' => 'RFC',
            'pensionerForm.curp' => 'CURP',
        ];
    }

    private function validateNoDuplicatePensioner(array $attributes, Pensioner $existingPensioner): void
    {
        $nameParts = [
            'name' => mb_strtolower($this->normalizeNamePart($attributes['name'])),
            'last_name_1' => mb_strtolower($this->normalizeNamePart($attributes['last_name_1'] ?? '')),
            'last_name_2' => mb_strtolower($this->normalizeNamePart($attributes['last_name_2'] ?? '')),
        ];
        $originalNameParts = [
            'name' => mb_strtolower($this->normalizeNamePart($existingPensioner->name)),
            'last_name_1' => mb_strtolower($this->normalizeNamePart($existingPensioner->last_name_1)),
            'last_name_2' => mb_strtolower($this->normalizeNamePart($existingPensioner->last_name_2)),
        ];

        $duplicateNameExists = $nameParts !== $originalNameParts
            && Pensioner::query()
                ->whereNull('deleted_at')
                ->where('id', '<>', $existingPensioner->id)
                ->whereRaw("LOWER(TRIM(COALESCE(name, ''))) = ?", [$nameParts['name']])
                ->whereRaw("LOWER(TRIM(COALESCE(last_name_1, ''))) = ?", [$nameParts['last_name_1']])
                ->whereRaw("LOWER(TRIM(COALESCE(last_name_2, ''))) = ?", [$nameParts['last_name_2']])
                ->exists();

        if ($duplicateNameExists) {
            throw ValidationException::withMessages([
                'pensionerForm.name' => 'Ya existe otro pensionado con el mismo nombre y apellidos.',
            ]);
        }

        $rfc = mb_strtolower(trim((string) ($attributes['rfc'] ?? '')));
        $originalRfc = mb_strtolower(trim((string) $existingPensioner->rfc));

        if (
            $rfc !== ''
            && $rfc !== $originalRfc
            && Pensioner::query()
                ->whereNull('deleted_at')
                ->where('id', '<>', $existingPensioner->id)
                ->whereRaw("LOWER(TRIM(COALESCE(rfc, ''))) = ?", [$rfc])
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'pensionerForm.rfc' => 'Ya existe otro pensionado registrado con este RFC.',
            ]);
        }

        $curp = mb_strtolower(trim((string) ($attributes['curp'] ?? '')));
        $originalCurp = mb_strtolower(trim((string) $existingPensioner->curp));

        if (
            $curp !== ''
            && $curp !== $originalCurp
            && Pensioner::query()
                ->whereNull('deleted_at')
                ->where('id', '<>', $existingPensioner->id)
                ->whereRaw("LOWER(TRIM(COALESCE(curp, ''))) = ?", [$curp])
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'pensionerForm.curp' => 'Ya existe otro pensionado registrado con esta CURP.',
            ]);
        }
    }

    private function prepareAttributes(array $data): array
    {
        foreach ([
            'file_number',
            'observations',
            'sex',
            'marital_status',
            'rfc',
            'curp',
            'phone',
            'email',
            'address',
        ] as $field) {
            $data[$field] = $this->nullableTrim($data[$field] ?? null);
        }

        $data['noi_number'] = trim((string) $data['noi_number']);
        $data['start_date'] = trim((string) $data['start_date']);
        $data['name'] = $this->normalizeNamePart($data['name'] ?? null);
        $data['last_name_1'] = $this->sin_apellido_paterno
            ? null
            : $this->nullableTrim($data['last_name_1'] ?? null);
        $data['last_name_2'] = $this->sin_apellido_materno
            ? null
            : $this->nullableTrim($data['last_name_2'] ?? null);
        $data['rfc'] = Str::upper((string) $data['rfc']);
        $data['curp'] = filled($data['curp']) ? Str::upper($data['curp']) : null;
        $data['email'] = filled($data['email']) ? Str::lower($data['email']) : null;
        $data['pension_types_id'] = (int) $data['pension_types_id'];
        $data['subdependency_id'] = (int) $data['subdependency_id'];
        $data['work_risks_id'] = filled($data['work_risks_id'] ?? null)
            ? (int) $data['work_risks_id']
            : null;
        $data['county_id'] = filled($data['county_id'] ?? null)
            ? (int) $data['county_id']
            : null;

        return $data;
    }

    private function nullableTrim(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function normalizeNamePart(?string $value): string
    {
        return preg_replace('/\s+/u', ' ', trim((string) $value)) ?? '';
    }

    private function authorizeEdit(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioners.edit'), 403);
    }

    private function authorizeUpdate(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioners.update'), 403);
    }

    private function resetForm(): void
    {
        $this->pensionerId = null;
        $this->pensionerData = null;
        $this->pensionerForm = [];
        $this->sin_apellido_paterno = false;
        $this->sin_apellido_materno = false;
        $this->state_id = '';
        $this->resetValidation();
    }

    private function fullName(?string $lastName1, ?string $lastName2, ?string $name): string
    {
        return collect([$lastName1, $lastName2, $name])
            ->filter(fn ($part) => filled($part))
            ->implode(' ');
    }

    public function render()
    {
        if ($this->isOpen) {
            $this->authorizeEdit();
        }

        $pensionTypeId = $this->pensionerForm['pension_types_id'] ?? '';
        $workRiskId = $this->pensionerForm['work_risks_id'] ?? '';
        $pensionTypes = $this->isOpen
            ? PensionType::query()
                ->where(function (Builder $query) use ($pensionTypeId) {
                    $query->where(fn (Builder $activeQuery) => $activeQuery
                        ->where('status', 'active')
                        ->whereNull('deleted_at'));

                    if (filled($pensionTypeId)) {
                        $query->orWhere('id', $pensionTypeId);
                    }
                })
                ->orderBy('name')
                ->get()
            : collect();
        $selectedPensionType = filled($pensionTypeId)
            ? $pensionTypes->firstWhere('id', (int) $pensionTypeId)
            : null;
        $isWorkRiskPensionType = $selectedPensionType
            && strcasecmp(trim($selectedPensionType->name), 'Riesgo de Trabajo') === 0;
        $subdependencyId = $this->pensionerForm['subdependency_id'] ?? '';
        $countyId = $this->pensionerForm['county_id'] ?? '';

        $view = view('livewire.socioeconomic-benefits.pensioner-edit-form', [
            'pensionTypes' => $pensionTypes,
            'subdependencies' => $this->isOpen
                ? Subdependency::query()
                    ->where(fn (Builder $query) => $query->where('status', 'active')
                        ->when(filled($subdependencyId), fn (Builder $q) => $q->orWhere('id', $subdependencyId)))
                    ->orderBy('name')
                    ->get()
                : collect(),
            'workRisks' => $this->isOpen && $isWorkRiskPensionType
                ? WorkRisk::query()
                    ->where('pension_type_id', $pensionTypeId)
                    ->where(fn (Builder $query) => $query
                        ->where(fn (Builder $activeQuery) => $activeQuery
                            ->where('status', 'active')
                            ->whereNull('deleted_at'))
                        ->when(filled($workRiskId), fn (Builder $q) => $q->orWhere('id', $workRiskId)))
                    ->orderBy('name')
                    ->get()
                : collect(),
            'isWorkRiskPensionType' => $isWorkRiskPensionType,
            'states' => $this->isOpen
                ? State::query()
                    ->where(fn (Builder $query) => $query->where('status', 'active')
                        ->when(filled($this->state_id), fn (Builder $q) => $q->orWhere('id', $this->state_id)))
                    ->orderBy('name')
                    ->get()
                : collect(),
            'counties' => $this->isOpen && filled($this->state_id)
                ? County::query()
                    ->where('state_id', $this->state_id)
                    ->where(fn (Builder $query) => $query
                        ->where('status', 'active')
                        ->when(filled($countyId), fn (Builder $q) => $q->orWhere('id', $countyId)))
                    ->orderBy('name')
                    ->get()
                : collect(),
        ]);

        return $this->isPage
            ? $view->title('Editar pensionado | PIGD')->layout('layouts.app')
            : $view;
    }
}
