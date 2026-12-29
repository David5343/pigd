<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Models\Catalogs\County;
use App\Models\Catalogs\PensionType;
use App\Models\Catalogs\State;
use App\Models\Catalogs\Subdependency;
use App\Models\Catalogs\WorkRisk;
use App\Models\SocioeconomicBenefits\Beneficiary;
use App\Models\SocioeconomicBenefits\Insured;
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

class PensionerCreateForm extends Component
{
    public bool $isOpen = false;

    #[Locked]
    public bool $isPage = false;

    public ?string $successMessage = null;

    public string $successTitle = 'Pensionado registrado';

    public array $newPensioner = [];

    public bool $isTitular = false;

    public bool $isFamiliar = false;

    public bool $sin_apellido_paterno = false;

    public bool $sin_apellido_materno = false;

    public string $sourceSearch = '';

    #[Locked]
    public ?array $selectedSource = null;

    public $state_id = '';

    public function mount(): void
    {
        $this->resetCreateForm();

        if (request()->routeIs('socioeconomic-benefits.pensioners.create-page')) {
            $this->isPage = true;
            $this->open();
        }
    }

    #[On('open-pensioner-create-modal')]
    public function open(): void
    {
        $this->authorizeFormAccess();
        $this->resetCreateForm();
        $this->successMessage = null;
        $this->isOpen = true;
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->resetCreateForm();
    }

    public function updatedIsTitular(): void
    {
        if ($this->isTitular) {
            $this->isFamiliar = false;
        }

        $this->clearSourceSelection();
    }

    public function updatedIsFamiliar(): void
    {
        if ($this->isFamiliar) {
            $this->isTitular = false;
        }

        $this->clearSourceSelection();
    }

    public function clearSourceSelection(): void
    {
        $this->sourceSearch = '';
        $this->selectedSource = null;
        $this->state_id = '';
        $this->sin_apellido_paterno = false;
        $this->sin_apellido_materno = false;
        $this->resetValidation([
            'newPensioner.name',
            'newPensioner.last_name_1',
            'newPensioner.last_name_2',
        ]);

        foreach ([
            'file_number',
            'subdependency_id',
            'last_name_1',
            'last_name_2',
            'name',
            'birthday',
            'sex',
            'marital_status',
            'rfc',
            'curp',
            'phone',
            'email',
            'address',
            'county_id',
        ] as $field) {
            $this->newPensioner[$field] = '';
        }
    }

    public function selectSource(int $sourceId): void
    {
        $this->authorizeFormAccess();
        abort_unless($this->hasSourceTypeSelected(), 422);

        $this->sin_apellido_paterno = false;
        $this->sin_apellido_materno = false;
        $this->resetValidation([
            'newPensioner.name',
            'newPensioner.last_name_1',
            'newPensioner.last_name_2',
        ]);

        if ($this->isTitular) {
            $source = $this->eligibleInsureds()
                ->with('subdependency')
                ->findOrFail($sourceId);

            $this->newPensioner['file_number'] = $source->file_number ?? '';
            $this->newPensioner['subdependency_id'] = $source->subdependency_id ?? '';
            $this->fillPersonalData($source);

            $this->selectedSource = [
                'source_id' => $source->id,
                'name' => $this->fullName($source->last_name_1, $source->last_name_2, $source->name),
                'source_type' => 'Titular',
                'folio' => $source->file_number ?: 'No disponible',
                'employee_number' => $source->employee_number ?: null,
                'holder_name' => null,
            ];
        } else {
            $source = $this->eligibleBeneficiaries()
                ->with('insured.subdependency')
                ->findOrFail($sourceId);

            $holder = $source->insured;
            $this->newPensioner['file_number'] = $source->file_number ?? '';
            $this->newPensioner['subdependency_id'] = $holder?->subdependency_id ?? '';
            $this->fillPersonalData($source);

            $this->selectedSource = [
                'source_id' => $source->id,
                'name' => $this->fullName($source->last_name_1, $source->last_name_2, $source->name),
                'source_type' => 'Familiar',
                'folio' => $source->file_number ?: 'No disponible',
                'employee_number' => null,
                'holder_name' => $holder
                    ? $this->fullName($holder->last_name_1, $holder->last_name_2, $holder->name)
                    : 'Titular no disponible',
            ];
        }

        $this->sourceSearch = '';
    }

    public function savePensioner(): void
    {
        $this->authorizeFormAccess();
        $this->selectedEligibleSource();
        $validated = $this->validate();

        try {
            $pensioner = DB::transaction(function () use ($validated): Pensioner {
                $source = $this->selectedEligibleSource();
                $attributes = $this->preparePensionerAttributes($validated['newPensioner']);

                if ($this->isFamiliar) {
                    if (blank($source->insured?->subdependency_id)) {
                        throw ValidationException::withMessages([
                            'newPensioner.subdependency_id' => 'El titular relacionado no tiene una adscripción registrada.',
                        ]);
                    }

                    $attributes['subdependency_id'] = $source->insured->subdependency_id;
                }

                $this->validateNoDuplicatePensioner($attributes);

                return Pensioner::query()->create($attributes);
            });
        } catch (QueryException $exception) {
            report($exception);
            $this->addError('save', 'No se pudo guardar el pensionado. Revisa los datos e inténtalo de nuevo.');

            return;
        }

        $nombre = $this->fullName(
            $pensioner->last_name_1,
            $pensioner->last_name_2,
            $pensioner->name
        );

        $this->successTitle = 'Pensionado registrado';
        $this->successMessage = $nombre
            ? "El pensionado {$nombre} se registró correctamente."
            : 'El pensionado se registró correctamente.';
        if ($this->isPage) {
            $this->dispatch('pensioner-created-cross-tab', message: $this->successMessage);
        }
        $this->isOpen = false;
        $this->resetCreateForm();
        $this->dispatch('pensioner-created')->to(Pensioners::class);
    }

    public function dismissSuccessModal(): void
    {
        $this->successMessage = null;
    }

    private function authorizeFormAccess(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioners.create'), 403);
    }

    private function selectedEligibleSource(): Insured|Beneficiary
    {
        if (! $this->hasSourceTypeSelected() || blank($this->selectedSource['source_id'] ?? null)) {
            throw ValidationException::withMessages([
                'sourceSearch' => 'Selecciona un registro elegible de la búsqueda antes de guardar.',
            ]);
        }

        if ($this->isTitular) {
            if (($this->selectedSource['source_type'] ?? null) !== 'Titular') {
                throw ValidationException::withMessages([
                    'sourceSearch' => 'El registro seleccionado no corresponde al origen Titular.',
                ]);
            }

            return $this->eligibleInsureds()
                ->find($this->selectedSource['source_id'])
                ?? throw ValidationException::withMessages([
                    'sourceSearch' => 'El titular seleccionado ya no está en Baja y no puede registrarse como pensionado.',
                ]);
        }

        if (($this->selectedSource['source_type'] ?? null) !== 'Familiar') {
            throw ValidationException::withMessages([
                'sourceSearch' => 'El registro seleccionado no corresponde al origen Familiar.',
            ]);
        }

        return $this->eligibleBeneficiaries()
            ->with('insured')
            ->find($this->selectedSource['source_id'])
            ?? throw ValidationException::withMessages([
                'sourceSearch' => 'El familiar o su titular relacionado ya no cumple el estatus Baja requerido.',
            ]);
    }

    private function preparePensionerAttributes(array $data): array
    {
        $nullableTextFields = [
            'file_number',
            'observations',
            'sex',
            'marital_status',
            'rfc',
            'curp',
            'phone',
            'email',
            'address',
        ];

        foreach ($nullableTextFields as $field) {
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
        $data['rfc'] = filled($data['rfc']) ? Str::upper($data['rfc']) : null;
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
        $data['status'] = 'Activo';
        $data['modified_by'] = mb_substr((string) auth()->user()?->email, 0, 55);

        return $data;
    }

    private function validateNoDuplicatePensioner(array $attributes): void
    {
        $nameParts = [
            'name' => mb_strtolower($this->normalizeNamePart($attributes['name'])),
            'last_name_1' => mb_strtolower($this->normalizeNamePart($attributes['last_name_1'] ?? '')),
            'last_name_2' => mb_strtolower($this->normalizeNamePart($attributes['last_name_2'] ?? '')),
        ];

        $duplicateNameExists = Pensioner::query()
            ->whereNull('deleted_at')
            ->whereRaw("LOWER(TRIM(COALESCE(name, ''))) = ?", [$nameParts['name']])
            ->whereRaw("LOWER(TRIM(COALESCE(last_name_1, ''))) = ?", [$nameParts['last_name_1']])
            ->whereRaw("LOWER(TRIM(COALESCE(last_name_2, ''))) = ?", [$nameParts['last_name_2']])
            ->exists();

        if ($duplicateNameExists) {
            throw ValidationException::withMessages([
                'newPensioner.name' => 'Ya existe un pensionado con el mismo nombre y apellidos.',
            ]);
        }

        $rfc = mb_strtolower(trim((string) ($attributes['rfc'] ?? '')));

        if (
            $rfc !== ''
            && Pensioner::query()
                ->whereNull('deleted_at')
                ->whereRaw("LOWER(TRIM(COALESCE(rfc, ''))) = ?", [$rfc])
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'newPensioner.rfc' => 'Ya existe un pensionado registrado con este RFC.',
            ]);
        }

        $curp = mb_strtolower(trim((string) ($attributes['curp'] ?? '')));

        if (
            $curp !== ''
            && Pensioner::query()
                ->whereNull('deleted_at')
                ->whereRaw("LOWER(TRIM(COALESCE(curp, ''))) = ?", [$curp])
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'newPensioner.curp' => 'Ya existe un pensionado registrado con esta CURP.',
            ]);
        }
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

    private function fillPersonalData(Insured|Beneficiary $source): void
    {
        foreach ([
            'last_name_1',
            'last_name_2',
            'name',
            'birthday',
            'sex',
            'marital_status',
            'rfc',
            'curp',
            'phone',
            'email',
            'address',
        ] as $field) {
            $this->newPensioner[$field] = $source->{$field} ?? '';
        }
    }

    public function updatedNewPensioner(mixed $value, ?string $key): void
    {
        if ($key === 'pension_types_id') {
            $this->newPensioner['work_risks_id'] = '';
            $this->resetValidation('newPensioner.work_risks_id');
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
                'newPensioner.'.$key,
                $this->rules(),
                $this->messages(),
                $this->validationAttributes()
            );
        }
    }

    public function updatedSinApellidoPaterno(): void
    {
        if ($this->sin_apellido_paterno) {
            $this->newPensioner['last_name_1'] = '';
            $this->resetValidation('newPensioner.last_name_1');
        }
    }

    public function updatedSinApellidoMaterno(): void
    {
        if ($this->sin_apellido_materno) {
            $this->newPensioner['last_name_2'] = '';
            $this->resetValidation('newPensioner.last_name_2');
        }
    }

    protected function rules(): array
    {
        $pensionTypeId = $this->newPensioner['pension_types_id'] ?? null;

        return [
            'newPensioner.noi_number' => ['required', 'string', 'max:15', 'unique:pensioners,noi_number'],
            'newPensioner.start_date' => ['required', 'date'],
            'newPensioner.pension_types_id' => [
                'required',
                Rule::exists('pension_types', 'id')
                    ->where(fn ($query) => $query->where('status', 'active')->whereNull('deleted_at')),
            ],
            'newPensioner.work_risks_id' => $this->pensionTypeRequiresWorkRisk()
                ? [
                    'required',
                    Rule::exists('work_risks', 'id')
                        ->where(fn ($query) => $query
                            ->where('pension_type_id', $pensionTypeId)
                            ->where('status', 'active')
                            ->whereNull('deleted_at')),
                ]
                : ['nullable', 'prohibited'],
            'newPensioner.subdependency_id' => ['required', 'exists:subdependencies,id'],
            'newPensioner.name' => ['required', 'string', 'min:2', 'max:30'],
            'newPensioner.last_name_1' => $this->sin_apellido_paterno
                ? ['nullable']
                : ['required', 'string', 'min:2', 'max:20'],
            'newPensioner.last_name_2' => $this->sin_apellido_materno
                ? ['nullable']
                : ['required', 'string', 'min:2', 'max:20'],
            'newPensioner.file_number' => ['nullable', 'string', 'max:10'],
            'newPensioner.observations' => ['nullable', 'string', 'max:255'],
            'newPensioner.birthday' => ['nullable', 'date'],
            'newPensioner.sex' => ['nullable', 'string', 'max:10'],
            'newPensioner.marital_status' => ['nullable', 'string', 'max:255'],
            'newPensioner.rfc' => ['required', 'string', 'max:15'],
            'newPensioner.curp' => ['nullable', 'string', 'max:20'],
            'newPensioner.phone' => ['nullable', 'string', 'max:15'],
            'newPensioner.email' => ['nullable', 'email', 'max:255'],
            'newPensioner.address' => ['nullable', 'string', 'max:255'],
            'newPensioner.county_id' => [
                'nullable',
                Rule::exists('counties', 'id')
                    ->where(fn ($query) => $query
                        ->where('state_id', $this->state_id)
                        ->where('status', 'active')),
            ],
        ];
    }

    private function pensionTypeRequiresWorkRisk(): bool
    {
        $pensionTypeId = $this->newPensioner['pension_types_id'] ?? null;

        if (blank($pensionTypeId)) {
            return false;
        }

        $pensionTypeName = PensionType::query()
            ->whereKey($pensionTypeId)
            ->where('status', 'active')
            ->whereNull('deleted_at')
            ->value('name');

        return is_string($pensionTypeName)
            && strcasecmp(trim($pensionTypeName), 'Riesgo de Trabajo') === 0;
    }

    protected function messages(): array
    {
        return [
            'newPensioner.noi_number.required' => 'El número de pensión es obligatorio.',
            'newPensioner.noi_number.unique' => 'Ese número de pensión ya está registrado.',
            'newPensioner.start_date.required' => 'La fecha de inicio de pensión es obligatoria.',
            'newPensioner.pension_types_id.required' => 'Selecciona el tipo de pensión.',
            'newPensioner.work_risks_id.required' => 'Selecciona el tipo de riesgo de trabajo.',
            'newPensioner.work_risks_id.exists' => 'Selecciona un riesgo correspondiente al tipo de pensión.',
            'newPensioner.subdependency_id.required' => 'La adscripción es obligatoria.',
            'newPensioner.name.required' => 'El nombre es obligatorio.',
            'newPensioner.name.min' => 'El nombre debe tener al menos 2 caracteres.',
            'newPensioner.rfc.required' => 'El RFC es obligatorio.',
            'newPensioner.rfc.max' => 'El RFC no puede exceder 15 caracteres.',
            'newPensioner.curp.max' => 'La CURP no puede exceder 20 caracteres.',
            'newPensioner.last_name_1.required' => 'Indica el primer apellido o marca «Sin apellido paterno».',
            'newPensioner.last_name_1.min' => 'El primer apellido debe tener al menos 2 caracteres.',
            'newPensioner.last_name_1.max' => 'El primer apellido no puede exceder 20 caracteres.',
            'newPensioner.last_name_2.required' => 'Indica el segundo apellido o marca «Sin apellido materno».',
            'newPensioner.last_name_2.min' => 'El segundo apellido debe tener al menos 2 caracteres.',
            'newPensioner.last_name_2.max' => 'El segundo apellido no puede exceder 20 caracteres.',
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'newPensioner.noi_number' => 'número de pensión',
            'newPensioner.start_date' => 'fecha de inicio de pensión',
            'newPensioner.pension_types_id' => 'tipo de pensión',
            'newPensioner.work_risks_id' => 'tipo de riesgo de trabajo',
            'newPensioner.subdependency_id' => 'adscripción',
            'newPensioner.name' => 'nombre',
            'newPensioner.last_name_1' => 'primer apellido',
            'newPensioner.last_name_2' => 'segundo apellido',
            'newPensioner.rfc' => 'RFC',
            'newPensioner.curp' => 'CURP',
            'sourceSearch' => 'registro de origen',
        ];
    }

    public function updatedStateId(): void
    {
        $this->newPensioner['county_id'] = '';
    }

    private function resetCreateForm(): void
    {
        $this->isTitular = false;
        $this->isFamiliar = false;
        $this->sin_apellido_paterno = false;
        $this->sin_apellido_materno = false;
        $this->sourceSearch = '';
        $this->selectedSource = null;
        $this->state_id = '';
        $this->newPensioner = [
            'noi_number' => '',
            'file_number' => '',
            'start_date' => '',
            'pension_types_id' => '',
            'subdependency_id' => '',
            'work_risks_id' => '',
            'observations' => '',
            'last_name_1' => '',
            'last_name_2' => '',
            'name' => '',
            'birthday' => '',
            'sex' => '',
            'marital_status' => '',
            'rfc' => '',
            'curp' => '',
            'phone' => '',
            'email' => '',
            'address' => '',
            'county_id' => '',
        ];
    }

    private function eligibleInsureds(): Builder
    {
        return Insured::query()
            ->whereNull('deleted_at')
            ->where('status', '!=', 'deleted')
            ->whereHas('affiliationStatus', fn (Builder $query) => $query
                ->where('name', 'Baja')
                ->whereNull('deleted_at'));
    }

    private function eligibleBeneficiaries(): Builder
    {
        return Beneficiary::query()
            ->where('status', '!=', 'deleted')
            ->where('affiliate_status', 'Baja')
            ->whereHas('insured', fn (Builder $query) => $query
                ->whereNull('deleted_at')
                ->where('status', '!=', 'deleted')
                ->whereHas('affiliationStatus', fn (Builder $statusQuery) => $statusQuery
                    ->where('name', 'Baja')
                    ->whereNull('deleted_at')));
    }

    private function applyInsuredSearch(Builder $query, array $terms): Builder
    {
        foreach ($terms as $term) {
            $like = "%{$term}%";
            $query->where(fn (Builder $subquery) => $subquery
                ->where('file_number', 'like', $like)
                ->orWhere('employee_number', 'like', $like)
                ->orWhere('last_name_1', 'like', $like)
                ->orWhere('last_name_2', 'like', $like)
                ->orWhere('name', 'like', $like)
                ->orWhere('rfc', 'like', $like)
                ->orWhere('curp', 'like', $like));
        }

        return $query;
    }

    private function applyBeneficiarySearch(Builder $query, array $terms): Builder
    {
        foreach ($terms as $term) {
            $like = "%{$term}%";
            $query->where(function (Builder $subquery) use ($like) {
                $subquery
                    ->where('file_number', 'like', $like)
                    ->orWhere('last_name_1', 'like', $like)
                    ->orWhere('last_name_2', 'like', $like)
                    ->orWhere('name', 'like', $like)
                    ->orWhere('rfc', 'like', $like)
                    ->orWhere('curp', 'like', $like)
                    ->orWhereHas('insured', fn (Builder $insuredQuery) => $insuredQuery
                        ->where('file_number', 'like', $like)
                        ->orWhere('employee_number', 'like', $like)
                        ->orWhere('last_name_1', 'like', $like)
                        ->orWhere('last_name_2', 'like', $like)
                        ->orWhere('name', 'like', $like));
            });
        }

        return $query;
    }

    private function fullName(?string $lastName1, ?string $lastName2, ?string $name): string
    {
        return collect([$lastName1, $lastName2, $name])
            ->filter(fn ($part) => filled($part))
            ->implode(' ');
    }

    private function hasSourceTypeSelected(): bool
    {
        return $this->isTitular !== $this->isFamiliar;
    }

    public function render()
    {
        if ($this->isOpen) {
            $this->authorizeFormAccess();
        }

        $pensionTypeId = $this->newPensioner['pension_types_id'] ?? '';
        $pensionTypes = $this->isOpen
            ? PensionType::query()
                ->where('status', 'active')
                ->whereNull('deleted_at')
                ->orderBy('name')
                ->get()
            : collect();
        $selectedPensionType = filled($pensionTypeId)
            ? $pensionTypes->firstWhere('id', (int) $pensionTypeId)
            : null;
        $isWorkRiskPensionType = $selectedPensionType
            && strcasecmp(trim($selectedPensionType->name), 'Riesgo de Trabajo') === 0;
        $hasSourceTypeSelected = $this->hasSourceTypeSelected();
        $sourceTerms = preg_split('/\s+/', trim($this->sourceSearch), -1, PREG_SPLIT_NO_EMPTY);
        $sourceResults = collect();

        if ($this->isOpen && $hasSourceTypeSelected && $this->selectedSource === null && mb_strlen(trim($this->sourceSearch)) >= 2) {
            if ($this->isTitular) {
                $sourceResults = $this->applyInsuredSearch($this->eligibleInsureds(), $sourceTerms)
                    ->orderBy('last_name_1')
                    ->orderBy('last_name_2')
                    ->orderBy('name')
                    ->limit(15)
                    ->get()
                    ->map(fn (Insured $source) => [
                        'id' => $source->id,
                        'name' => $this->fullName($source->last_name_1, $source->last_name_2, $source->name),
                        'folio' => $source->file_number ?: 'No disponible',
                        'secondary' => $source->employee_number
                            ? 'Número de empleado: '.$source->employee_number
                            : null,
                        'rfc' => $source->rfc,
                        'curp' => $source->curp,
                        'holder_name' => null,
                    ]);
            } else {
                $sourceResults = $this->applyBeneficiarySearch($this->eligibleBeneficiaries(), $sourceTerms)
                    ->with('insured')
                    ->orderBy('last_name_1')
                    ->orderBy('last_name_2')
                    ->orderBy('name')
                    ->limit(15)
                    ->get()
                    ->map(fn (Beneficiary $source) => [
                        'id' => $source->id,
                        'name' => $this->fullName($source->last_name_1, $source->last_name_2, $source->name),
                        'folio' => $source->file_number ?: 'No disponible',
                        'secondary' => $source->relationship ?: null,
                        'rfc' => $source->rfc,
                        'curp' => $source->curp,
                        'holder_name' => $source->insured
                            ? $this->fullName(
                                $source->insured->last_name_1,
                                $source->insured->last_name_2,
                                $source->insured->name
                            )
                            : 'Titular no disponible',
                    ]);
            }
        }

        $selectedSubdependencyId = $this->newPensioner['subdependency_id'] ?? '';
        $subdependencies = collect();

        if ($this->isOpen) {
            $subdependencies = Subdependency::query()
                ->where(function (Builder $query) use ($selectedSubdependencyId) {
                    $query->where('status', 'active');

                    if (filled($selectedSubdependencyId)) {
                        $query->orWhere('id', $selectedSubdependencyId);
                    }
                })
                ->orderBy('name')
                ->get();
        }

        $view = view('livewire.socioeconomic-benefits.pensioner-create-form', [
            'sourceResults' => $sourceResults,
            'hasSourceTypeSelected' => $hasSourceTypeSelected,
            'pensionTypes' => $pensionTypes,
            'subdependencies' => $subdependencies,
            'workRisks' => $this->isOpen && $isWorkRiskPensionType
                ? WorkRisk::query()
                    ->where('pension_type_id', $pensionTypeId)
                    ->where('status', 'active')
                    ->whereNull('deleted_at')
                    ->orderBy('name')
                    ->get()
                : collect(),
            'isWorkRiskPensionType' => $isWorkRiskPensionType,
            'states' => $this->isOpen
                ? State::query()->where('status', 'active')->orderBy('name')->get()
                : collect(),
            'counties' => $this->isOpen && filled($this->state_id)
                ? County::query()
                    ->where('state_id', $this->state_id)
                    ->where('status', 'active')
                    ->orderBy('name')
                    ->get()
                : collect(),
        ]);

        return $this->isPage
            ? $view->title('Nuevo pensionado | PIGD')->layout('layouts.app')
            : $view;
    }
}
