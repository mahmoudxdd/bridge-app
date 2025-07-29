<?php

namespace App\Helpers\Utilities;
class ConversionRateFormulas
{

    public static function computeReverseRate(string $rate, int $unit): string
    {
        return bcdiv($unit, $rate, 4);
    }
}
