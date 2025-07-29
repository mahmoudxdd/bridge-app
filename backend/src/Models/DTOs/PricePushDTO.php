<?php

namespace App\Models\DTOs;

class PricePushDTO
{
    public function __construct(
        public string $baseCurrency,
        public string $quoteCurrency,
        public string $price,
        public \DateTimeImmutable $lastReadDate,
        public string $hashId,
    ) {
    }
}
