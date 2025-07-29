<?php

namespace App\Helpers\Utilities;

use App\Exceptions\CustomBadRequestException;
use App\Exceptions\ErrorInterface;
use Doctrine\DBAL\Exception\ConstraintViolationException;
use Symfony\Component\HttpFoundation\File\Exception\AccessDeniedException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Validator\Exception\ValidationFailedException;

class ExceptionsHandler
{
    public static function handle(\Throwable $e): ?ErrorInterface
    {

        return match (true) {
            $e instanceof HttpExceptionInterface,
            $e instanceof UnprocessableEntityHttpException,
            $e instanceof ValidationFailedException,
            $e instanceof ConstraintViolationException,
            $e instanceof AccessDeniedException,
            $e instanceof CustomBadRequestException,
            $e instanceof NotFoundHttpException => ExceptionFormatter::format($e),
            default => null,
        };
    }
}
