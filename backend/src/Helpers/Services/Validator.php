<?php

namespace App\Helpers\Services;

use App\Exceptions\CustomBadRequestException;
use App\Exceptions\ErrorInterface;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\Validator\ValidatorInterface;


class Validator
{
    public function __construct(private ValidatorInterface $validator)
    {
    }

    /**
     * @throws CustomBadRequestException
     * @throws ErrorInterface
     */
    public function validate($entity, $constraints = []): void
    {
        $code = 400;
        $errors = $this->validator->validate($entity, $constraints);

        if (count($errors) > 0) {
            /** @var ConstraintViolation $violation */
            $violation = $errors[0];
            CustomBadRequestException::throwBusinessLogicException($violation->getMessage(), $code, $entity);
        }
    }

}
