<?php

namespace App\Exports\SocioeconomicBenefits;

use InvalidArgumentException;

class MedicalProviderReportCounts
{
    private array $counts = [
        'Titulares' => 0,
        'Familiares' => 0,
        'Pensionados' => 0,
        'Familiar de Pensionados' => 0,
    ];

    public function increment(string $type): void
    {
        if (! array_key_exists($type, $this->counts)) {
            throw new InvalidArgumentException("Tipo de derechohabiente no reconocido: {$type}");
        }

        $this->counts[$type]++;
    }

    /**
     * @return array<int, array{string, int}>
     */
    public function rows(): array
    {
        $counts = $this->counts;
        $counts['Total de derechohabientes'] = array_sum($counts);

        $rows = [];
        foreach ($counts as $type => $count) {
            $rows[] = [$type, $count];
        }

        return $rows;
    }
}
