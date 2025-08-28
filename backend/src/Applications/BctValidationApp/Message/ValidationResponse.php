<?php

namespace App\Applications\BctValidationApp\Message;

/**
 * Message de réponse pour la validation BCT
 */
class ValidationResponse
{
    private bool $isValid;
    private array $errors;
    private array $warnings;
    private array $summary;
    private string $timestamp;

    public function __construct(
        bool $isValid,
        array $errors = [],
        array $warnings = [],
        array $summary = []
    ) {
        $this->isValid = $isValid;
        $this->errors = $errors;
        $this->warnings = $warnings;
        $this->summary = $summary;
        $this->timestamp = date('Y-m-d H:i:s');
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

    public function getSummary(): array
    {
        return $this->summary;
    }

    public function getTimestamp(): string
    {
        return $this->timestamp;
    }

    /**
     * Convertit la réponse en tableau pour l'API
     */
    public function toArray(): array
    {
        // Déduplication des erreurs avant de retourner
        $uniqueErrors = $this->deduplicateErrors($this->errors);

        return [
            'is_valid' => empty($uniqueErrors),
            'errors' => $uniqueErrors,
            'warnings' => $this->warnings,
            'summary' => array_merge($this->summary, [
                'total_errors' => count($uniqueErrors)
            ]),
            'timestamp' => $this->timestamp,
            'error_count' => count($uniqueErrors),
            'warning_count' => count($this->warnings)
        ];
    }

    /**
     * Ajoute une erreur à la réponse
     */
    public function addError(string $field, string $message, string $code = 'VALIDATION_ERROR'): void
    {
        $this->errors[] = [
            'field' => $field,
            'message' => $message,
            'code' => $code
        ];
        $this->isValid = false;
    }

    /**
     * Ajoute un avertissement à la réponse
     */
    public function addWarning(string $field, string $message, string $code = 'VALIDATION_WARNING'): void
    {
        $this->warnings[] = [
            'field' => $field,
            'message' => $message,
            'code' => $code
        ];
    }

    /**
     * Retourne les erreurs groupées par champ
     */
    public function getErrorsByField(): array
    {
        $grouped = [];
        foreach ($this->errors as $error) {
            $field = $error['field'];
            if (!isset($grouped[$field])) {
                $grouped[$field] = [];
            }
            $grouped[$field][] = $error;
        }
        return $grouped;
    }

    /**
     * Supprime les erreurs dupliquées basées sur le champ et le code
     */
    private function deduplicateErrors(array $errors): array
    {
        $seen = [];
        $uniqueErrors = [];

        foreach ($errors as $error) {
            $key = ($error['field'] ?? '') . '|' . ($error['code'] ?? '');
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $uniqueErrors[] = $error;
            }
        }

        return $uniqueErrors;
    }
}
