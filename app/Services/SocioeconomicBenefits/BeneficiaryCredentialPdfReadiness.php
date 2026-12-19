<?php

namespace App\Services\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\CredentialBeneficiary;
use Illuminate\Support\Str;
use InvalidArgumentException;

class BeneficiaryCredentialPdfReadiness
{
    public function __construct(private readonly Code128Barcode $barcode) {}

    public function errorFor(int $beneficiaryId, int $credentialId): ?string
    {
        $credential = CredentialBeneficiary::query()
            ->with(['beneficiary.insured.subdependency.dependency'])
            ->where('beneficiary_id', $beneficiaryId)
            ->find($credentialId);

        if (! $credential?->beneficiary) {
            return 'No se encontró la credencial del familiar seleccionada.';
        }

        $beneficiary = $credential->beneficiary;
        $fullName = collect([$beneficiary->last_name_1, $beneficiary->last_name_2, $beneficiary->name])
            ->filter(fn ($part) => filled($part))
            ->implode(' ');

        if (blank($beneficiary->file_number) || blank($fullName)) {
            return 'Faltan datos del familiar necesarios para reconstruir la credencial: '
                .implode(', ', array_filter([
                    blank($beneficiary->file_number) ? 'folio de afiliación' : null,
                    blank($fullName) ? 'nombre' : null,
                ])).'.';
        }

        $curp = filled($beneficiary->curp)
            ? Str::upper(trim($beneficiary->curp))
            : null;

        if (blank($curp) && ! $beneficiary->allowsCredentialWithoutCurp()) {
            return 'La CURP es obligatoria para reconstruir la credencial, excepto para un recién nacido registrado como R/N con parentesco Hijo o Hija.';
        }

        if (! is_file(public_path('images/credenciales/Familiar-credencial.png'))) {
            return 'No se encontró el fondo de credencial para familiares.';
        }

        $authoritySignaturePath = config('credential_media.authority_signature_path');
        if (! is_string($authoritySignaturePath) || ! is_file($authoritySignaturePath)) {
            return 'No se encontró la firma de la autoridad.';
        }

        if ($curp) {
            try {
                $this->barcode->toDataUri($curp);
            } catch (InvalidArgumentException) {
                return 'La CURP del familiar contiene caracteres que no permiten generar el código de barras.';
            }
        }

        return null;
    }
}
