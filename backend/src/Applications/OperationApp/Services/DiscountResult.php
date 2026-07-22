<?php

namespace App\Applications\OperationApp\Services;

final class DiscountResult
{
    public function __construct(
        public readonly float $originalAmount,
        public readonly float $discountedAmount,
        public readonly float $discountPercent,
    ) {
    }

    public function savedAmount(): float
    {
        return $this->originalAmount - $this->discountedAmount;
    }
}
