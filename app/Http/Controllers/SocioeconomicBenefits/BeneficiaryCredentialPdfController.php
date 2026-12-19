<?php

namespace App\Http\Controllers\SocioeconomicBenefits;

use App\Http\Controllers\Controller;
use App\Models\SocioeconomicBenefits\CredentialBeneficiary;
use App\Services\SocioeconomicBenefits\Code128Barcode;
use App\Services\SocioeconomicBenefits\NasMediaStorage;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class BeneficiaryCredentialPdfController extends Controller
{
    public function show(int $beneficiaryId, int $credentialId): Response
    {
        $credential = CredentialBeneficiary::query()
            ->with(['beneficiary.insured.subdependency.dependency'])
            ->where('beneficiary_id', $beneficiaryId)
            ->findOrFail($credentialId);

        $beneficiary = $credential->beneficiary;

        abort_unless($beneficiary, 404);

        $fullName = collect([$beneficiary->last_name_1, $beneficiary->last_name_2, $beneficiary->name])
            ->filter(fn ($part) => filled($part))
            ->implode(' ');

        abort_if(
            blank($beneficiary->file_number)
                || blank($fullName),
            422,
            'Faltan datos del familiar necesarios para reconstruir la credencial.'
        );

        $media = app(NasMediaStorage::class);
        $photoDataUri = $this->imageDataUri($media->beneficiaryPhotoPath($beneficiary))
            ?? $this->missingPhotoPlaceholderDataUri();
        $backgroundDataUri = $this->imageDataUri(public_path('images/credenciales/Familiar-credencial.png'));
        $authoritySignatureDataUri = $this->imageDataUri(config('credential_media.authority_signature_path'));

        abort_if(blank($photoDataUri), 500, 'No se encontró la imagen temporal para la credencial familiar.');
        abort_if(blank($backgroundDataUri), 500, 'No se encontró el fondo de credencial para familiares.');
        abort_if(blank($authoritySignatureDataUri), 500, 'No se encontró la firma de la autoridad.');

        $insured = $beneficiary->insured;
        $insuredName = $insured
            ? collect([$insured->last_name_1, $insured->last_name_2, $insured->name])
                ->filter(fn ($part) => filled($part))
                ->implode(' ')
            : null;
        $dependencyName = $insured?->subdependency?->dependency?->name;
        $insuredRfc = $insured?->rfc;
        $curp = filled($beneficiary->curp)
            ? Str::upper(trim($beneficiary->curp))
            : null;

        abort_if(
            blank($curp) && ! $beneficiary->allowsCredentialWithoutCurp(),
            422,
            'La CURP es obligatoria para reconstruir la credencial, excepto para un recién nacido registrado como R/N con parentesco Hijo o Hija.'
        );

        $barcodeDataUri = $curp
            ? app(Code128Barcode::class)->toDataUri($curp)
            : null;

        return Pdf::setOption([
            'defaultFont' => 'DejaVu Sans',
            'dpi' => 150,
            'isRemoteEnabled' => false,
        ])->loadView('socioeconomic_benefits.credentials.beneficiary', [
            'beneficiary' => $beneficiary,
            'credential' => $credential,
            'fullName' => $fullName,
            'curp' => $curp,
            'insuredName' => $insuredName,
            'insuredFileNumber' => $insured?->file_number,
            'insuredRfc' => $insuredRfc,
            'dependencyName' => $dependencyName,
            'photoDataUri' => $photoDataUri,
            'backgroundDataUri' => $backgroundDataUri,
            'authoritySignatureDataUri' => $authoritySignatureDataUri,
            'barcodeDataUri' => $barcodeDataUri,
        ])
            ->setPaper('letter', 'portrait')
            ->stream('credencial-familiar-'.$credential->id.'.pdf')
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
