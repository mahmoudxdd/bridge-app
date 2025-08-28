<?php

namespace App\Applications\BctValidationApp\Services;

/**
 * Service d'adaptation des formats de déclaration BCT
 * Convertit différents formats vers le format attendu par le système de validation
 */
class DeclarationFormatAdapter
{
    /**
     * Adapte un fichier de déclaration au format attendu par le système
     */
    public function adaptDeclarationFormat(array $data): array
    {
        // Détecter le format du fichier
        if ($this->isExportedDeclarationFormat($data)) {
            return $this->adaptExportedFormat($data);
        }

        if ($this->isStandardBctFormat($data)) {
            return $this->adaptStandardFormat($data);
        }

        // Si le format est déjà correct, le retourner tel quel
        if ($this->isValidationFormat($data)) {
            return $data;
        }

        throw new \InvalidArgumentException('Format de déclaration non reconnu');
    }
    
    /**
     * Vérifie si c'est le format exporté depuis l'application
     */
    private function isExportedDeclarationFormat(array $data): bool
    {
        return isset($data['declaration_period']) 
            && isset($data['bureau_code']) 
            && isset($data['operations']) 
            && is_array($data['operations']);
    }
    
    /**
     * Vérifie si c'est le format BCT standard
     */
    private function isStandardBctFormat(array $data): bool
    {
        return isset($data['header']) && isset($data['details']);
    }
    
    /**
     * Vérifie si c'est déjà le format de validation
     */
    private function isValidationFormat(array $data): bool
    {
        return isset($data['header']) && isset($data['details']) && is_array($data['details']);
    }
    
    /**
     * Adapte le format exporté vers le format de validation
     */
    private function adaptExportedFormat(array $data): array
    {
        $operations = $data['operations'] ?? [];
        
        if (empty($operations)) {
            throw new \InvalidArgumentException('Aucune opération trouvée dans le fichier');
        }
        
        // Prendre le header de la première opération comme référence
        $firstOperation = $operations[0];
        $header = $firstOperation['header'] ?? [];
        
        // Construire l'en-tête global
        $adaptedHeader = [
            'record_type' => $header['record_type'] ?? 'E',
            'office_id' => $header['bureau_identifier'] ?? $data['bureau_code'],
            'bureau_identifier' => $header['bureau_identifier'] ?? $data['bureau_code'],
            'declaration_period' => $header['declaration_period'] ?? $data['declaration_period'],
            'cash_balance_counter_value' => $this->calculateTotalCounterValue($operations),
            'counter_value_dinars' => $this->calculateTotalCounterValue($operations),
            'number_of_entries' => str_pad((string)count($operations), 5, '0', STR_PAD_LEFT)
        ];
        
        // Construire les détails
        $adaptedDetails = [];
        foreach ($operations as $index => $operation) {
            $detail = $operation['detail'] ?? [];
            
            // Adapter chaque détail d'opération
            $adaptedDetails[] = [
                'record_type' => $detail['record_type'] ?? 'D',
                'bureau_identifier' => $detail['bureau_identifier'] ?? $adaptedHeader['bureau_identifier'],
                'cashier_id' => $detail['cashier_id'] ?? '',
                'operation_date' => $detail['operation_date'] ?? '',
                'currency_amount' => $detail['currency_amount'] ?? '0',
                'currency_code' => $detail['currency_code'] ?? '',
                'currency_denominations' => $detail['currency_denominations'] ?? '',
                'exchange_rate' => $detail['exchange_rate'] ?? '0',
                'dinar_counter_value' => $detail['dinar_counter_value'] ?? '0',
                'operation_type' => $detail['operation_type'] ?? '',
                'operation_code' => $detail['operation_type'] ?? '', // Mapping pour la validation
                'authorized_intermediary_for_sale' => $detail['authorized_intermediary_for_sale'],
                'authorized_intermediary_for_domiciliation' => $detail['authorized_intermediary_for_domiciliation'],
                'sale_voucher_ia' => $detail['sale_voucher_ia'],
                'deposit_voucher_ia' => $detail['deposit_voucher_ia'],
                'account_withdrawal_voucher' => $detail['account_withdrawal_voucher'],
                'operation_nature_code_av' => $detail['operation_nature_code_av'],
                'operation_nature_code_bp' => $detail['operation_nature_code_bp'],
                'bct_authorization_number' => $detail['bct_authorization_number'],
                'bct_authorization_date' => $detail['bct_authorization_date'],
                'mission_order_number' => $detail['mission_order_number'],
                'mission_order_date' => $detail['mission_order_date'],
                'client_identifier_type' => $detail['client_identifier_type'] ?? '',
                'client_identifier_code' => $detail['client_identifier_code'] ?? '',
                'client_last_name' => $detail['client_last_name'] ?? '',
                'client_first_name' => $detail['client_first_name'],
                'country_of_origin_code' => $detail['country_of_origin_code'] ?? '',
                'client_nationality' => $detail['client_nationality'] ?? '',
                'purchase_voucher_number' => $detail['purchase_voucher_number'],
                'customs_declaration_number' => $detail['customs_declaration_number'],
                'customs_declaration_date' => $detail['customs_declaration_date'],
                'export_authorization_number' => $detail['export_authorization_number'],
                'initial_sale_voucher' => $detail['initial_sale_voucher'],
                'initial_sale_intermediary' => $detail['initial_sale_intermediary'],
                'initial_purchase_voucher_nr' => $detail['initial_purchase_voucher_nr'],
                'initial_purchase_intermediary_nr' => $detail['initial_purchase_intermediary_nr']
            ];
        }
        
        return [
            'header' => $adaptedHeader,
            'details' => $adaptedDetails,
            'metadata' => [
                'original_format' => 'exported_declaration',
                'adapted_at' => date('Y-m-d H:i:s'),
                'total_operations' => count($operations),
                'line_mapping' => $this->generateLineMapping($operations)
            ]
        ];
    }
    
    /**
     * Adapte le format BCT standard vers le format de validation
     */
    private function adaptStandardFormat(array $data): array
    {
        // Le format est déjà proche, juste s'assurer de la cohérence
        return [
            'header' => $data['header'] ?? [],
            'details' => $data['details'] ?? [],
            'metadata' => [
                'original_format' => 'standard_bct',
                'adapted_at' => date('Y-m-d H:i:s')
            ]
        ];
    }
    
    /**
     * Calcule la contre-valeur totale en dinars
     */
    private function calculateTotalCounterValue(array $operations): string
    {
        $total = 0.0;

        foreach ($operations as $operation) {
            $detail = $operation['detail'] ?? [];
            $counterValue = $detail['dinar_counter_value'] ?? '0';

            // Nettoyer et convertir la valeur (format BCT: 00000005500.000)
            $cleanValue = str_replace([' ', 'TND', ','], '', $counterValue);

            // Si c'est au format BCT avec des zéros de padding, convertir correctement
            if (preg_match('/^0*(\d+)\.(\d{3})$/', $cleanValue, $matches)) {
                $integerPart = (int) $matches[1];
                $decimalPart = (int) $matches[2];
                $total += $integerPart + ($decimalPart / 1000);
            } else {
                $total += (float) $cleanValue;
            }
        }

        // Formater selon le standard BCT (18 caractères avec 3 décimales)
        return sprintf('%015.3f', $total);
    }
    
    /**
     * Valide que les données adaptées sont cohérentes
     */
    public function validateAdaptedData(array $adaptedData): array
    {
        $errors = [];
        
        // Vérifier la structure de base
        if (!isset($adaptedData['header'])) {
            $errors[] = [
                'field' => 'header',
                'message' => 'En-tête manquant après adaptation',
                'code' => 'MISSING_ADAPTED_HEADER'
            ];
        }
        
        if (!isset($adaptedData['details']) || !is_array($adaptedData['details'])) {
            $errors[] = [
                'field' => 'details',
                'message' => 'Détails manquants ou invalides après adaptation',
                'code' => 'MISSING_ADAPTED_DETAILS'
            ];
        }
        
        // Vérifier la cohérence entre header et details
        if (isset($adaptedData['header']['number_of_entries']) && isset($adaptedData['details'])) {
            $expectedCount = (int)$adaptedData['header']['number_of_entries'];
            $actualCount = count($adaptedData['details']);
            
            if ($expectedCount !== $actualCount) {
                $errors[] = [
                    'field' => 'header.number_of_entries',
                    'message' => "Nombre d'opérations incohérent: attendu $expectedCount, trouvé $actualCount",
                    'code' => 'INCONSISTENT_OPERATION_COUNT'
                ];
            }
        }
        
        return $errors;
    }

    /**
     * Génère un mapping approximatif des lignes pour les erreurs
     */
    private function generateLineMapping(array $operations): array
    {
        $mapping = [];
        $currentLine = 1; // Ligne de début du JSON

        // En-tête du fichier (declaration_period, bureau_code)
        $mapping['header'] = ['start' => $currentLine, 'end' => $currentLine + 5];
        $currentLine += 6;

        // Chaque opération
        foreach ($operations as $index => $operation) {
            $operationStart = $currentLine;

            // En-tête de l'opération (environ 6 lignes)
            $mapping["operation_{$index}_header"] = [
                'start' => $currentLine,
                'end' => $currentLine + 6
            ];
            $currentLine += 7;

            // Détail de l'opération (environ 35 lignes pour tous les champs)
            $mapping["operation_{$index}_detail"] = [
                'start' => $currentLine,
                'end' => $currentLine + 35
            ];
            $currentLine += 36;

            $mapping["operation_{$index}"] = [
                'start' => $operationStart,
                'end' => $currentLine - 1
            ];
        }

        return $mapping;
    }
}
