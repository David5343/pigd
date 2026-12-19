<?php

namespace App\Services\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\Pensioner;

class PensionerCredentialMedia
{
    public function __construct(private readonly NasMediaStorage $nasMediaStorage) {}

    public function photoDataUri(Pensioner $pensioner): ?string
    {
        return $this->dataUri($this->nasMediaStorage->pensionerPhotoPath($pensioner));
    }

    public function signatureDataUri(Pensioner $pensioner): ?string
    {
        return $this->dataUri($this->nasMediaStorage->pensionerSignaturePath($pensioner));
    }

    public function publicAssetDataUri(string $relativePath): ?string
    {
        $path = public_path($relativePath);

        return $this->dataUri(is_file($path) ? $path : null);
    }

    public function authoritySignatureDataUri(): ?string
    {
        $path = config('credential_media.authority_signature_path');

        return $this->dataUri(is_string($path) && is_file($path) ? $path : null);
    }

    private function dataUri(?string $path): ?string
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
