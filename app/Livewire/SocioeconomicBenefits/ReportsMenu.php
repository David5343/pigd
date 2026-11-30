<?php

namespace App\Livewire\SocioeconomicBenefits;

use Livewire\Component;

class ReportsMenu extends Component
{
    private const REPORT_PERMISSIONS = [
        'altas_titulares' => 'socioeconomic-benefits.reports.insureds-altas',
        'bajas_titulares' => 'socioeconomic-benefits.reports.insureds-bajas',
        'altas_familiares' => 'socioeconomic-benefits.reports.beneficiaries-altas',
        'bajas_familiares' => 'socioeconomic-benefits.reports.beneficiaries-bajas',
        'asegurados_adscripcion' => 'socioeconomic-benefits.reports.insureds-by-adscripcion',
        'resumen_indicadores' => 'socioeconomic-benefits.reports.kpis-overview',
    ];

    public $date_start = '';

    public $date_end = '';

    public $option = '';

    public function mount()
    {
        $this->date_start = now()->format('Y-m-d');
        $this->date_end = now()->format('Y-m-d');
    }

    public function generar()
    {
        $this->validate([
            'option' => 'required|in:altas_titulares,bajas_titulares,altas_familiares,bajas_familiares,asegurados_adscripcion,resumen_indicadores',
            'date_start' => 'required|date',
            'date_end' => 'required|date|after_or_equal:date_start',
        ]);

        abort_unless(
            auth()->user()?->can(self::REPORT_PERMISSIONS[$this->option]),
            403
        );

        switch ($this->option) {
            case 'altas_titulares':
                return $this->redirect(route('socioeconomic-benefits.reports.insureds-altas', [
                    'inicio' => $this->date_start,
                    'fin' => $this->date_end,
                ]));

            case 'bajas_titulares':
                return $this->redirect(route('socioeconomic-benefits.reports.insureds-bajas', [
                    'inicio' => $this->date_start,
                    'fin' => $this->date_end,
                ]));

            case 'altas_familiares':
                return $this->redirect(route('socioeconomic-benefits.reports.beneficiaries-altas', [
                    'inicio' => $this->date_start,
                    'fin' => $this->date_end,
                ]));
            case 'bajas_familiares':
                return $this->redirect(route('socioeconomic-benefits.reports.beneficiaries-bajas', [
                    'inicio' => $this->date_start,
                    'fin' => $this->date_end,
                ]));
            case 'asegurados_adscripcion':
                return $this->redirect(route('socioeconomic-benefits.reports.insureds-by-adscripcion', [
                    'inicio' => $this->date_start,
                    'fin' => $this->date_end,
                ]));
            case 'resumen_indicadores':
                return $this->redirect(route('socioeconomic-benefits.reports.kpis-overview', [
                    'inicio' => $this->date_start,
                    'fin' => $this->date_end,
                ]));
            default:
                $this->addError('option', 'Seleccione una opción válida.');

                return;
        }
    }

    public function render()
    {
        return view('livewire.socioeconomic-benefits.reports-menu');
    }
}
