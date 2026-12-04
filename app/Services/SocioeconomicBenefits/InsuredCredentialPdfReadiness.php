<?php

namespace App\Services\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\CredentialInsured;
use Illuminate\Support\Str;
use InvalidArgumentException;

class InsuredCredentialPdfReadiness
{
    public function __construct(
        private readonly InsuredCredentialMedia $media,
        private readonly Code128Barcode $barcode,
    ) {}

    public function errorFor(int $insuredId, int $credentialId): ?string
    {
        $credential = CredentialInsured::query()
            ->with(['insured.subdependency.dependency'])
            ->where('insured_id', $insuredId)
            ->find($credentialId);

        if (! $credential?->insured) {
            return 'No se encontró la credencial del titular seleccionada.';
        }

        $insured = $credential->insured;
        $missingData = collect([
            'folio de afiliación' => $insured->file_number,
            'RFC' => $insured->rfc,
            'CURP' => $insured->curp,
            'nombre' => $insured->name,
            'tipo de sangre' => $insured->blood_type,
            'dependencia' => $insured->subdependency?->dependency?->name,
        ])
            ->filter(fn ($value) => blank($value))
            ->keys()
            ->all();

        if (blank($insured->last_name_1) && blank($insured->last_name_2)) {
            $missingData[] = 'al menos un apellido';
        }

        if ($missingData !== []) {
            return 'Faltan datos del titular necesarios para reconstruir la credencial: '
                .implode(', ', $missingData).'.';
        }

        if (! $this->media->photoDataUri($insured)) {
            return 'No se encontró el archivo de fotografía del titular. Verifica el folio de afiliación y su imagen en el NAS.';
        }

        if (! $this->media->signatureDataUri($insured)) {
            return 'No se encontró el archivo de firma del titular. Verifica el folio de afiliación y su imagen en el NAS.';
        }

        if (! $this->media->publicAssetDataUri('images/credenciales/Titular-credencial.png')) {
            return 'No se encontró el fondo de credencial para titulares.';
        }

        if (! $this->media->publicAssetDataUri('images/firma_coordinador.png')) {
            return 'No se encontró la firma de la autoridad.';
        }

        try {
            $this->barcode->toDataUri(Str::upper(trim($insured->curp)));
        } catch (InvalidArgumentException) {
            return 'La CURP del titular contiene caracteres que no permiten generar el código de barras.';
        }

        return null;
    }
}
