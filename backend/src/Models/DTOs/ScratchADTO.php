<?php

namespace App\Models\DTOs;

class ScratchADTO
{
    public function __construct(
        public string $label,
        public ?string $note,
        public int $foo,
    ) {
    }
}
