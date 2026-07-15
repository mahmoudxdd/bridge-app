<?php

namespace App\Models\DTOs;

class ScratchInvoiceDTO
{
    public function __construct(
        public string $reference,
        public float $amount,
        public bool $paid,
    ) {
    }
}
