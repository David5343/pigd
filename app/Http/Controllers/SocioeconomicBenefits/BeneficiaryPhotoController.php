<?php

namespace App\Http\Controllers\SocioeconomicBenefits;

use App\Http\Controllers\Controller;
use App\Models\SocioeconomicBenefits\Beneficiary;
use App\Services\SocioeconomicBenefits\NasMediaStorage;

class BeneficiaryPhotoController extends Controller
{
    public function show(int $beneficiaryId, NasMediaStorage $nasMediaStorage)
    {
        $beneficiary = Beneficiary::findOrFail($beneficiaryId);
        $path = $nasMediaStorage->beneficiaryPhotoPath($beneficiary);

        abort_unless($path, 404);
        $stream = @fopen($path, 'rb');

        abort_unless($stream !== false, 404);

        return response()->stream(static function () use ($stream): void {
            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
