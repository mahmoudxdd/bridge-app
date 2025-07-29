<?php

namespace App\Exceptions;

interface ErrorInterface extends \throwable
{
    public function setMessage(string $message): string;

    public function getMessageCode(): ?string;

    public function setMessageCode(string $messageCode): self;

    public function getData(): mixed;

    public function setData($data): self;
    public function setCode(int $code): int;
}
