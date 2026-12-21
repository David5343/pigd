<?php

use App\Models\SocioeconomicBenefits\Insured;
use App\Services\SocioeconomicBenefits\NasMediaStorage;
use Illuminate\Http\UploadedFile;

uses(Tests\TestCase::class);

it('restores the previous insured photo when persisting the database change fails', function () {
    $root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'pigd-titulares-'.bin2hex(random_bytes(8));
    mkdir($root);
    config()->set('credential_media.insured_photo_root', $root);

    $target = $root.DIRECTORY_SEPARATOR.'T001.jpg';
    $previousPhoto = 'contenido-de-foto-anterior-de-prueba';
    file_put_contents($target, $previousPhoto);

    try {
        $insured = new Insured();
        $insured->file_number = 'T001';

        expect(fn () => app(NasMediaStorage::class)->storeInsuredPhotoAndPersist(
            UploadedFile::fake()->image('captura.png', 640, 480),
            $insured,
            fn () => throw new RuntimeException('Fallo simulado de base de datos.')
        ))->toThrow(RuntimeException::class, 'Fallo simulado de base de datos.');

        expect(file_get_contents($target))->toBe($previousPhoto)
            ->and(glob($root.DIRECTORY_SEPARATOR.'.pigd-*'))->toBe([]);
    } finally {
        if (is_file($target)) {
            unlink($target);
        }
        foreach (glob($root.DIRECTORY_SEPARATOR.'.pigd-*') ?: [] as $temporaryFile) {
            unlink($temporaryFile);
        }
        rmdir($root);
    }
});
