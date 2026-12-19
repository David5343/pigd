<?php

use App\Models\SocioeconomicBenefits\PensionerBeneficiary;
use App\Services\SocioeconomicBenefits\NasMediaStorage;
use Illuminate\Http\UploadedFile;

uses(Tests\TestCase::class);

it('stores the pensioner beneficiary photo under its own NAS root using the file number', function () {
    $root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'pigd-fam-pensionados-'.bin2hex(random_bytes(8));
    mkdir($root);
    config()->set('credential_media.pensioner_beneficiary_photo_root', $root);

    try {
        $beneficiary = new PensionerBeneficiary();
        $beneficiary->file_number = 'B001687';
        $storage = app(NasMediaStorage::class);

        expect($storage->storePensionerBeneficiaryPhoto(
            UploadedFile::fake()->image('captura.png', 640, 480),
            $beneficiary
        ))
            ->toBe('B001687.jpg');
        expect($storage->pensionerBeneficiaryPhotoPath($beneficiary))
            ->toBe($root.DIRECTORY_SEPARATOR.'B001687.jpg');
        $imageInfo = getimagesize($root.DIRECTORY_SEPARATOR.'B001687.jpg');
        expect($imageInfo['mime'])->toBe('image/jpeg')
            ->and($imageInfo[0])->toBe(400)
            ->and($imageInfo[1])->toBe(480)
            ->and(filesize($root.DIRECTORY_SEPARATOR.'B001687.jpg'))->toBeLessThanOrEqual(153_600);
    } finally {
        if (is_file($root.DIRECTORY_SEPARATOR.'B001687.jpg')) {
            unlink($root.DIRECTORY_SEPARATOR.'B001687.jpg');
        }
        rmdir($root);
    }
});

it('rejects uploaded images that exceed the configured pixel limits before decoding them', function () {
    $root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'pigd-fam-pensionados-'.bin2hex(random_bytes(8));
    mkdir($root);
    config()->set('credential_media.pensioner_beneficiary_photo_root', $root);

    try {
        $beneficiary = new PensionerBeneficiary();
        $beneficiary->file_number = 'B001687';

        app(NasMediaStorage::class)->storePensionerBeneficiaryPhoto(
            UploadedFile::fake()->image('captura.png', 1920, 1920),
            $beneficiary
        );
    } finally {
        rmdir($root);
    }
})->throws(RuntimeException::class, 'La imagen excede el tamaño o las dimensiones permitidas.');

it('does not use an invalid or missing file number as a photo name', function () {
    $beneficiary = new PensionerBeneficiary();
    $beneficiary->file_number = '../B001687';
    $storage = app(NasMediaStorage::class);

    expect($storage->pensionerBeneficiaryPhotoPath($beneficiary))->toBeNull();

    $storage->storePensionerBeneficiaryPhoto(UploadedFile::fake()->image('captura.png'), $beneficiary);
})->throws(RuntimeException::class);
