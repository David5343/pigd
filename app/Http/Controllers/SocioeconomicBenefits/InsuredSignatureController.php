<?php

namespace App\Http\Controllers\SocioeconomicBenefits;

use App\Http\Controllers\Controller;
use App\Models\SocioeconomicBenefits\Insured;
use App\Services\SocioeconomicBenefits\NasMediaStorage;

class InsuredSignatureController extends Controller
{
    public function show(int $insuredId, NasMediaStorage $nasMediaStorage)
    {
        $titular = Insured::findOrFail($insuredId);
        $path = $nasMediaStorage->insuredSignaturePath($titular);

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
