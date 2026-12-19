<?php

namespace App\Services\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\Insured;

class InsuredCredentialMedia
{
    public function __construct(private readonly NasMediaStorage $nasMediaStorage) {}

    public function photoDataUri(Insured $insured): ?string
    {
        return $this->dataUri($this->photoPath($insured));
    }

    public function signatureDataUri(Insured $insured): ?string
    {
        return $this->dataUri($this->signaturePath($insured));
    }

    public function hasPhoto(Insured $insured): bool
    {
        return $this->photoPath($insured) !== null;
    }

    public function hasSignature(Insured $insured): bool
    {
        return $this->signaturePath($insured) !== null;
    }

    public function photoPath(Insured $insured): ?string
    {
        return $this->nasMediaStorage->insuredPhotoPath($insured);
    }

    public function signaturePath(Insured $insured): ?string
    {
        return $this->nasMediaStorage->insuredSignaturePath($insured);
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
