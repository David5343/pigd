<?php

namespace App\Support;

use RuntimeException;

class InstitutionalNotice
{
    public static function contentHash(): string
    {
        $path = resource_path('views/institutional-notice/partials/content.blade.php');
        $hash = hash_file('sha256', $path);

        if ($hash === false) {
            throw new RuntimeException('No se pudo calcular la huella del aviso institucional.');
        }

        return $hash;
    }
}
