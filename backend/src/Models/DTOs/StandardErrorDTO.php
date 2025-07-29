<?php

namespace App\Models\DTOs;

class StandardErrorDTO
{
    public function __construct(
        public string $message,
        public int $httpCode,
        public ?string $messageCode = null,
        public array|object|null $data = null,
        public ?array $context = null,
        public ?int $errorCode = null,
    )
    {}
}
