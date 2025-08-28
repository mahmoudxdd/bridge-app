<?php

namespace App\Applications\FileValidationApp\ValueObjects;

class ValidationResult
{
    private bool $isValid;
    private array $errors;
    private array $warnings;

    public function __construct(bool $isValid, array $errors = [], array $warnings = [])
    {
        $this->isValid = $isValid;
        $this->errors = $errors;
        $this->warnings = $warnings;
    }

    public function isValid(): bool
    {
        return $this->isValid;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function getWarnings(): array
    {
        return $this->warnings;
    }

    public function hasErrors(): bool
    {
        return !empty($this->errors);
    }

    public function hasWarnings(): bool
    {
        return !empty($this->warnings);
    }

    public function getErrorCount(): int
    {
        return count($this->errors);
    }

    public function getWarningCount(): int
    {
        return count($this->warnings);
    }

    public function addError(ValidationError $error): void
    {
        $this->errors[] = $error;
        $this->isValid = false;
    }

    public function addWarning(ValidationError $warning): void
    {
        $this->warnings[] = $warning;
    }

    public function merge(ValidationResult $other): ValidationResult
    {
        return new ValidationResult(
            $this->isValid && $other->isValid(),
            array_merge($this->errors, $other->getErrors()),
            array_merge($this->warnings, $other->getWarnings())
        );
    }

    public function toArray(): array
    {
        return [
            'isValid' => $this->isValid,
            'errorCount' => $this->getErrorCount(),
            'warningCount' => $this->getWarningCount(),
            'errors' => array_map(fn($error) => $error->toArray(), $this->errors),
            'warnings' => array_map(fn($warning) => $warning->toArray(), $this->warnings)
        ];
    }
}
