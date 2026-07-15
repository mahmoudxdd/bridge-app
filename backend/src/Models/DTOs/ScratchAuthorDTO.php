<?php

namespace App\Models\DTOs;

class ScratchAuthorDTO
{
    public function __construct(
        public string $name,
        public int $foo,
    ) {
    }
}
