<?php

namespace App\Applications\OperationApp\Actions;

use App\Applications\OperationApp\Services\DiscountCalculator;

final class DiscountSummaryAction
{
    public function summarize(float $amount, float $discountPercent): string
    {
        $calculator = new DiscountCalculator();
        $discounted = $calculator->calculate($amount, $discountPercent);

        return sprintf('Original: %.2f, Discounted: %.2f', $amount, $discounted);
    }
}
