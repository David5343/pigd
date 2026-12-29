<?php

namespace App\Livewire\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\CredentialPensioner;
use App\Models\SocioeconomicBenefits\CredentialPensionerBeneficiary;
use App\Models\SocioeconomicBenefits\Pensioner;
use App\Models\SocioeconomicBenefits\PensionerBeneficiary;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

class PensionerDeactivationForm extends Component
{
    private const MOTIVES = [
        'Fallecimiento del titular',
        'Recuperación de la capacidad laboral (en pensión por invalidez)',
        'Falta de acreditación de la Revista de Supervivencia',
        'Detección de documentos o hechos falsos (Anulación)',
        'Desaparición por más de tres meses',
    ];

    public bool $isOpen = false;

    #[Locked]
    public bool $isPage = false;

    #[Locked]
    public ?int $pensionerId = null;

    #[Locked]
    public string $pensionerName = '';

    #[Locked]
    public string $noiNumber = '';

    public string $inactiveDate = '';

    public string $inactiveMotive = '';

    public ?string $saveError = null;

    public ?string $successMessage = null;

    public function mount(?int $pensionerId = null): void
    {
        if ($pensionerId !== null) {
            $this->isPage = true;
            $this->open($pensionerId);
        }
    }

    #[On('open-pensioner-deactivation')]
    public function open(int $pensionerId): void
    {
        $this->authorizeDeactivation();

        $pensioner = Pensioner::query()
            ->whereNull('deleted_at')
            ->where('status', 'Activo')
            ->findOrFail($pensionerId);

        $this->resetForm();
        $this->pensionerId = $pensioner->id;
        $this->pensionerName = $this->fullName($pensioner);
        $this->noiNumber = (string) $pensioner->noi_number;
        $this->inactiveDate = today()->toDateString();
        $this->isOpen = true;
    }

    public function close(): void
    {
        $this->resetForm();
    }

    public function save(): void
    {
        abort_unless($this->isOpen && $this->pensionerId, 404);
        $this->authorizeDeactivation();

        $validated = $this->validate([
            'inactiveDate' => ['required', 'date'],
            'inactiveMotive' => ['required', Rule::in(self::MOTIVES)],
        ], [
            'inactiveDate.required' => 'La fecha de baja es obligatoria.',
            'inactiveDate.date' => 'La fecha de baja no es válida.',
            'inactiveMotive.required' => 'Selecciona el motivo de baja.',
            'inactiveMotive.in' => 'El motivo de baja seleccionado no es válido.',
        ]);

        try {
            $result = DB::transaction(function () use ($validated): array {
                $pensioner = Pensioner::query()
                    ->whereNull('deleted_at')
                    ->where('status', 'Activo')
                    ->lockForUpdate()
                    ->findOrFail($this->pensionerId);

                $pensioner->inactive_date = $validated['inactiveDate'];
                $pensioner->inactive_motive = $validated['inactiveMotive'];
                $pensioner->status = 'Baja';
                $pensioner->modified_by = mb_substr((string) auth()->user()?->email, 0, 55);
                $pensioner->save();

                CredentialPensioner::query()
                    ->where('pensioner_id', $pensioner->id)
                    ->update([
                        'credential_status' => 'VENCIDA',
                        'expires_at' => now()->startOfDay(),
                        'modified_by' => mb_substr((string) auth()->user()?->email, 0, 55),
                    ]);

                $beneficiaries = PensionerBeneficiary::query()
                    ->where('pensioner_id', $pensioner->id)
                    ->whereNull('deleted_at')
                    ->lockForUpdate()
                    ->get();

                foreach ($beneficiaries as $beneficiary) {
                    $beneficiary->inactive_date = $validated['inactiveDate'];
                    $beneficiary->inactive_motive = $validated['inactiveMotive'];
                    $beneficiary->affiliate_status = 'Baja';
                    $beneficiary->modified_by = mb_substr((string) auth()->user()?->email, 0, 55);
                    $beneficiary->save();
                }

                CredentialPensionerBeneficiary::query()
                    ->whereIn('beneficiary_id', $beneficiaries->modelKeys())
                    ->update([
                        'credential_status' => 'VENCIDA',
                        'expires_at' => now()->startOfDay(),
                        'modified_by' => mb_substr((string) auth()->user()?->email, 0, 55),
                    ]);

                return [
                    'name' => $this->fullName($pensioner),
                    'noi_number' => $pensioner->noi_number,
                    'beneficiary_count' => $beneficiaries->count(),
                ];
            }, 3);

            $message = $this->successMessage($result);
            if ($this->isPage) {
                $this->successMessage = $message;
                $this->dispatch('pensioner-deactivated-cross-tab', message: $message);
            } else {
                $this->dispatch('pensioner-deactivated', message: $message)
                    ->to(Pensioners::class);
            }

            $this->close();
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::error('Error al registrar la baja de pensionado desde la web.', [
                'pensioner_id' => $this->pensionerId,
                'exception' => $exception::class,
            ]);
            $this->saveError = 'No se pudo registrar la baja. Verifica los datos e intenta nuevamente.';
        }
    }

    private function successMessage(array $result): string
    {
        $name = $result['name'] ?: 'El pensionado';
        $message = "{$name} ({$result['noi_number']}) y sus credenciales fueron dados de baja.";
        $message .= $result['beneficiary_count'] > 0
            ? " También se dieron de baja {$result['beneficiary_count']} familiar(es) y sus credenciales."
            : ' No tiene familiares vinculados.';

        return $message;
    }

    private function authorizeDeactivation(): void
    {
        abort_unless(auth()->user()?->can('socioeconomic-benefits.pensioners.deactivate'), 403);
    }

    private function fullName(Pensioner $pensioner): string
    {
        return collect([$pensioner->last_name_1, $pensioner->last_name_2, $pensioner->name])
            ->filter(fn ($part) => filled($part))
            ->implode(' ');
    }

    private function resetForm(): void
    {
        $this->isOpen = false;
        $this->pensionerId = null;
        $this->pensionerName = '';
        $this->noiNumber = '';
        $this->inactiveDate = '';
        $this->inactiveMotive = '';
        $this->saveError = null;
        $this->resetValidation();
    }

    public function render()
    {
        $view = view('livewire.socioeconomic-benefits.pensioner-deactivation-form', [
            'motives' => self::MOTIVES,
        ]);

        return $this->isPage
            ? $view->title('Dar de baja al pensionado | PIGD')->layout('layouts.app')
            : $view;
    }
}
