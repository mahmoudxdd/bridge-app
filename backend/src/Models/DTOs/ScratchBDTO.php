<?php

namespace App\Models\DTOs;

class ScratchBDTO
{
    public function __construct(
        public string $title,
        public ?string $description,
        public bool $bar,
    ) {
    }
}
