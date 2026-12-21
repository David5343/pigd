<?php

use App\Models\SocioeconomicBenefits\Beneficiary;
use App\Models\SocioeconomicBenefits\Insured;
use App\Models\SocioeconomicBenefits\Pensioner;
use App\Models\SocioeconomicBenefits\PensionerBeneficiary;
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

it('restores the previous photo for every non-insured beneficiary type when persistence fails', function () {
    $root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'pigd-beneficiarios-'.bin2hex(random_bytes(8));
    mkdir($root);
    $cases = [
        ['beneficiary_photo_root', 'storeBeneficiaryPhotoAndPersist', Beneficiary::class, 'F002'],
        ['pensioner_photo_root', 'storePensionerPhotoAndPersist', Pensioner::class, 'P002'],
        [
            'pensioner_beneficiary_photo_root',
            'storePensionerBeneficiaryPhotoAndPersist',
            PensionerBeneficiary::class,
            'FP003',
        ],
    ];
    $createdPaths = [];

    try {
        foreach ($cases as [$rootKey, $method, $modelClass, $identifier]) {
            config()->set('credential_media.'.$rootKey, $root);
            $record = new $modelClass();
            if ($modelClass === Pensioner::class) {
                $record->noi_number = $identifier;
            } else {
                $record->file_number = $identifier;
            }

            $target = $root.DIRECTORY_SEPARATOR.$identifier.'.jpg';
            $previousPhoto = 'foto-anterior-'.$identifier;
            file_put_contents($target, $previousPhoto);
            $createdPaths[] = $target;

            expect(fn () => app(NasMediaStorage::class)->{$method}(
                UploadedFile::fake()->image('captura.png', 640, 480),
                $record,
                fn () => throw new RuntimeException('Fallo simulado de base de datos.')
            ))->toThrow(RuntimeException::class, 'Fallo simulado de base de datos.');

            expect(file_get_contents($target))->toBe($previousPhoto);
        }

        expect(glob($root.DIRECTORY_SEPARATOR.'.pigd-*'))->toBe([]);
    } finally {
        foreach ($createdPaths as $createdPath) {
            if (is_file($createdPath)) {
                unlink($createdPath);
            }
        }
        foreach (glob($root.DIRECTORY_SEPARATOR.'.pigd-*') ?: [] as $temporaryFile) {
            unlink($temporaryFile);
        }
        rmdir($root);
    }
});

it('restores previous signatures when the insured or pensioner database update fails', function () {
    $root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'pigd-firmas-'.bin2hex(random_bytes(8));
    mkdir($root);
    $cases = [
        ['insured_signature_root', 'storeInsuredSignatureAndPersist', Insured::class, 'T004'],
        ['pensioner_signature_root', 'storePensionerSignatureAndPersist', Pensioner::class, 'P005'],
    ];
    $createdPaths = [];

    try {
        foreach ($cases as [$rootKey, $method, $modelClass, $identifier]) {
            config()->set('credential_media.'.$rootKey, $root);
            $record = new $modelClass();
            if ($modelClass === Pensioner::class) {
                $record->noi_number = $identifier;
            } else {
                $record->file_number = $identifier;
            }

            $target = $root.DIRECTORY_SEPARATOR.$identifier.'.jpg';
            $previousSignature = 'firma-anterior-'.$identifier;
            file_put_contents($target, $previousSignature);
            $createdPaths[] = $target;

            expect(fn () => app(NasMediaStorage::class)->{$method}(
                UploadedFile::fake()->image('firma.png', 640, 220),
                $record,
                fn () => throw new RuntimeException('Fallo simulado de base de datos.')
            ))->toThrow(RuntimeException::class, 'Fallo simulado de base de datos.');

            expect(file_get_contents($target))->toBe($previousSignature);
        }

        expect(glob($root.DIRECTORY_SEPARATOR.'.pigd-*'))->toBe([]);
    } finally {
        foreach ($createdPaths as $createdPath) {
            if (is_file($createdPath)) {
                unlink($createdPath);
            }
        }
        foreach (glob($root.DIRECTORY_SEPARATOR.'.pigd-*') ?: [] as $temporaryFile) {
            unlink($temporaryFile);
        }
        rmdir($root);
    }
});
