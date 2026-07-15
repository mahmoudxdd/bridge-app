<?php

namespace App\Models\DTOs;

class ScratchADTO
{
    public function __construct(
        public string $title,
        public ?string $description,
        public int $foo,
    ) {
    }
}
