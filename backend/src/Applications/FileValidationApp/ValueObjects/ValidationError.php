<?php

namespace App\Applications\FileValidationApp\ValueObjects;

class ValidationError
{
    private string $code;
    private string $message;
    private string $context;
    private ?string $field;
    private ?int $line;
    private string $severity;

    public function __construct(
        string $code,
        string $message,
        string $context = 'GENERAL',
        ?string $field = null,
        ?int $line = null,
        string $severity = 'ERROR'
    ) {
        $this->code = $code;
        $this->message = $message;
        $this->context = $context;
        $this->field = $field;
        $this->line = $line;
        $this->severity = $severity;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function getContext(): string
    {
        return $this->context;
    }

    public function getField(): ?string
    {
        return $this->field;
    }

    public function getLine(): ?int
    {
        return $this->line;
    }

    public function getSeverity(): string
    {
        return $this->severity;
    }

    public function isError(): bool
    {
        return $this->severity === 'ERROR';
    }

    public function isWarning(): bool
    {
        return $this->severity === 'WARNING';
    }

    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'message' => $this->message,
            'context' => $this->context,
            'field' => $this->field,
            'line' => $this->line,
            'severity' => $this->severity
        ];
    }

    public function __toString(): string
    {
        $location = '';
        if ($this->line !== null) {
            $location .= "Ligne {$this->line}";
        }
        if ($this->field !== null) {
            $location .= ($location ? ', ' : '') . "Champ {$this->field}";
        }
        if ($location) {
            $location = " ({$location})";
        }

        return "[{$this->code}] {$this->message}{$location}";
    }
}
