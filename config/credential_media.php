<?php

$isWindows = PHP_OS_FAMILY === 'Windows';

return [
    // Stored under resources/, never exposed as a public static asset.
    'authority_signature_path' => env(
        'CREDENTIAL_AUTHORITY_SIGNATURE_PATH',
        resource_path('private/coordinador_firma.png')
    ),
    'nas_mount_root' => env('PIGD_NAS_MOUNT_ROOT', $isWindows ? null : '/mnt/nas'),
    'insured_photo_root' => env(
        'INSURED_PHOTOS_PATH',
        env(
            'LEGACY_INSURED_PHOTOS_PATH',
            $isWindows
                ? '\\\\10.10.30.14\\Afiliacion\\pigd\\prestaciones\\fotos_titular'
                : '/mnt/nas/pigd/prestaciones/fotos_titular'
        )
    ),
    'insured_signature_root' => env(
        'INSURED_SIGNATURES_PATH',
        env(
            'LEGACY_INSURED_SIGNATURES_PATH',
            $isWindows
                ? '\\\\10.10.30.14\\Afiliacion\\pigd\\prestaciones\\firmas_titular'
                : '/mnt/nas/pigd/prestaciones/firmas_titular'
        )
    ),
    'beneficiary_photo_root' => env(
        'BENEFICIARY_PHOTOS_PATH',
        env(
            'LEGACY_BENEFICIARY_PHOTOS_PATH',
            $isWindows
                ? '\\\\10.10.30.14\\Afiliacion\\pigd\\prestaciones\\fotos_familiar'
                : '/mnt/nas/pigd/prestaciones/fotos_familiar'
        )
    ),
    'pensioner_photo_root' => env(
        'PENSIONER_PHOTOS_PATH',
        $isWindows
            ? '\\\\10.10.30.14\\Afiliacion\\pigd\\prestaciones\\fotos_pensionados'
            : '/mnt/nas/pigd/prestaciones/fotos_pensionados'
    ),
    'pensioner_beneficiary_photo_root' => env(
        'PENSIONER_BENEFICIARY_PHOTOS_PATH',
        $isWindows
            ? '\\\\10.10.30.14\\Afiliacion\\pigd\\prestaciones\\fotos_fam_pensionados'
            : '/mnt/nas/pigd/prestaciones/fotos_fam_pensionados'
    ),
    'pensioner_signature_root' => env(
        'PENSIONER_SIGNATURES_PATH',
        $isWindows
            ? '\\\\10.10.30.14\\Afiliacion\\pigd\\prestaciones\\firmas_pensionados'
            : '/mnt/nas/pigd/prestaciones/firmas_pensionados'
    ),
    'medical_provider_reports_root' => env(
        'MEDICAL_PROVIDER_REPORTS_PATH',
        $isWindows
            ? '\\\\10.10.30.14\\Afiliacion\\pigd\\prestaciones\\Reporte_Servicio_Medico'
            : '/mnt/nas/pigd/prestaciones/Reporte_Servicio_Medico'
    ),
];
