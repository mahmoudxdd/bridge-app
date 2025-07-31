<?php

namespace App\Applications\BctValidationApp\Message;

/**
 * Message de requête pour la validation BCT
 */
class ValidationRequest
{
    private array $header;
    private array $details;
    private array $metadata;

    public function __construct(array $data)
    {
        $this->header = $data['header'] ?? [];
        $this->details = $data['details'] ?? [];
        $this->metadata = [
            'request_timestamp' => date('Y-m-d H:i:s'),
            'source_ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ];
    }

    public function getHeader(): array
    {
        return $this->header;
    }

    public function getDetails(): array
    {
        return $this->details;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }

    /**
     * Valide la structure de base du JSON
     */
    public function isValidStructure(): bool
    {
        return !empty($this->header) && is_array($this->details);
    }

    /**
     * Retourne les erreurs de structure de base
     */
    public function getStructureErrors(): array
    {
        $errors = [];

        if (empty($this->header)) {
            $errors[] = [
                'field' => 'header',
                'message' => 'En-tête manquant ou vide',
                'code' => 'MISSING_HEADER'
            ];
        }

        if (!is_array($this->details)) {
            $errors[] = [
                'field' => 'details',
                'message' => 'Section détails manquante ou invalide',
                'code' => 'INVALID_DETAILS'
            ];
        } elseif (empty($this->details)) {
            $errors[] = [
                'field' => 'details',
                'message' => 'Aucune opération trouvée dans les détails',
                'code' => 'EMPTY_DETAILS'
            ];
        }

        return $errors;
    }
}
