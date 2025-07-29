<?php

namespace App\Helpers\Utilities;

use App\Exceptions\CustomBadRequestException;
use App\Models\DTOs\StandardErrorDTO;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Validator\Exception\ValidationFailedException;

class ExceptionsAdapter
{
    public static function adapt(\Throwable $e): ?StandardErrorDTO
    {
        if ($e instanceof CustomBadRequestException) {
            return self::handleCustomBedRequestException($e);
        } elseif ($e instanceof UnprocessableEntityHttpException) {
            return self::handleUnprocessableEntityException($e);
        } elseif ($e instanceof NotFoundHttpException) {
            return self::handleNotFoundExceptionHandler($e);
        }

        return null;
    }

    private static function handleCustomBedRequestException(CustomBadRequestException $exception): StandardErrorDTO
    {
        return new StandardErrorDTO(
            message: $exception->getMessage(),
            httpCode: $exception->getCode(),
            messageCode: $exception->getMessageCode(),
            data: $exception->getData(),
            errorCode: $exception->getErrorCode()
        );
    }

    private static function handleUnprocessableEntityException(UnprocessableEntityHttpException $exception): StandardErrorDTO
    {
        /** @var ValidationFailedException $validationException */
        $validationException = $exception->getPrevious();
        $standardError = new StandardErrorDTO(
            'Invalid payload',
            422,
            // $validationException->getMessage(),
            $exception->getMessage(),
            $validationException->getValue()
        );

        return $standardError;
    }

    private static function handleNotFoundExceptionHandler(NotFoundHttpException $exception): StandardErrorDTO
    {
        return new StandardErrorDTO(
            $exception->getMessage(),
            404,
        );
    }
}
