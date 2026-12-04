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
        return $this->storeJpeg('insured_photo_root', $insured->file_number, $photo);
    }

    public function storeInsuredSignature(UploadedFile $signature, Insured $insured): string
    {
        return $this->storeJpeg('insured_signature_root', $insured->file_number, $signature);
    }

    public function storeBeneficiaryPhoto(UploadedFile $photo, Beneficiary $beneficiary): string
    {
        return $this->storeJpeg('beneficiary_photo_root', $beneficiary->file_number, $photo);
    }

    public function storePensionerPhoto(UploadedFile $photo, Pensioner $pensioner): string
    {
        return $this->storeJpeg('pensioner_photo_root', $pensioner->noi_number, $photo);
    }

    public function storePensionerBeneficiaryPhoto(UploadedFile $photo, PensionerBeneficiary $beneficiary): string
    {
        return $this->storeJpeg('pensioner_beneficiary_photo_root', $beneficiary->file_number, $photo);
    }

    public function storePensionerSignature(UploadedFile $signature, Pensioner $pensioner): string
    {
        return $this->storeJpeg('pensioner_signature_root', $pensioner->noi_number, $signature);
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

    private function storeJpeg(string $rootKey, ?string $fileNumber, UploadedFile $upload): string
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

        $source = @imagecreatefromstring($upload->get());

        if ($source === false) {
            throw new RuntimeException('No se pudo procesar la imagen recibida.');
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $jpegImage = imagecreatetruecolor($width, $height);

        if ($jpegImage === false) {
            imagedestroy($source);
            throw new RuntimeException('No hay memoria suficiente para procesar la imagen.');
        }

        $white = imagecolorallocate($jpegImage, 255, 255, 255);
        imagefill($jpegImage, 0, 0, $white);
        imagecopy($jpegImage, $source, 0, 0, 0, 0, $width, $height);

        ob_start();
        $encoded = imagejpeg($jpegImage, null, 90);
        $contents = ob_get_clean();
        imagedestroy($source);
        imagedestroy($jpegImage);

        if (! $encoded || ! is_string($contents) || $contents === '') {
            throw new RuntimeException('No se pudo convertir la imagen al formato JPG.');
        }

        $targetPath = $this->path($root, $fileNumber);
        $temporaryPath = rtrim($root, '\\/').DIRECTORY_SEPARATOR
            .'.pigd-'.$fileNumber.'-'.bin2hex(random_bytes(8)).'.tmp';
        $bytesWritten = @file_put_contents($temporaryPath, $contents, LOCK_EX);

        if ($bytesWritten !== strlen($contents)) {
            @unlink($temporaryPath);
            throw new RuntimeException('No se pudo escribir el archivo en la carpeta compartida del NAS.');
        }

        if (! $this->replaceFile($temporaryPath, $targetPath)) {
            @unlink($temporaryPath);
            throw new RuntimeException('No se pudo actualizar el archivo en la carpeta compartida del NAS.');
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
