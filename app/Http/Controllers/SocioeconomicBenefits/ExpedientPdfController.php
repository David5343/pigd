<?php

namespace App\Http\Controllers\SocioeconomicBenefits;

use App\Http\Controllers\Controller;
use App\Models\SocioeconomicBenefits\Beneficiary;
use App\Models\SocioeconomicBenefits\Insured;
use App\Models\SocioeconomicBenefits\Pensioner;
use App\Models\SocioeconomicBenefits\PensionerBeneficiary;
use App\Services\SocioeconomicBenefits\BeneficiaryExpedientData;
use App\Services\SocioeconomicBenefits\InsuredExpedientData;
use App\Services\SocioeconomicBenefits\NasMediaStorage;
use App\Services\SocioeconomicBenefits\PensionerBeneficiaryExpedientData;
use App\Services\SocioeconomicBenefits\PensionerExpedientData;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class ExpedientPdfController extends Controller
{
    private const PDF_PERMISSIONS = [
        'insured' => 'socioeconomic-benefits.insureds.expedient.pdf',
        'beneficiary' => 'socioeconomic-benefits.beneficiaries.expedient.pdf',
        'pensioner' => 'socioeconomic-benefits.pensioners.expedient.pdf',
        'pensioner-beneficiary' => 'socioeconomic-benefits.pensioner-beneficiaries.expedient.pdf',
    ];

    public function show(string $type, int $id): Response
    {
        $permission = self::PDF_PERMISSIONS[$type] ?? null;
        abort_unless($permission && auth()->user()?->can($permission), 403);

        [$expedient, $record, $photoPermission, $name, $folioLabel, $folio, $status, $typeLabel] =
            $this->expedientFor($type, $id);

        $user = auth()->user();
        $canViewPhoto = $user?->can($photoPermission)
            || $user?->can($photoPermission.'.capture');
        $photoPath = $canViewPhoto ? $this->photoPath($type, $record) : null;

        $sections = $this->sectionsFor($type, $expedient, $user);

        return Pdf::setOption([
            'defaultFont' => 'DejaVu Sans',
            'dpi' => 150,
            'isRemoteEnabled' => false,
        ])->loadView('socioeconomic_benefits.expedients.pdf', [
            'typeLabel' => $typeLabel,
            'name' => $name ?: 'Nombre no disponible',
            'folioLabel' => $folioLabel,
            'folio' => $folio ?: 'No disponible',
            'status' => $status ?: 'Sin estatus',
            'photoDataUri' => $this->imageDataUri($photoPath),
            'leftLogoDataUri' => $this->imageDataUri(public_path('images/logo_chiapas.png')),
            'rightLogoDataUri' => $this->imageDataUri(public_path('images/gob_chiapas.png')),
            'sections' => $sections,
            'generatedAt' => now()->format('d/m/Y H:i'),
        ])
            ->setPaper('letter', 'portrait')
            ->stream("expediente-{$type}-{$id}.pdf")
            ->header('Cache-Control', 'private, no-store');
    }

    private function expedientFor(string $type, int $id): array
    {
        return match ($type) {
            'insured' => (function () use ($id): array {
                $record = Insured::findOrFail($id);
                $data = app(InsuredExpedientData::class)->forId($id);

                return [
                    $data,
                    $record,
                    'socioeconomic-benefits.insureds.photo',
                    $data['nombreTitular'],
                    'Folio de afiliación',
                    $data['folioAfiliacion'],
                    $data['estatusAfiliacion'],
                    'Titular',
                ];
            })(),
            'beneficiary' => (function () use ($id): array {
                $record = Beneficiary::findOrFail($id);
                $data = app(BeneficiaryExpedientData::class)->forId($id);

                return [
                    $data,
                    $record,
                    'socioeconomic-benefits.beneficiaries.photo',
                    $data['nombreFamiliar'],
                    'Folio de afiliación',
                    $data['folioAfiliacion'],
                    $data['estatusAfiliacion'],
                    'Familiar',
                ];
            })(),
            'pensioner' => (function () use ($id): array {
                $record = Pensioner::findOrFail($id);
                $data = app(PensionerExpedientData::class)->forId($id);

                return [
                    $data,
                    $record,
                    'socioeconomic-benefits.pensioners.photo',
                    $data['nombrePensionado'],
                    'Número de pensión (NOI)',
                    $data['noiNumber'],
                    $data['estatus'],
                    'Pensionado',
                ];
            })(),
            'pensioner-beneficiary' => (function () use ($id): array {
                $record = PensionerBeneficiary::findOrFail($id);
                $data = app(PensionerBeneficiaryExpedientData::class)->forId($id);

                return [
                    $data,
                    $record,
                    'socioeconomic-benefits.pensioner-beneficiaries.photo',
                    $data['nombreFamiliar'],
                    'Folio de afiliación',
                    $data['folioAfiliacion'],
                    $data['estatusAfiliacion'],
                    'Familiar de pensionado',
                ];
            })(),
            default => abort(404),
        };
    }

    private function photoPath(
        string $type,
        Insured|Beneficiary|Pensioner|PensionerBeneficiary $record
    ): ?string {
        $storage = app(NasMediaStorage::class);

        return match ($type) {
            'insured' => $storage->insuredPhotoPath($record),
            'beneficiary' => $storage->beneficiaryPhotoPath($record),
            'pensioner' => $storage->pensionerPhotoPath($record),
            'pensioner-beneficiary' => $storage->pensionerBeneficiaryPhotoPath($record),
            default => null,
        };
    }

    private function sectionsFor(string $type, array $data, object $user): array
    {
        $sections = match ($type) {
            'insured' => [
                $this->fieldsSection('Adscripción y afiliación', $data['datosAdscripcion']),
                $this->fieldsSection('Datos personales y contacto', $data['datosPersonales']),
                $this->fieldsSection('Domicilio', $data['datosDomicilio']),
                $user->can('socioeconomic-benefits.insureds.families.view')
                    ? $this->tableSection('Familiares vinculados', $data['familiares'], 'families')
                    : null,
                $user->can('socioeconomic-benefits.insureds.credentials.view')
                    ? $this->tableSection('Historial de credenciales', $data['credenciales'], 'credentials')
                    : null,
            ],
            'beneficiary' => [
                $this->fieldsSection('Afiliación y vínculo', $data['datosAfiliacion']),
                $this->fieldsSection('Datos personales', $data['datosPersonales']),
                $this->fieldsSection('Domicilio', $data['datosDomicilio']),
                $this->fieldsSection('Titular asociado', $data['datosTitular']),
                $user->can('socioeconomic-benefits.beneficiaries.credentials.view')
                    ? $this->tableSection('Historial de credenciales', $data['credenciales'], 'credentials')
                    : null,
            ],
            'pensioner' => [
                $this->fieldsSection('Adscripción y pensión', $data['datosAdscripcion']),
                $this->fieldsSection('Datos personales y contacto', $data['datosPersonales']),
                $this->fieldsSection('Domicilio', $data['datosDomicilio']),
                $user->can('socioeconomic-benefits.pensioners.families.view')
                    ? $this->tableSection('Familiares vinculados', $data['familiares'], 'families')
                    : null,
                $user->can('socioeconomic-benefits.pensioners.credentials.view')
                    ? $this->tableSection('Historial de credenciales', $data['credenciales'], 'credentials')
                    : null,
            ],
            'pensioner-beneficiary' => [
                $this->fieldsSection('Afiliación y vínculo', $data['datosAfiliacion']),
                $this->fieldsSection('Datos personales', $data['datosPersonales']),
                $this->fieldsSection('Domicilio', $data['datosDomicilio']),
                $this->fieldsSection('Pensionado asociado', $data['datosPensionado']),
                $user->can('socioeconomic-benefits.pensioner-beneficiaries.credentials.view')
                    ? $this->tableSection('Historial de credenciales', $data['credenciales'], 'credentials')
                    : null,
            ],
            default => [],
        };

        return array_values(array_filter($sections));
    }

    private function fieldsSection(string $title, array $fields): array
    {
        return ['title' => $title, 'fields' => $fields];
    }

    private function tableSection(string $title, array $rows, string $kind): array
    {
        $labels = $kind === 'families'
            ? [
                'nombre' => 'Nombre',
                'parentesco' => 'Parentesco',
                'folio' => 'Folio',
                'estatus' => 'Estatus',
            ]
            : [
                'numero' => 'Número',
                'emitida' => 'Fecha de emisión',
                'vigente_hasta' => 'Vigente hasta',
                'tipo_vigencia' => 'Tipo de vigencia',
                'estatus' => 'Estatus',
            ];

        return [
            'title' => $title,
            'headers' => array_values($labels),
            'rows' => array_map(
                fn (array $row): array => array_map(
                    fn (string $key): mixed => $row[$key] ?? null,
                    array_keys($labels)
                ),
                $rows
            ),
        ];
    }

    private function imageDataUri(?string $path): ?string
    {
        if (! $path || ! is_file($path)) {
            return null;
        }

        $contents = @file_get_contents($path);

        if ($contents === false) {
            return null;
        }

        $mimeType = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };

        return 'data:'.$mimeType.';base64,'.base64_encode($contents);
    }
}
