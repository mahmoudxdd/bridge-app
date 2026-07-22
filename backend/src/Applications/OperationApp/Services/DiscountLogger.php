<?php

namespace App\Applications\OperationApp\Services;

final class DiscountLogger
{
    public function log(string $message): void
    {
        error_log($message);
    }
}
