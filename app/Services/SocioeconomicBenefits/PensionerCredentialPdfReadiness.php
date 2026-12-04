<?php

namespace App\Services\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\CredentialPensioner;
use Illuminate\Support\Str;
use InvalidArgumentException;

class PensionerCredentialPdfReadiness
{
    public function __construct(
        private readonly PensionerCredentialMedia $media,
        private readonly Code128Barcode $barcode,
    ) {}

    public function errorFor(int $pensionerId, int $credentialId): ?string
    {
        $credential = CredentialPensioner::query()
            ->with('pensioner')
            ->where('pensioner_id', $pensionerId)
            ->find($credentialId);

        $pensioner = $credential?->pensioner;

        if (! $pensioner || $pensioner->deleted_at) {
            return 'No se encontró la credencial del pensionado seleccionada.';
        }

        $missingData = collect([
            'número de pensión (NOI)' => $pensioner->noi_number,
            'RFC' => $pensioner->rfc,
            'CURP' => $pensioner->curp,
            'nombre' => $pensioner->name,
        ])
            ->filter(fn ($value) => blank($value))
            ->keys()
            ->all();

        if (blank($pensioner->last_name_1) && blank($pensioner->last_name_2)) {
            $missingData[] = 'al menos un apellido';
        }

        if ($missingData !== []) {
            return 'Faltan datos del pensionado necesarios para reconstruir la credencial: '
                .implode(', ', $missingData).'.';
        }

        if (! $this->media->photoDataUri($pensioner)) {
            return 'No se encontró el archivo de fotografía del pensionado. Verifica el NOI y su imagen en el NAS.';
        }

        if (! $this->media->signatureDataUri($pensioner)) {
            return 'No se encontró el archivo de firma del pensionado. Verifica el NOI y su imagen en el NAS.';
        }

        if (! $this->media->publicAssetDataUri('images/credenciales/Pensionado-credencial.png')) {
            return 'No se encontró el fondo de credencial para pensionados.';
        }

        if (! $this->media->publicAssetDataUri('images/firma_coordinador.png')) {
            return 'No se encontró la firma de la autoridad.';
        }

        try {
            $this->barcode->toDataUri(Str::upper(trim($pensioner->curp)));
        } catch (InvalidArgumentException) {
            return 'La CURP del pensionado contiene caracteres que no permiten generar el código de barras.';
        }

        return null;
    }
}
