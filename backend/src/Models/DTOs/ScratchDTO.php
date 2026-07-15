<?php

namespace App\Models\DTOs;

class ScratchDTO
{
    public function __construct(
        public string $foo,
        public string $bar,
        public int $baz,
    ) {
    }
}
