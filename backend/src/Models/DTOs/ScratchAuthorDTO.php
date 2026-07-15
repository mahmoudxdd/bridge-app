<?php

namespace App\Models\DTOs;

class ScratchAuthorDTO
{
    public function __construct(
        public string $fullName,
        public int $foo,
    ) {
    }
}
