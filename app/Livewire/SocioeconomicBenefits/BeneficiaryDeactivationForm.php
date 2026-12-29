<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\Beneficiary;
use App\Models\SocioeconomicBenefits\CredentialBeneficiary;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

class BeneficiaryDeactivationForm extends Component
{
    private const MOTIVES = [
        'Acta de divorcio',
        'Defunción',
        'Solicitud del titular',
        'Terminación de concubinato',
        'Mayor de 18 años',
        'Mayor de 25 años',
    ];

    private const AGE_MOTIVES = [
        'Mayor de 18 años',
        'Mayor de 25 años',
    ];

    public bool $isOpen = false;

    #[Locked]
    public bool $isPage = false;

    public bool $showAgeConfirmation = false;

    #[Locked]
    public ?int $beneficiaryId = null;

    #[Locked]
    public string $beneficiaryName = '';

    #[Locked]
    public string $fileNumber = '';

    #[Locked]
    public string $relationship = '';

    #[Locked]
    public string $affiliateStatus = '';

    #[Locked]
    public string $birthday = '';

    #[Locked]
    public string $isStudent = 'NO';

    #[Locked]
    public string $disabledPerson = 'NO';

    public string $inactiveDate = '';

    public string $inactiveMotive = '';

    public string $inactiveReference = '';

    public ?string $saveError = null;

    public ?string $successMessage = null;

    public function mount(?int $beneficiaryId = null): void
    {
        if ($beneficiaryId !== null) {
            $this->isPage = true;
            $this->open($beneficiaryId);
        }
    }

    #[Locked]
    public bool $ageConditionAcknowledged = false;

    #[On('open-beneficiary-deactivation')]
    public function open(int $beneficiaryId): void
    {
        $this->authorizeDeactivation();
        $this->successMessage = null;

        $beneficiary = $this->eligibleBeneficiaryQuery()->findOrFail($beneficiaryId);

        $this->resetForm();
        $this->beneficiaryId = $beneficiary->id;
        $this->beneficiaryName = $this->fullName($beneficiary);
        $this->fileNumber = (string) $beneficiary->file_number;
        $this->relationship = (string) $beneficiary->relationship;
        $this->affiliateStatus = (string) $beneficiary->affiliate_status;
        $this->birthday = (string) $beneficiary->birthday;
        $this->isStudent = (string) ($beneficiary->is_student ?? 'NO');
        $this->disabledPerson = (string) ($beneficiary->disabled_person ?? 'NO');
        $this->inactiveDate = today()->toDateString();
        $this->isOpen = true;
    }

    public function close(): void
    {
        $this->resetForm();
    }

    public function cancelAgeConfirmation(): void
    {
        $this->showAgeConfirmation = false;
        $this->ageConditionAcknowledged = false;
    }

    public function confirmAgeBasedDeactivation(): void
    {
        abort_unless($this->isOpen && $this->beneficiaryId, 404);
        $this->authorizeDeactivation();

        $this->ageConditionAcknowledged = true;
        $this->showAgeConfirmation = false;
        $this->save();
    }

    public function save(): void
    {
        abort_unless($this->isOpen && $this->beneficiaryId, 404);
        $this->authorizeDeactivation();

        $validated = $this->validate([
            'inactiveDate' => ['required', 'date'],
            'inactiveMotive' => ['required', Rule::in(self::MOTIVES)],
            'inactiveReference' => ['nullable', 'string', 'max:250'],
        ], [
            'inactiveDate.required' => 'La fecha de baja es obligatoria.',
            'inactiveDate.date' => 'La fecha de baja no es válida.',
            'inactiveMotive.required' => 'Selecciona el motivo de baja.',
            'inactiveMotive.in' => 'El motivo de baja seleccionado no es válido.',
            'inactiveReference.max' => 'La referencia no puede exceder 250 caracteres.',
        ]);

        try {
            if (in_array($validated['inactiveMotive'], self::AGE_MOTIVES, true)) {
                $beneficiary = $this->eligibleBeneficiaryQuery()->findOrFail($this->beneficiaryId);
                $this->validateRelationshipMotive($beneficiary, $validated['inactiveMotive']);
                $this->validateAgeMotive($beneficiary, $validated['inactiveMotive'], $validated['inactiveDate']);

                if (
                    ! $this->ageConditionAcknowledged
                    && ($beneficiary->is_student === 'SI' || $beneficiary->disabled_person === 'SI')
                ) {
                    $this->showAgeConfirmation = true;

                    return;
                }
            }

            $message = $this->deactivateBeneficiary($validated);
            if ($this->isPage) {
                $this->successMessage = $message;
                $this->dispatch('beneficiary-deactivated-cross-tab', message: $message);
            } else {
                $this->dispatch('beneficiary-deactivated', message: $message)
                    ->to(Beneficiaries::class);
            }
            $this->close();
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::error('Error al registrar una baja directa de familiar desde la web.', [
                'beneficiary_id' => $this->beneficiaryId,
                'exception' => $exception::class,
            ]);
            $this->saveError = 'No se pudo registrar la baja. Verifica los datos e intenta nuevamente.';
        }
    }

    private function deactivateBeneficiary(array $validated): string
    {
        $beneficiaryId = $this->beneficiaryId;

        return DB::transaction(function () use ($validated, $beneficiaryId): string {
            $beneficiary = $this->eligibleBeneficiaryQuery()
                ->lockForUpdate()
                ->findOrFail($beneficiaryId);

            $this->validateRelationshipMotive($beneficiary, $validated['inactiveMotive']);

            if (in_array($validated['inactiveMotive'], self::AGE_MOTIVES, true)) {
                $this->validateAgeMotive($beneficiary, $validated['inactiveMotive'], $validated['inactiveDate']);

                if (
                    ! $this->ageConditionAcknowledged
                    && ($beneficiary->is_student === 'SI' || $beneficiary->disabled_person === 'SI')
                ) {
                    throw ValidationException::withMessages([
                        'inactiveMotive' => 'Confirma que deseas continuar con la baja pese a la condición de estudiante o discapacidad.',
                    ]);
                }
            }

            $beneficiary->inactive_date = $validated['inactiveDate'];
            $beneficiary->inactive_motive = $validated['inactiveMotive'];
            $beneficiary->inactive_reference = filled($validated['inactiveReference'] ?? null)
                ? trim($validated['inactiveReference'])
                : null;
            $beneficiary->affiliate_status = 'Baja';
            $beneficiary->modified_by = auth()->user()->email;
            $beneficiary->save();

            CredentialBeneficiary::query()
                ->where('beneficiary_id', $beneficiary->id)
                ->update([
                    'credential_status' => 'VENCIDA',
                    'expires_at' => now()->startOfDay(),
                    'modified_by' => auth()->user()->email,
                ]);

            return 'El familiar '.$beneficiary->file_number.' fue dado de baja y sus credenciales vencieron.';
        }, 3);
    }

    private function validateRelationshipMotive(Beneficiary $beneficiary, string $motive): void
    {
        if ($motive === 'Acta de divorcio' && $beneficiary->relationship !== 'Esposa') {
            throw ValidationException::withMessages([
                'inactiveMotive' => 'El motivo "Acta de divorcio" solo aplica para la relación "Esposa".',
            ]);
        }

        if ($motive === 'Terminación de concubinato' && $beneficiary->relationship !== 'Concubina') {
            throw ValidationException::withMessages([
                'inactiveMotive' => 'El motivo "Terminación de concubinato" solo aplica para la relación "Concubina".',
            ]);
        }

        if (in_array($motive, self::AGE_MOTIVES, true) && ! in_array($beneficiary->relationship, ['Hijo', 'Hija'], true)) {
            throw ValidationException::withMessages([
                'inactiveMotive' => 'Los motivos de baja por edad solo aplican para la relación Hijo o Hija.',
            ]);
        }
    }

    private function validateAgeMotive(Beneficiary $beneficiary, string $motive, string $inactiveDate): void
    {
        $threshold = $motive === 'Mayor de 18 años' ? 18 : 25;

        if (blank($beneficiary->birthday)) {
            throw ValidationException::withMessages([
                'inactiveMotive' => 'No se puede validar la edad porque el familiar no tiene fecha de nacimiento registrada.',
            ]);
        }

        $birthDate = Carbon::parse($beneficiary->birthday)->startOfDay();
        $effectiveDate = Carbon::parse($inactiveDate)->startOfDay();

        if ($birthDate->greaterThan($effectiveDate)) {
            throw ValidationException::withMessages([
                'inactiveMotive' => 'La fecha de baja no puede ser anterior a la fecha de nacimiento para validar el motivo por edad.',
            ]);
        }

        if ($birthDate->diffInYears($effectiveDate) < $threshold) {
            throw ValidationException::withMessages([
                'inactiveMotive' => 'El familiar aún no cumple la edad requerida para este motivo de baja.',
            ]);
        }
    }

    private function eligibleBeneficiaryQuery()
    {
        return Beneficiary::query()
            ->whereIn('affiliate_status', ['Activo', 'Baja por aplicar'])
            ->where('status', 'active');
    }

    private function authorizeDeactivation(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.beneficiaries.deactivate'), 403);
    }

    private function fullName(Beneficiary $beneficiary): string
    {
        return collect([$beneficiary->last_name_1, $beneficiary->last_name_2, $beneficiary->name])
            ->filter(fn ($part) => filled($part))
            ->implode(' ');
    }

    private function resetForm(): void
    {
        $this->isOpen = false;
        $this->showAgeConfirmation = false;
        $this->beneficiaryId = null;
        $this->beneficiaryName = '';
        $this->fileNumber = '';
        $this->relationship = '';
        $this->affiliateStatus = '';
        $this->birthday = '';
        $this->isStudent = 'NO';
        $this->disabledPerson = 'NO';
        $this->inactiveDate = '';
        $this->inactiveMotive = '';
        $this->inactiveReference = '';
        $this->saveError = null;
        $this->ageConditionAcknowledged = false;
        $this->resetValidation();
    }

    public function render()
    {
        $view = view('livewire.socioeconomic-benefits.beneficiary-deactivation-form', [
            'motives' => self::MOTIVES,
        ]);

        return $this->isPage
            ? $view->title('Dar de baja al familiar | PIGD')->layout('layouts.app')
            : $view;
    }
}
