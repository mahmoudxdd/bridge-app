<?php

namespace App\Service;

class DeclarationValidationService
{
    private const VALID_CURRENCIES = [
        '978' => 'EUR',
        '840' => 'USD',
        '826' => 'GBP',
        '756' => 'CHF',
        '124' => 'CAD',
        '392' => 'JPY'
    ];

    private const VALID_OPERATION_TYPES = [
        'A0' => 'Achat Client',
        'A1' => 'Encaissement Banque',
        'A2' => 'Encaissement Bureau',
        'V0' => 'Vente Client',
        'V1' => 'Versement Banque',
        'V2' => 'Vente Intermédiaire',
        'V3' => 'Vente Bureau'
    ];

    private const EXCHANGE_RATE_REQUIRED_TYPES = ['A0', 'V0', 'V2'];

    public function validateDeclaration(array $data): array
    {
        $errors = [];
        $warnings = [];

        // Validate declaration structure
        if (!isset($data['declaration_period'])) {
            $errors[] = [
                'field' => 'declaration_period',
                'message' => 'Période de déclaration obligatoire',
                'code' => 'MISSING_REQUIRED_FIELD',
                'severity' => 'error',
                'suggested_fix' => 'Format requis: MM/YYYY (ex: 08/2025)'
            ];
        }

        if (!isset($data['bureau_code'])) {
            $errors[] = [
                'field' => 'bureau_code',
                'message' => 'Code bureau obligatoire',
                'code' => 'MISSING_REQUIRED_FIELD',
                'severity' => 'error',
                'suggested_fix' => 'Code bureau sur 4 chiffres (ex: 0001)'
            ];
        }

        if (!isset($data['operations']) || !is_array($data['operations'])) {
            $errors[] = [
                'field' => 'operations',
                'message' => 'Liste des opérations obligatoire',
                'code' => 'MISSING_REQUIRED_FIELD',
                'severity' => 'error',
                'suggested_fix' => 'Au moins une opération doit être présente'
            ];
        } else {
            // Validate each operation
            foreach ($data['operations'] as $index => $operation) {
                $operationErrors = $this->validateOperation($operation, $index);
                $errors = array_merge($errors, $operationErrors['errors']);
                $warnings = array_merge($warnings, $operationErrors['warnings']);
            }
        }

        return [
            'is_valid' => empty($errors),
            'errors' => $errors,
            'warnings' => $warnings,
            'errors_count' => count($errors),
            'warnings_count' => count($warnings),
            'timestamp' => date('c')
        ];
    }

    private function validateOperation(array $operation, int $index): array
    {
        $errors = [];
        $warnings = [];
        $detail = $operation['detail'] ?? [];

        // Validate operation type
        if (empty($detail['operation_type'])) {
            $errors[] = [
                'field' => "details[$index].operation_type",
                'message' => 'Type d\'opération obligatoire',
                'code' => 'MISSING_REQUIRED_FIELD',
                'severity' => 'error',
                'operation_index' => $index,
                'line_number' => ($index * 2) + 18,
                'suggested_fix' => 'Utilisez: A0 (achat direct), A1/A2 (achat avec intermédiaire), V0 (vente directe), V1/V2/V3 (vente avec intermédiaire)'
            ];
        } elseif (!isset(self::VALID_OPERATION_TYPES[$detail['operation_type']])) {
            $errors[] = [
                'field' => "details[$index].operation_type",
                'message' => "Type d'opération '{$detail['operation_type']}' invalide",
                'code' => 'INVALID_OPERATION_TYPE',
                'severity' => 'error',
                'operation_index' => $index,
                'line_number' => ($index * 2) + 18,
                'suggested_fix' => 'Types valides: ' . implode(', ', array_keys(self::VALID_OPERATION_TYPES))
            ];
        }

        // Validate currency code
        if (empty($detail['currency_code'])) {
            $errors[] = [
                'field' => "details[$index].currency_code",
                'message' => 'Code devise obligatoire',
                'code' => 'MISSING_REQUIRED_FIELD',
                'severity' => 'error',
                'operation_index' => $index,
                'line_number' => ($index * 2) + 15,
                'suggested_fix' => 'Utilisez les codes ISO: 978 (EUR), 840 (USD), 826 (GBP), etc.'
            ];
        } elseif (!isset(self::VALID_CURRENCIES[$detail['currency_code']])) {
            $warnings[] = [
                'field' => "details[$index].currency_code",
                'message' => "Code devise '{$detail['currency_code']}' non trouvé dans le référentiel BCT",
                'code' => 'INVALID_CURRENCY_CODE',
                'severity' => 'warning',
                'operation_index' => $index,
                'line_number' => ($index * 2) + 15,
                'suggested_fix' => 'Vérifiez que le code devise existe dans le référentiel officiel BCT'
            ];
        }

        // Validate currency amount
        if (empty($detail['currency_amount']) || !is_numeric($detail['currency_amount'])) {
            $errors[] = [
                'field' => "details[$index].currency_amount",
                'message' => 'Montant en devise obligatoire',
                'code' => 'MISSING_REQUIRED_FIELD',
                'severity' => 'error',
                'operation_index' => $index,
                'line_number' => ($index * 2) + 54,
                'suggested_fix' => 'Format requis: montant numérique positif avec 3 décimales max (ex: 1500.000)'
            ];
        } elseif (floatval($detail['currency_amount']) <= 0) {
            $errors[] = [
                'field' => "details[$index].currency_amount",
                'message' => 'Le montant doit être supérieur à zéro',
                'code' => 'INVALID_AMOUNT',
                'severity' => 'error',
                'operation_index' => $index,
                'line_number' => ($index * 2) + 54,
                'suggested_fix' => 'Saisissez un montant positif'
            ];
        }

        // Validate exchange rate for operations that require it
        $operationType = $detail['operation_type'] ?? '';
        if (in_array($operationType, self::EXCHANGE_RATE_REQUIRED_TYPES)) {
            if (empty($detail['exchange_rate']) || !is_numeric($detail['exchange_rate'])) {
                $errors[] = [
                    'field' => "details[$index].exchange_rate",
                    'message' => 'Taux de change obligatoire',
                    'code' => 'MISSING_REQUIRED_FIELD',
                    'severity' => 'error',
                    'operation_index' => $index,
                    'line_number' => ($index * 2) + 56,
                    'suggested_fix' => 'Format requis: taux avec 8 décimales max (ex: 003.66700000)'
                ];
            }
        }

        // Validate client information - only required for A0 and V0 operations
        $operationType = $detail['operation_type'] ?? '';
        if (in_array($operationType, ['A0', 'V0'])) {
            // Client information is required for direct operations with clients (A0 and V0)
            if (empty($detail['client_last_name'])) {
                $errors[] = [
                    'field' => "details[$index].client_last_name",
                    'message' => 'Nom du client obligatoire pour les opérations A0 et V0',
                    'code' => 'MISSING_REQUIRED_FIELD',
                    'severity' => 'error',
                    'operation_index' => $index,
                    'line_number' => ($index * 2) + 88,
                    'suggested_fix' => 'Nom de famille du client obligatoire pour les opérations directes (A0/V0)'
                ];
            }

            if (empty($detail['client_first_name'])) {
                $errors[] = [
                    'field' => "details[$index].client_first_name",
                    'message' => 'Prénom du client obligatoire pour les opérations A0 et V0',
                    'code' => 'MISSING_REQUIRED_FIELD',
                    'severity' => 'error',
                    'operation_index' => $index,
                    'line_number' => ($index * 2) + 89,
                    'suggested_fix' => 'Prénom du client obligatoire pour les opérations directes (A0/V0)'
                ];
            }
        }

        return [
            'errors' => $errors,
            'warnings' => $warnings
        ];
    }
}
