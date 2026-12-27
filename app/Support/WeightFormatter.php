<?php

namespace App\Support;

use InvalidArgumentException;

class WeightFormatter
{
    public const UNIT_WEIGHTS = [
        '250 gr' => 0.25,
        '500 gr' => 0.50,
        '1 kg' => 1.00,
    ];

    public static function kgPerUnit(string $unit): float
    {
        if (! array_key_exists($unit, self::UNIT_WEIGHTS)) {
            throw new InvalidArgumentException("Satuan berat tidak valid: {$unit}");
        }

        return self::UNIT_WEIGHTS[$unit];
    }

    public static function format(float $kg): string
    {
        if ($kg <= 0) {
            return '0 gr';
        }

        if ($kg < 1.0) {
            return ((int) round($kg * 1000)) . ' gr';
        }

        $formatted = number_format($kg, 2, ',', '.');
        $formatted = rtrim(rtrim($formatted, '0'), ',');

        return "{$formatted} kg";
    }

    public static function stockUnitLabel(string $unit): string
    {
        return trim(strtolower($unit)) === '1 kg' ? 'kg' : 'pak';
    }
}
