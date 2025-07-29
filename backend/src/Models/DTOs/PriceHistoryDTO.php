<?php

namespace App\Models\DTOs;

class PriceHistoryDTO
{
    public function __construct(
        public string $baseCurrency,
        public string $quoteCurrency,
        public string $price,
        public string $hashId,
    ) {
    }
}
