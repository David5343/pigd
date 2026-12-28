<?php

namespace App\Services\SocioeconomicBenefits;

use App\Models\SocioeconomicBenefits\Beneficiary;
use App\Models\SocioeconomicBenefits\Insured;
use App\Models\SocioeconomicBenefits\Pensioner;
use App\Models\SocioeconomicBenefits\PensionerBeneficiary;
use Illuminate\Http\UploadedFile;
use RuntimeException;

class NasMediaStorage
{
    // Bound decoded image memory, then standardize newly captured portrait photos.
    private const MAX_UPLOAD_BYTES = 5 * 1024 * 1024;

    private const MAX_IMAGE_WIDTH = 1920;

    private const MAX_IMAGE_HEIGHT = 1920;

    private const MAX_IMAGE_PIXELS = 3_072_000;

    private const PORTRAIT_WIDTH = 400;

    private const PORTRAIT_HEIGHT = 480;

    private const MAX_PORTRAIT_BYTES = 153_600;

    private const SIGNATURE_WIDTH = 640;

    private const SIGNATURE_HEIGHT = 220;

    public function insuredPhotoPath(Insured $insured): ?string
    {
        return $this->existingPath('insured_photo_root', $insured->file_number);
    }

    public function insuredSignaturePath(Insured $insured): ?string
    {
        return $this->existingPath('insured_signature_root', $insured->file_number);
    }

    public function beneficiaryPhotoPath(Beneficiary $beneficiary): ?string
    {
        return $this->existingPath('beneficiary_photo_root', $beneficiary->file_number);
    }

    public function pensionerPhotoPath(Pensioner $pensioner): ?string
    {
        return $this->existingPath('pensioner_photo_root', $pensioner->noi_number);
    }

    public function pensionerBeneficiaryPhotoPath(PensionerBeneficiary $beneficiary): ?string
    {
        return $this->existingPath('pensioner_beneficiary_photo_root', $beneficiary->file_number);
    }

    public function pensionerSignaturePath(Pensioner $pensioner): ?string
    {
        return $this->existingPath('pensioner_signature_root', $pensioner->noi_number);
    }

    public function medicalProviderReportsRoot(): ?string
    {
        $insuredPhotoRoot = config('credential_media.insured_photo_root');

        if (! is_string($insuredPhotoRoot) || blank($insuredPhotoRoot)) {
            return null;
        }

        $root = dirname($insuredPhotoRoot).DIRECTORY_SEPARATOR.'Reporte_Servicio_Medico';

        return $this->nasRootIsAvailable($root)
            ? $root
            : null;
    }

    public function storeMedicalProviderReport(string $sourcePath, string $filename): string
    {
        if (preg_match('/^BD_Servicio_Medico_(?:Comparativas_)?\d{8}\.xlsx$/', $filename) !== 1) {
            throw new RuntimeException('El nombre del reporte del servicio médico no es válido.');
        }

        if (! is_file($sourcePath)) {
            throw new RuntimeException('No se encontró el archivo temporal del reporte.');
        }

        $root = $this->medicalProviderReportsRoot();
        if ($root === null) {
            throw new RuntimeException('La carpeta compartida del NAS no está disponible para guardar el reporte.');
        }

        $targetPath = rtrim($root, '\\/').DIRECTORY_SEPARATOR.$filename;
        $temporaryPath = rtrim($root, '\\/').DIRECTORY_SEPARATOR
            .'.pigd-medical-report-'.bin2hex(random_bytes(8)).'.tmp';

        if (! @copy($sourcePath, $temporaryPath)) {
            throw new RuntimeException('No se pudo copiar el reporte temporal a la carpeta compartida del NAS.');
        }

        if (! $this->replaceFile($temporaryPath, $targetPath)) {
            @unlink($temporaryPath);
            throw new RuntimeException('No se pudo actualizar el reporte en la carpeta compartida del NAS.');
        }

        return $targetPath;
    }

    public function insuredPhotoPathForFileNumber(?string $fileNumber): ?string
    {
        return $this->existingPath('insured_photo_root', $fileNumber);
    }

    public function beneficiaryPhotoPathForFileNumber(?string $fileNumber): ?string
    {
        return $this->existingPath('beneficiary_photo_root', $fileNumber);
    }

    public function storeInsuredPhoto(UploadedFile $photo, Insured $insured): string
    {
        return $this->storeJpeg('insured_photo_root', $insured->file_number, $photo, true);
    }

    public function storeInsuredPhotoAndPersist(
        UploadedFile $photo,
        Insured $insured,
        callable $persist
    ): string {
        return $this->storeJpeg('insured_photo_root', $insured->file_number, $photo, true, $persist);
    }

    public function storeInsuredSignature(UploadedFile $signature, Insured $insured): string
    {
        return $this->storeJpeg(
            'insured_signature_root',
            $insured->file_number,
            $signature,
            normalizeSignature: true
        );
    }

    public function storeInsuredSignatureAndPersist(
        UploadedFile $signature,
        Insured $insured,
        callable $persist
    ): string {
        return $this->storeJpeg(
            'insured_signature_root',
            $insured->file_number,
            $signature,
            false,
            $persist,
            true
        );
    }

    public function storeBeneficiaryPhoto(UploadedFile $photo, Beneficiary $beneficiary): string
    {
        return $this->storeJpeg('beneficiary_photo_root', $beneficiary->file_number, $photo, true);
    }

    public function storeBeneficiaryPhotoAndPersist(
        UploadedFile $photo,
        Beneficiary $beneficiary,
        callable $persist
    ): string {
        return $this->storeJpeg('beneficiary_photo_root', $beneficiary->file_number, $photo, true, $persist);
    }

    public function storePensionerPhoto(UploadedFile $photo, Pensioner $pensioner): string
    {
        return $this->storeJpeg('pensioner_photo_root', $pensioner->noi_number, $photo, true);
    }

    public function storePensionerPhotoAndPersist(
        UploadedFile $photo,
        Pensioner $pensioner,
        callable $persist
    ): string {
        return $this->storeJpeg('pensioner_photo_root', $pensioner->noi_number, $photo, true, $persist);
    }

    public function storePensionerBeneficiaryPhoto(UploadedFile $photo, PensionerBeneficiary $beneficiary): string
    {
        return $this->storeJpeg('pensioner_beneficiary_photo_root', $beneficiary->file_number, $photo, true);
    }

    public function storePensionerBeneficiaryPhotoAndPersist(
        UploadedFile $photo,
        PensionerBeneficiary $beneficiary,
        callable $persist
    ): string {
        return $this->storeJpeg('pensioner_beneficiary_photo_root', $beneficiary->file_number, $photo, true, $persist);
    }

    public function storePensionerSignature(UploadedFile $signature, Pensioner $pensioner): string
    {
        return $this->storeJpeg(
            'pensioner_signature_root',
            $pensioner->noi_number,
            $signature,
            normalizeSignature: true
        );
    }

    public function storePensionerSignatureAndPersist(
        UploadedFile $signature,
        Pensioner $pensioner,
        callable $persist
    ): string {
        return $this->storeJpeg(
            'pensioner_signature_root',
            $pensioner->noi_number,
            $signature,
            false,
            $persist,
            true
        );
    }

    private function existingPath(string $rootKey, ?string $fileNumber): ?string
    {
        $fileNumber = $this->safeFileNumber($fileNumber);
        $root = config('credential_media.'.$rootKey);

        if (
            $fileNumber === null
            || ! is_string($root)
            || blank($root)
            || ! $this->nasRootIsAvailable($root)
        ) {
            return null;
        }

        $path = $this->path($root, $fileNumber);

        return is_file($path) ? $path : null;
    }

    private function storeJpeg(
        string $rootKey,
        ?string $fileNumber,
        UploadedFile $upload,
        bool $normalizePortrait = false,
        ?callable $persist = null,
        bool $normalizeSignature = false
    ): string
    {
        $fileNumber = $this->safeFileNumber($fileNumber);
        $root = config('credential_media.'.$rootKey);

        if ($fileNumber === null) {
            throw new RuntimeException('El registro no tiene un folio válido para guardar el archivo en el NAS.');
        }

        if (
            ! is_string($root)
            || blank($root)
            || ! $this->nasRootIsAvailable($root)
        ) {
            throw new RuntimeException('La carpeta compartida del NAS no está disponible para escritura.');
        }

        if (! function_exists('imagecreatefromstring') || ! function_exists('imagejpeg')) {
            throw new RuntimeException('La extensión GD es necesaria para guardar las imágenes en formato JPG.');
        }

        $imageInfo = @getimagesize($upload->getPathname());
        $uploadSize = $upload->getSize();

        if (
            $imageInfo === false
            || ! isset($imageInfo[0], $imageInfo[1])
            || $imageInfo[0] < 1
            || $imageInfo[1] < 1
            || $imageInfo[0] > self::MAX_IMAGE_WIDTH
            || $imageInfo[1] > self::MAX_IMAGE_HEIGHT
            || $imageInfo[0] * $imageInfo[1] > self::MAX_IMAGE_PIXELS
            || $uploadSize === false
            || $uploadSize > self::MAX_UPLOAD_BYTES
        ) {
            throw new RuntimeException('La imagen excede el tamaño o las dimensiones permitidas.');
        }

        $source = @imagecreatefromstring($upload->get());

        if ($source === false) {
            throw new RuntimeException('No se pudo procesar la imagen recibida.');
        }

        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);
        $width = $normalizePortrait
            ? self::PORTRAIT_WIDTH
            : ($normalizeSignature ? self::SIGNATURE_WIDTH : $sourceWidth);
        $height = $normalizePortrait
            ? self::PORTRAIT_HEIGHT
            : ($normalizeSignature ? self::SIGNATURE_HEIGHT : $sourceHeight);
        $jpegImage = imagecreatetruecolor($width, $height);

        if ($jpegImage === false) {
            imagedestroy($source);
            throw new RuntimeException('No hay memoria suficiente para procesar la imagen.');
        }

        $white = imagecolorallocate($jpegImage, 255, 255, 255);
        imagefill($jpegImage, 0, 0, $white);
        if ($normalizePortrait) {
            $targetRatio = self::PORTRAIT_WIDTH / self::PORTRAIT_HEIGHT;
            $sourceRatio = $sourceWidth / $sourceHeight;
            if ($sourceRatio > $targetRatio) {
                $cropWidth = (int) round($sourceHeight * $targetRatio);
                $sourceX = (int) floor(($sourceWidth - $cropWidth) / 2);
                $sourceY = 0;
                $cropHeight = $sourceHeight;
            } else {
                $cropWidth = $sourceWidth;
                $sourceX = 0;
                $cropHeight = (int) round($sourceWidth / $targetRatio);
                $sourceY = (int) floor(($sourceHeight - $cropHeight) / 2);
            }
            imagecopyresampled(
                $jpegImage,
                $source,
                0,
                0,
                $sourceX,
                $sourceY,
                self::PORTRAIT_WIDTH,
                self::PORTRAIT_HEIGHT,
                $cropWidth,
                $cropHeight
            );
        } elseif ($normalizeSignature) {
            $scale = min(self::SIGNATURE_WIDTH / $sourceWidth, self::SIGNATURE_HEIGHT / $sourceHeight);
            $scaledWidth = max(1, (int) round($sourceWidth * $scale));
            $scaledHeight = max(1, (int) round($sourceHeight * $scale));
            $destinationX = (int) floor((self::SIGNATURE_WIDTH - $scaledWidth) / 2);
            $destinationY = (int) floor((self::SIGNATURE_HEIGHT - $scaledHeight) / 2);

            imagecopyresampled(
                $jpegImage,
                $source,
                $destinationX,
                $destinationY,
                0,
                0,
                $scaledWidth,
                $scaledHeight,
                $sourceWidth,
                $sourceHeight
            );
        } else {
            imagecopy($jpegImage, $source, 0, 0, 0, 0, $width, $height);
        }

        $contents = null;
        $encoded = false;
        for ($quality = $normalizePortrait ? 85 : 90; $quality >= ($normalizePortrait ? 70 : 80); $quality -= 5) {
            ob_start();
            $encoded = imagejpeg($jpegImage, null, $quality);
            $candidate = ob_get_clean();
            if ($encoded && is_string($candidate) && $candidate !== '') {
                $contents = $candidate;
                if (! $normalizePortrait || strlen($contents) <= self::MAX_PORTRAIT_BYTES) {
                    break;
                }
            }
        }
        imagedestroy($source);
        imagedestroy($jpegImage);

        if (
            ! $encoded
            || ! is_string($contents)
            || $contents === ''
            || ($normalizePortrait && strlen($contents) > self::MAX_PORTRAIT_BYTES)
        ) {
            throw new RuntimeException('No se pudo convertir la imagen al formato JPG.');
        }

        $targetPath = $this->path($root, $fileNumber);
        $temporaryPath = rtrim($root, '\\/').DIRECTORY_SEPARATOR
            .'.pigd-'.$fileNumber.'-'.bin2hex(random_bytes(8)).'.tmp';
        $backupPath = null;
        $bytesWritten = @file_put_contents($temporaryPath, $contents, LOCK_EX);

        if ($bytesWritten !== strlen($contents)) {
            @unlink($temporaryPath);
            throw new RuntimeException('No se pudo escribir el archivo en la carpeta compartida del NAS.');
        }

        if ($persist !== null && is_file($targetPath)) {
            $backupPath = rtrim($root, '\\/').DIRECTORY_SEPARATOR
                .'.pigd-'.$fileNumber.'-'.bin2hex(random_bytes(8)).'.bak';
            if (! @copy($targetPath, $backupPath)) {
                @unlink($temporaryPath);
                throw new RuntimeException('No se pudo respaldar la fotografía actual en el NAS.');
            }
        }

        if (! $this->replaceFile($temporaryPath, $targetPath)) {
            @unlink($temporaryPath);
            if ($backupPath !== null) {
                @unlink($backupPath);
            }
            throw new RuntimeException('No se pudo actualizar el archivo en la carpeta compartida del NAS.');
        }

        if ($persist !== null) {
            try {
                $persist($fileNumber.'.jpg');
            } catch (\Throwable $exception) {
                if ($backupPath !== null) {
                    @unlink($targetPath);
                    if (! @rename($backupPath, $targetPath)) {
                        throw new RuntimeException(
                            'Falló la base de datos y no se pudo restaurar la fotografía anterior desde el NAS.',
                            previous: $exception
                        );
                    }
                } else {
                    @unlink($targetPath);
                }

                throw $exception;
            }
        }

        if ($backupPath !== null) {
            @unlink($backupPath);
        }

        return $fileNumber.'.jpg';
    }

    private function replaceFile(string $temporaryPath, string $targetPath): bool
    {
        if (@rename($temporaryPath, $targetPath)) {
            return true;
        }

        if (! is_file($targetPath)) {
            return false;
        }

        $backupPath = $targetPath.'.pigd-backup-'.bin2hex(random_bytes(6));

        if (! @rename($targetPath, $backupPath)) {
            return false;
        }

        if (! @rename($temporaryPath, $targetPath)) {
            @rename($backupPath, $targetPath);

            return false;
        }

        @unlink($backupPath);

        return true;
    }

    private function path(string $root, string $fileNumber): string
    {
        return rtrim($root, '\\/').DIRECTORY_SEPARATOR.$fileNumber.'.jpg';
    }

    private function nasRootIsAvailable(string $root): bool
    {
        if (! is_dir($root)) {
            return false;
        }

        if (PHP_OS_FAMILY !== 'Linux') {
            return true;
        }

        $mountRoot = config('credential_media.nas_mount_root');
        $rootPath = realpath($root);
        $mountPath = is_string($mountRoot) ? realpath($mountRoot) : false;
        $rootStat = $rootPath ? @stat($rootPath) : false;
        $mountStat = $mountPath ? @stat($mountPath) : false;
        $systemStat = @stat(DIRECTORY_SEPARATOR);

        if (! $rootPath || ! $mountPath || ! $rootStat || ! $mountStat || ! $systemStat) {
            return false;
        }

        $mountPath = rtrim($mountPath, DIRECTORY_SEPARATOR);
        $isWithinMount = $rootPath === $mountPath
            || str_starts_with($rootPath, $mountPath.DIRECTORY_SEPARATOR);

        return $isWithinMount
            && $mountStat['dev'] !== $systemStat['dev']
            && $rootStat['dev'] === $mountStat['dev'];
    }

    private function safeFileNumber(?string $fileNumber): ?string
    {
        $fileNumber = trim((string) $fileNumber);

        return preg_match('/^[A-Za-z0-9_-]{1,15}$/', $fileNumber) === 1
            ? $fileNumber
            : null;
    }
}
