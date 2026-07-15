<?php

namespace App\Models\DTOs;

class ScratchDTO
{
    public function __construct(
        public string $label,
        public ?string $note,
        public int $count,
    ) {
    }
}
