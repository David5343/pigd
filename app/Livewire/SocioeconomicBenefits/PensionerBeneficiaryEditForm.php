<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\PensionerBeneficiary;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

class PensionerBeneficiaryEditForm extends Component
{
    public bool $isOpen = false;

    #[Locked]
    public bool $isPage = false;

    #[Locked]
    public ?int $beneficiaryId = null;

    #[Locked]
    public ?int $pensionerId = null;

    #[Locked]
    public ?array $selectedPensioner = null;

    #[Locked]
    public string $file_number = '';

    #[Locked]
    public string $affiliate_status = '';

    public string $start_date = '';

    public string $last_name_1 = '';

    public string $last_name_2 = '';

    public bool $sin_apellido_paterno = false;

    public bool $sin_apellido_materno = false;

    public bool $is_newborn = false;

    public string $name = '';

    public string $birthday = '';

    public string $sex = '';

    public string $rfc = '';

    public string $curp = '';

    public string $disabled_person = '';

    public string $relationship = '';

    public string $is_student = 'NO';

    public string $address = '';

    public string $observations = '';

    public ?string $saveError = null;

    public ?string $successMessage = null;

    public function mount(?int $beneficiaryId = null): void
    {
        if ($beneficiaryId !== null) {
            $this->isPage = true;
            $this->open($beneficiaryId);
        }
    }

    #[On('open-pensioner-beneficiary-edit-form')]
    public function open(int $beneficiaryId): void
    {
        $this->authorizeFamilyEdit();

        $beneficiary = PensionerBeneficiary::query()
            ->whereNull('deleted_at')
            ->where('affiliate_status', 'Activo')
            ->where('status', 'active')
            ->with('pensioner')
            ->findOrFail($beneficiaryId);

        $this->beneficiaryId = $beneficiary->id;
        $this->pensionerId = $beneficiary->pensioner_id;
        $this->selectedPensioner = $beneficiary->pensioner ? [
            'name' => collect([
                $beneficiary->pensioner->last_name_1,
                $beneficiary->pensioner->last_name_2,
                $beneficiary->pensioner->name,
            ])->filter(fn ($part) => filled($part))->implode(' '),
            'noi_number' => $beneficiary->pensioner->noi_number,
            'file_number' => $beneficiary->pensioner->file_number,
        ] : null;
        $this->file_number = $beneficiary->file_number ?? '';
        $this->affiliate_status = $beneficiary->affiliate_status ?? '';
        $this->start_date = $beneficiary->start_date ?? '';
        $this->last_name_1 = $beneficiary->last_name_1 ?? '';
        $this->last_name_2 = $beneficiary->last_name_2 ?? '';
        $this->sin_apellido_paterno = blank($beneficiary->last_name_1);
        $this->sin_apellido_materno = blank($beneficiary->last_name_2);
        $this->is_newborn = $beneficiary->allowsCredentialWithoutCurp();
        $this->name = $beneficiary->name ?? '';
        $this->birthday = $beneficiary->birthday ?? '';
        $this->sex = $beneficiary->sex ?? '';
        $this->rfc = $beneficiary->rfc ?? '';
        $this->curp = $beneficiary->curp ?? '';
        $this->disabled_person = $beneficiary->disabled_person ?? '';
        $this->relationship = $beneficiary->relationship ?? '';
        $this->is_student = $beneficiary->is_student ?? 'NO';
        $this->address = $beneficiary->address ?? '';
        $this->observations = $beneficiary->observations ?? '';
        $this->saveError = null;
        $this->successMessage = null;
        $this->resetValidation();
        $this->isOpen = true;
    }

    public function updated(string $property): void
    {
        $surnameByMissingFlag = [
            'sin_apellido_paterno' => 'last_name_1',
            'sin_apellido_materno' => 'last_name_2',
        ];

        if (isset($surnameByMissingFlag[$property]) && $this->{$property}) {
            $surnameProperty = $surnameByMissingFlag[$property];
            $this->{$surnameProperty} = '';
            $this->resetValidation($surnameProperty);
        }

        if ($property === 'is_newborn') {
            if ($this->is_newborn) {
                $this->name = 'R/N';
                $this->curp = '';
            } elseif ($this->name === 'R/N') {
                $this->name = '';
            }

            $this->resetValidation('name');
            $this->resetValidation('curp');
        }

        if (
            $property === 'relationship'
            && $this->is_newborn
            && ! in_array($this->relationship, ['Hijo', 'Hija'], true)
        ) {
            $this->is_newborn = false;
            $this->name = '';
            $this->curp = '';
            $this->resetValidation('name');
            $this->resetValidation('curp');
        }
    }

    public function saveChanges(): void
    {
        $this->authorizeFamilyEdit();
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioner-beneficiaries.update'), 403);
        abort_unless($this->isOpen && $this->beneficiaryId && $this->pensionerId, 404);
        $this->saveError = null;

        if (! Schema::hasColumn('pensioner_beneficiaries', 'is_student')) {
            $this->saveError = 'La base de datos necesita actualizarse antes de editar familiares de pensionados.';

            return;
        }

        $validated = $this->validate([
            'sin_apellido_paterno' => ['boolean'],
            'sin_apellido_materno' => ['boolean'],
            'is_newborn' => ['boolean'],
            'start_date' => ['required', 'date'],
            'last_name_1' => ['nullable', 'string', 'max:25'],
            'last_name_2' => ['nullable', 'string', 'max:25'],
            'name' => $this->is_newborn
                ? ['required', 'string', Rule::in(['R/N'])]
                : ['required', 'string', 'min:2', 'max:45'],
            'birthday' => ['nullable', 'date'],
            'sex' => ['required', Rule::in(['Hombre', 'Mujer'])],
            'rfc' => ['nullable', 'string', 'max:15', 'alpha_num:ascii'],
            'curp' => $this->is_newborn
                ? ['nullable', 'string', 'size:18', 'alpha_num:ascii', Rule::unique('pensioner_beneficiaries', 'curp')->ignore($this->beneficiaryId)->where('affiliate_status', 'Activo')]
                : ['required', 'string', 'size:18', 'alpha_num:ascii', Rule::unique('pensioner_beneficiaries', 'curp')->ignore($this->beneficiaryId)->where('affiliate_status', 'Activo')],
            'disabled_person' => ['required', Rule::in(['SI', 'NO'])],
            'relationship' => ['required', Rule::in(['Padre', 'Madre', 'Esposa', 'Hijo', 'Hija', 'Concubina'])],
            'is_student' => ['required', Rule::in(['SI', 'NO'])],
            'address' => ['nullable', 'string', 'max:255'],
            'observations' => ['nullable', 'string', 'max:255'],
        ], [
            'start_date.required' => 'La fecha de ingreso es obligatoria.',
            'name.required' => 'El nombre es obligatorio, excepto al registrar un recién nacido.',
            'name.in' => 'Los recién nacidos deben registrarse con el nombre R/N.',
            'sex.required' => 'Selecciona el sexo.',
            'sex.in' => 'El sexo seleccionado no es válido.',
            'curp.required' => 'La CURP es obligatoria, excepto al registrar un recién nacido.',
            'curp.size' => 'La CURP debe contener exactamente 18 caracteres.',
            'curp.unique' => 'Ya existe un familiar de pensionado activo con esa CURP.',
            'disabled_person.required' => 'Indica si el familiar tiene alguna discapacidad.',
            'relationship.required' => 'Selecciona el parentesco.',
            'relationship.in' => 'El parentesco seleccionado no es válido.',
            'is_student.in' => 'Selecciona SI o NO para indicar si es estudiante.',
        ]);

        $this->validateSurnames();

        if ($this->is_newborn && ! in_array($validated['relationship'], ['Hijo', 'Hija'], true)) {
            throw ValidationException::withMessages([
                'relationship' => 'La opción de recién nacido solo aplica para hijos e hijas.',
            ]);
        }

        try {
            $beneficiaryId = $this->beneficiaryId;
            $pensionerId = $this->pensionerId;

            $beneficiary = DB::transaction(function () use ($validated, $beneficiaryId, $pensionerId): PensionerBeneficiary {
                $beneficiary = PensionerBeneficiary::query()
                    ->whereNull('deleted_at')
                    ->where('affiliate_status', 'Activo')
                    ->where('status', 'active')
                    ->lockForUpdate()
                    ->findOrFail($beneficiaryId);

                if ((int) $beneficiary->pensioner_id !== $pensionerId) {
                    abort(404);
                }

                if (! $this->is_newborn) {
                    $this->assertFullNameIsAvailable($pensionerId, $validated, $beneficiaryId);
                }
                $this->assertRelationshipIsAvailable($pensionerId, $validated['relationship'], $beneficiaryId);

                $beneficiary->start_date = $validated['start_date'];
                $beneficiary->last_name_1 = $this->sin_apellido_paterno
                    ? null
                    : Str::squish($validated['last_name_1']);
                $beneficiary->last_name_2 = $this->sin_apellido_materno
                    ? null
                    : (filled($validated['last_name_2'] ?? null)
                        ? Str::squish($validated['last_name_2'])
                        : null);
                $beneficiary->name = $this->is_newborn ? 'R/N' : Str::squish($validated['name']);
                $beneficiary->birthday = filled($validated['birthday'] ?? null) ? $validated['birthday'] : null;
                $beneficiary->sex = $validated['sex'];
                $beneficiary->rfc = filled($validated['rfc'] ?? null)
                    ? mb_strtoupper(trim($validated['rfc']))
                    : null;
                $beneficiary->curp = filled($validated['curp'] ?? null)
                    ? mb_strtoupper(trim($validated['curp']))
                    : null;
                $beneficiary->disabled_person = $validated['disabled_person'];
                $beneficiary->relationship = $validated['relationship'];
                $beneficiary->is_student = $validated['is_student'];
                $beneficiary->address = filled($validated['address'] ?? null) ? trim($validated['address']) : null;
                $beneficiary->observations = filled($validated['observations'] ?? null) ? trim($validated['observations']) : null;
                $beneficiary->modified_by = auth()->user()->email;
                $beneficiary->save();

                return $beneficiary;
            }, 3);

            $message = 'Los datos del familiar '.$beneficiary->file_number.' se actualizaron correctamente.';

            if ($this->isPage) {
                $this->successMessage = $message;
                $this->dispatch('pensioner-beneficiary-updated-cross-tab', message: $message);
            } else {
                $this->dispatch('pensioner-beneficiary-updated', message: $message)
                    ->to(PensionerBeneficiaries::class);
                $this->close();
            }
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (QueryException $exception) {
            Log::error('Error al editar familiar de pensionado.', [
                'exception' => $exception::class,
                'sql_state' => $exception->errorInfo[0] ?? null,
            ]);
            $this->saveError = 'No se pudieron guardar los cambios. Verifica los datos e intenta nuevamente.';
        } catch (Throwable $exception) {
            Log::error('Error inesperado al editar familiar de pensionado.', [
                'exception' => $exception::class,
            ]);
            $this->saveError = 'Ocurrió un error al guardar los cambios. Intenta nuevamente.';
        }
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->beneficiaryId = null;
        $this->pensionerId = null;
        $this->selectedPensioner = null;
        $this->file_number = '';
        $this->affiliate_status = '';
        $this->start_date = '';
        $this->last_name_1 = '';
        $this->last_name_2 = '';
        $this->sin_apellido_paterno = false;
        $this->sin_apellido_materno = false;
        $this->is_newborn = false;
        $this->name = '';
        $this->birthday = '';
        $this->sex = '';
        $this->rfc = '';
        $this->curp = '';
        $this->disabled_person = '';
        $this->relationship = '';
        $this->is_student = 'NO';
        $this->address = '';
        $this->observations = '';
        $this->saveError = null;
        $this->successMessage = null;
        $this->resetValidation();
    }

    private function assertRelationshipIsAvailable(int $pensionerId, string $relationship, int $exceptId): void
    {
        $existingRelationships = match ($relationship) {
            'Padre', 'Madre' => [$relationship],
            'Esposa', 'Concubina' => ['Esposa', 'Concubina'],
            default => [],
        };

        if ($existingRelationships === []) {
            return;
        }

        $alreadyExists = PensionerBeneficiary::query()
            ->where('pensioner_id', $pensionerId)
            ->where('affiliate_status', 'Activo')
            ->where('id', '<>', $exceptId)
            ->whereIn('relationship', $existingRelationships)
            ->exists();

        if ($alreadyExists) {
            $message = match ($relationship) {
                'Padre' => 'Este pensionado ya tiene un padre registrado.',
                'Madre' => 'Este pensionado ya tiene una madre registrada.',
                default => 'Este pensionado ya tiene registrada una esposa o concubina.',
            };
            throw ValidationException::withMessages(['relationship' => $message]);
        }
    }

    private function assertFullNameIsAvailable(int $pensionerId, array $validated, int $exceptId): void
    {
        $lastName1 = $this->sin_apellido_paterno ? '' : Str::squish((string) ($validated['last_name_1'] ?? ''));
        $lastName2 = $this->sin_apellido_materno ? '' : Str::squish((string) ($validated['last_name_2'] ?? ''));
        $name = Str::squish($validated['name']);

        $alreadyExists = PensionerBeneficiary::query()
            ->where('pensioner_id', $pensionerId)
            ->where('id', '<>', $exceptId)
            ->whereRaw("LOWER(TRIM(COALESCE(last_name_1, ''))) = LOWER(?)", [$lastName1])
            ->whereRaw("LOWER(TRIM(COALESCE(last_name_2, ''))) = LOWER(?)", [$lastName2])
            ->whereRaw("LOWER(TRIM(COALESCE(name, ''))) = LOWER(?)", [$name])
            ->exists();

        if ($alreadyExists) {
            throw ValidationException::withMessages([
                'name' => 'Ya existe un familiar con ese nombre completo vinculado a este pensionado.',
            ]);
        }
    }

    private function validateSurnames(): void
    {
        foreach ([
            'last_name_1' => [$this->last_name_1, $this->sin_apellido_paterno, 'paterno'],
            'last_name_2' => [$this->last_name_2, $this->sin_apellido_materno, 'materno'],
        ] as $field => [$surname, $isMissing, $label]) {
            if ($isMissing) {
                continue;
            }

            $length = mb_strlen(trim((string) $surname));
            if ($length < 2 || $length > 25) {
                throw ValidationException::withMessages([
                    $field => $length === 0
                        ? "Indica el apellido {$label} o marca la opción «Sin apellido»."
                        : 'El apellido debe tener entre 2 y 25 caracteres.',
                ]);
            }
        }
    }

    private function authorizeFamilyEdit(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioner-beneficiaries.edit'), 403);
    }

    public function render()
    {
        if ($this->isOpen) {
            $this->authorizeFamilyEdit();
        }

        $view = view('livewire.socioeconomic-benefits.pensioner-beneficiary-edit-form');

        return $this->isPage
            ? $view->title('Editar familiar | PIGD')->layout('layouts.app')
            : $view;
    }
}
