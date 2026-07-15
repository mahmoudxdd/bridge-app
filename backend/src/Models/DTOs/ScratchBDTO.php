<?php

namespace App\Models\DTOs;

class ScratchBDTO
{
    public function __construct(
        public string $label,
        public ?string $note,
        public bool $bar,
    ) {
    }
}
