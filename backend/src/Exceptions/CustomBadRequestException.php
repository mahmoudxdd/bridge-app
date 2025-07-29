<?php

namespace App\Exceptions;


class CustomBadRequestException extends \Exception implements ErrorInterface
{
    public const NOT_FOUND = 'NOT_FOUND';
    public const BUSINESS_LOGIC_ERROR = 'BUSINESS_LOGIC_ERROR';
    public const EXPIRED_PRICE_ERROR = 100 ;


    private ?string $messageCode = null;
    private ?int $errorCode = null;
    private mixed $data = null;

    public function setMessage(string $message): string
    {
        $this->message = $message;

        return $this->message;
    }

    public function setCode(int $code): int
    {
        $this->code = $code;

        return $this->code;
    }

    public function getMessageCode(): ?string
    {
        return $this->messageCode;
    }

    /**
     * @return self
     */
    public function setMessageCode(string $messageCode): ErrorInterface
    {
        $this->messageCode = $messageCode;

        return $this;
    }

    public function getData(): mixed
    {
        return $this->data;
    }

    /**
     * @return self
     */
    public function setData($data): ErrorInterface
    {
        $this->data = $data;

        return $this;
    }

    /**
     * @return int|null
     */
    public function getErrorCode(): ?int
    {
        return $this->errorCode;
    }

    /**
     * @param int|null $errorCode
     */
    public function setErrorCode(?int $errorCode): static
    {
        $this->errorCode = $errorCode;
        return $this;
    }

    public static function create(string $message, $messageCode, $code = 400, $data = null): self
    {
        return (new self($message, $code))->setMessageCode($messageCode)->setData($data);
    }

    public static function throwNotFoundException(string $notFoundResource, $code = 404, $data = null)
    {
        throw (new self($notFoundResource.' not found', $code))->setData($data)->setMessageCode(self::NOT_FOUND);
    }

    public static function throwBusinessLogicException(
        string $message,
        $code = 400,
        $data = null,
        ?int $errorCode = null
    )
    {
        throw (new self($message, $code))->setData($data)->setErrorCode($errorCode);
    }

}
