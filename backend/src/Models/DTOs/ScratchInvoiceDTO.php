<?php

namespace App\Models\DTOs;

class ScratchInvoiceDTO
{
    public function __construct(
        public string $invoiceNumber,
        public float $totalAmount,
        public bool $isPaid,
    ) {
    }
}
