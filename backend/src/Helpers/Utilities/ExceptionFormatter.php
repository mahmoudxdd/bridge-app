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

class ExceptionFormatter
{
    public static function format(\Throwable $exception): ErrorInterface
    {
        $error = CustomBadRequestException::create($exception->getMessage(), 'error.500');
        $error->setMessage($exception->getMessage());
        $httpCode = $exception instanceof ErrorInterface ?
            $exception->getCode() :
            self::resolveHttpCode($exception);
        $error->setCode($httpCode);
        if (method_exists($exception, 'getMessageCode')) {
            $error->setMessageCode($exception->getMessageCode());
        } else {
            $error->setMessageCode("error.{$httpCode}");
        }

        return $error;
    }

    private static function resolveHttpCode(\Throwable $e): int
    {
        return match (true) {
            $e instanceof HttpExceptionInterface => $e->getStatusCode(),
            $e instanceof UnprocessableEntityHttpException,
            $e instanceof ValidationFailedException,
            $e instanceof ConstraintViolationException => 422,
            $e instanceof AccessDeniedException => 403,
            $e instanceof NotFoundHttpException => 404,
            default => 500,
        };
    }
}
