<?php

namespace App\Applications\FileValidationApp\Parsers;

class JsonParser implements FileParserInterface
{
    public function parse(string $filePath): ?array
    {
        if (!$this->canParse($filePath)) {
            return null;
        }

        try {
            $content = file_get_contents($filePath);
            if ($content === false) {
                return null;
            }

            $data = json_decode($content, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return null;
            }

            // Normalisation des données selon le format BCT
            return $this->normalizeData($data);

        } catch (\Exception $e) {
            return null;
        }
    }

    public function canParse(string $filePath): bool
    {
        if (!file_exists($filePath)) {
            return false;
        }

        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        return in_array($extension, $this->getSupportedTypes());
    }

    public function getSupportedTypes(): array
    {
        return ['json'];
    }

    /**
     * Normalise les données JSON selon le format BCT attendu
     */
    private function normalizeData(array $data): array
    {
        $normalized = [
            'header' => null,
            'details' => []
        ];

        // Si c'est un exemple du fichier exemple.json
        if (isset($data['declaration_examples_by_type'])) {
            // Prendre le premier exemple pour la démonstration
            $firstExample = reset($data['declaration_examples_by_type']);
            if ($firstExample) {
                $normalized['header'] = $firstExample['header'] ?? null;
                
                // Gérer les détails (peut être 'detail' ou 'details')
                if (isset($firstExample['detail'])) {
                    $normalized['details'] = [$firstExample['detail']];
                } elseif (isset($firstExample['details'])) {
                    $normalized['details'] = $firstExample['details'];
                }
            }
        }
        // Format direct avec header et details
        elseif (isset($data['header']) || isset($data['details'])) {
            $normalized['header'] = $data['header'] ?? null;
            $normalized['details'] = $data['details'] ?? [];
        }
        // Format avec une seule déclaration
        elseif (isset($data['record_type'])) {
            // C'est probablement un en-tête
            $normalized['header'] = $data;
        }
        // Essayer de détecter automatiquement la structure
        else {
            // Chercher des clés qui ressemblent à un en-tête
            foreach ($data as $key => $value) {
                if (is_array($value) && isset($value['record_type'])) {
                    if ($value['record_type'] === 'E') {
                        $normalized['header'] = $value;
                    } elseif ($value['record_type'] === 'D') {
                        $normalized['details'][] = $value;
                    }
                }
            }
        }

        return $normalized;
    }

    /**
     * Valide la structure JSON selon les spécifications BCT
     */
    private function validateJsonStructure(array $data): bool
    {
        // Validation basique de la structure
        if (!is_array($data)) {
            return false;
        }

        // Doit avoir au moins un en-tête ou des détails
        return isset($data['header']) || isset($data['details']) || 
               isset($data['declaration_examples_by_type']) ||
               $this->hasValidRecordTypes($data);
    }

    /**
     * Vérifie si les données contiennent des types d'enregistrement valides
     */
    private function hasValidRecordTypes(array $data): bool
    {
        foreach ($data as $item) {
            if (is_array($item) && isset($item['record_type'])) {
                if (in_array($item['record_type'], ['E', 'D'])) {
                    return true;
                }
            }
        }
        return false;
    }
}
