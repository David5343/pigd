<?php

namespace App\Http\Controllers\SocioeconomicBenefits;

use App\Http\Controllers\Controller;
use App\Models\SocioeconomicBenefits\CredentialPensioner;
use App\Services\SocioeconomicBenefits\Code128Barcode;
use App\Services\SocioeconomicBenefits\PensionerCredentialMedia;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class PensionerCredentialPdfController extends Controller
{
    public function show(int $pensionerId, int $credentialId): Response
    {
        $credential = CredentialPensioner::query()
            ->with('pensioner')
            ->where('pensioner_id', $pensionerId)
            ->findOrFail($credentialId);

        $pensioner = $credential->pensioner;

        abort_unless($pensioner && ! $pensioner->deleted_at, 404);

        $fullName = collect([$pensioner->last_name_1, $pensioner->last_name_2, $pensioner->name])
            ->filter(fn ($part) => filled($part))
            ->implode(' ');
        $curp = filled($pensioner->curp) ? Str::upper(trim($pensioner->curp)) : null;

        abort_if(
            blank($pensioner->noi_number)
                || blank($pensioner->rfc)
                || blank($curp)
                || blank($pensioner->name)
                || (blank($pensioner->last_name_1) && blank($pensioner->last_name_2)),
            422,
            'Faltan datos del pensionado necesarios para reconstruir la credencial.'
        );

        $media = app(PensionerCredentialMedia::class);
        $photoDataUri = $media->photoDataUri($pensioner);
        $signatureDataUri = $media->signatureDataUri($pensioner);
        $backgroundDataUri = $media->publicAssetDataUri('images/credenciales/Pensionado-credencial.png');
        $authoritySignatureDataUri = $media->publicAssetDataUri('images/firma_coordinador.png');

        abort_if(blank($photoDataUri), 422, 'No se encontró el archivo de fotografía del pensionado.');
        abort_if(blank($signatureDataUri), 422, 'No se encontró el archivo de firma del pensionado.');
        abort_if(blank($backgroundDataUri), 500, 'No se encontró el fondo de credencial para pensionados.');
        abort_if(blank($authoritySignatureDataUri), 500, 'No se encontró la firma de la autoridad.');

        $barcodeDataUri = app(Code128Barcode::class)->toDataUri($curp);

        return Pdf::setOption([
            'defaultFont' => 'DejaVu Sans',
            'dpi' => 150,
            'isRemoteEnabled' => false,
        ])->loadView('socioeconomic_benefits.credentials.pensioner', [
            'pensioner' => $pensioner,
            'credential' => $credential,
            'fullName' => $fullName,
            'curp' => $curp,
            'dependencyName' => $credential->credential_dependency,
            'photoDataUri' => $photoDataUri,
            'signatureDataUri' => $signatureDataUri,
            'backgroundDataUri' => $backgroundDataUri,
            'authoritySignatureDataUri' => $authoritySignatureDataUri,
            'barcodeDataUri' => $barcodeDataUri,
        ])
            ->setPaper('letter', 'portrait')
            ->stream('credencial-pensionado-'.$credential->id.'.pdf')
            ->header('Cache-Control', 'private, no-store');
    }
}
