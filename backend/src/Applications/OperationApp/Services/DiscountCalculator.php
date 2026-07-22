<?php

namespace App\Applications\OperationApp\Services;

final class DiscountCalculator
{
    private const MAX_DISCOUNT_PERCENT = 50;

    public function calculate(float $amount, float $discountPercent): float
    {
        $clampedPercent = max(0, min(self::MAX_DISCOUNT_PERCENT, $discountPercent));

        return $amount - ($amount * $clampedPercent / 100);
    }
}
