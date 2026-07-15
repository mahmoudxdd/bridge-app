<?php

namespace App\Models\DTOs;

class ScratchBookDTO
{
    public function __construct(
        public string $title,
        public ScratchAuthorDTO $author,
        public bool $bar,
    ) {
    }
}
