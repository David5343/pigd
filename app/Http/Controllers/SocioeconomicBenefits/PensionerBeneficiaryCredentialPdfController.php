<?php

namespace App\Http\Controllers\SocioeconomicBenefits;

use App\Http\Controllers\Controller;
use App\Models\SocioeconomicBenefits\CredentialPensionerBeneficiary;
use App\Services\SocioeconomicBenefits\Code128Barcode;
use App\Services\SocioeconomicBenefits\NasMediaStorage;
use App\Services\SocioeconomicBenefits\PensionerBeneficiaryCredentialPdfReadiness;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class PensionerBeneficiaryCredentialPdfController extends Controller
{
    public function show(int $beneficiaryId, int $credentialId): Response
    {
        $credential = CredentialPensionerBeneficiary::query()
            ->with('pensionerBeneficiary.pensioner')
            ->where('beneficiary_id', $beneficiaryId)
            ->findOrFail($credentialId);
        $beneficiary = $credential->pensionerBeneficiary;

        abort_unless($beneficiary && ! $beneficiary->deleted_at, 404);
        abort_if(
            app(PensionerBeneficiaryCredentialPdfReadiness::class)->errorFor($beneficiaryId, $credentialId),
            422,
            'Faltan datos o recursos necesarios para reconstruir la credencial del familiar de pensionado.'
        );

        $fullName = collect([$beneficiary->last_name_1, $beneficiary->last_name_2, $beneficiary->name])
            ->filter(fn ($part) => filled($part))
            ->implode(' ');
        $curp = filled($beneficiary->curp) ? Str::upper(trim($beneficiary->curp)) : null;
        $pensioner = $beneficiary->pensioner?->deleted_at ? null : $beneficiary->pensioner;
        $pensionerName = $pensioner
            ? collect([$pensioner->last_name_1, $pensioner->last_name_2, $pensioner->name])
                ->filter(fn ($part) => filled($part))
                ->implode(' ')
            : null;

        $photoDataUri = $this->imageDataUri(app(NasMediaStorage::class)->pensionerBeneficiaryPhotoPath($beneficiary))
            ?? $this->missingPhotoPlaceholderDataUri();
        $backgroundDataUri = $this->imageDataUri(public_path('images/credenciales/Pensionado-credencial.png'));
        $authoritySignatureDataUri = $this->imageDataUri(config('credential_media.authority_signature_path'));

        abort_if(blank($backgroundDataUri), 500, 'No se encontró el fondo de credencial para pensionados.');
        abort_if(blank($authoritySignatureDataUri), 500, 'No se encontró la firma de la autoridad.');

        return Pdf::setOption([
            'defaultFont' => 'DejaVu Sans',
            'dpi' => 150,
            'isRemoteEnabled' => false,
        ])->loadView('socioeconomic_benefits.credentials.pensioner-beneficiary', [
            'beneficiary' => $beneficiary,
            'credential' => $credential,
            'fullName' => $fullName,
            'curp' => $curp,
            'pensionerName' => $pensionerName,
            'pensionerFileNumber' => $pensioner?->file_number,
            'pensionerNoiNumber' => $pensioner?->noi_number,
            'pensionerRfc' => $pensioner?->rfc,
            'dependencyName' => CredentialPensionerBeneficiary::CREDENTIAL_DEPENDENCY,
            'photoDataUri' => $photoDataUri,
            'backgroundDataUri' => $backgroundDataUri,
            'authoritySignatureDataUri' => $authoritySignatureDataUri,
            'barcodeDataUri' => $curp ? app(Code128Barcode::class)->toDataUri($curp) : null,
        ])
            ->setPaper('letter', 'portrait')
            ->stream('credencial-familiar-pensionado-'.$credential->id.'.pdf')
            ->header('Cache-Control', 'private, no-store');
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

    private function missingPhotoPlaceholderDataUri(): string
    {
        $svg = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="400" height="480" viewBox="0 0 400 480">
    <rect width="400" height="480" fill="#f3f4f6"/>
    <circle cx="200" cy="238" r="145" fill="none" stroke="#b8b8b8" stroke-width="28"/>
    <path d="M98 340 302 136" fill="none" stroke="#b8b8b8" stroke-width="28"/>
    <g fill="#666" font-family="DejaVu Sans, sans-serif" font-size="35" font-weight="bold" text-anchor="middle">
        <text x="200" y="232">IMAGEN</text>
        <text x="200" y="278">NO</text>
        <text x="200" y="324">DISPONIBLE</text>
    </g>
</svg>
SVG;

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
