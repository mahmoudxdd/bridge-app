<?php

namespace App\Models\DTOs;

class ScratchBookDTO
{
    public function __construct(
        public string $headline,
        public ScratchAuthorDTO $author,
        public bool $bar,
    ) {
    }
}
