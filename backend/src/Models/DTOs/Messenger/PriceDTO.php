<?php

namespace App\Models\DTOs\Messenger;

class PriceDTO
{
    public function __construct(
        public string $baseCurrency,
        public string $quoteCurrency,
        public string $price,
        public ?\DateTimeImmutable $lastReadDate = null,
    ) {
    }
}
