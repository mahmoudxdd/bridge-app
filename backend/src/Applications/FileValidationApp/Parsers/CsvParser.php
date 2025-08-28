<?php

namespace App\Applications\FileValidationApp\Parsers;

class CsvParser implements FileParserInterface
{
    private const BCT_HEADER_FIELDS = [
        'record_type',
        'bureau_identifier', 
        'declaration_period',
        'cash_balance_counter_value',
        'number_of_entries'
    ];

    private const BCT_DETAIL_FIELDS = [
        'record_type',
        'bureau_identifier',
        'cashier_id',
        'operation_date',
        'currency_amount',
        'currency_code',
        'currency_denominations',
        'exchange_rate',
        'dinar_counter_value',
        'operation_type',
        'authorized_intermediary_for_sale',
        'authorized_intermediary_for_domiciliation',
        'sale_voucher_ia',
        'deposit_voucher_ia',
        'account_withdrawal_voucher',
        'operation_nature_code_av',
        'operation_nature_code_bp',
        'bct_authorization_number',
        'bct_authorization_date',
        'mission_order_number',
        'mission_order_date',
        'client_identifier_type',
        'client_identifier_code',
        'client_last_name',
        'client_first_name',
        'country_of_origin_code',
        'client_nationality',
        'purchase_voucher_number',
        'customs_declaration_number',
        'customs_declaration_date',
        'export_authorization_number',
        'initial_sale_voucher',
        'initial_sale_intermediary',
        'initial_purchase_voucher_nr',
        'initial_purchase_intermediary_nr'
    ];

    public function parse(string $filePath): ?array
    {
        if (!$this->canParse($filePath)) {
            return null;
        }

        try {
            $handle = fopen($filePath, 'r');
            if ($handle === false) {
                return null;
            }

            $data = [
                'header' => null,
                'details' => []
            ];

            $lineNumber = 0;
            $headers = null;

            while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
                $lineNumber++;

                // Ignorer les lignes vides
                if (empty(array_filter($row))) {
                    continue;
                }

                // Première ligne = en-têtes de colonnes
                if ($lineNumber === 1) {
                    $headers = array_map('trim', $row);
                    continue;
                }

                // Créer un tableau associatif avec les en-têtes
                if ($headers && count($row) === count($headers)) {
                    $record = array_combine($headers, array_map('trim', $row));
                    
                    // Déterminer le type d'enregistrement
                    $recordType = $record['record_type'] ?? '';
                    
                    if ($recordType === 'E') {
                        // En-tête
                        $data['header'] = $this->normalizeHeaderRecord($record);
                    } elseif ($recordType === 'D') {
                        // Détail
                        $data['details'][] = $this->normalizeDetailRecord($record);
                    }
                }
            }

            fclose($handle);
            return $data;

        } catch (\Exception $e) {
            if (isset($handle) && is_resource($handle)) {
                fclose($handle);
            }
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
        return ['csv', 'txt'];
    }

    /**
     * Normalise un enregistrement d'en-tête
     */
    private function normalizeHeaderRecord(array $record): array
    {
        $normalized = [];
        
        foreach (self::BCT_HEADER_FIELDS as $field) {
            $normalized[$field] = $record[$field] ?? null;
        }

        // Nettoyage et formatage spécifique
        if (isset($normalized['bureau_identifier'])) {
            $normalized['bureau_identifier'] = str_pad($normalized['bureau_identifier'], 4, '0', STR_PAD_LEFT);
        }

        if (isset($normalized['declaration_period'])) {
            $normalized['declaration_period'] = str_pad($normalized['declaration_period'], 6, '0', STR_PAD_LEFT);
        }

        if (isset($normalized['number_of_entries'])) {
            $normalized['number_of_entries'] = str_pad($normalized['number_of_entries'], 5, '0', STR_PAD_LEFT);
        }

        if (isset($normalized['cash_balance_counter_value'])) {
            $normalized['cash_balance_counter_value'] = $this->formatAmount($normalized['cash_balance_counter_value'], 18);
        }

        return $normalized;
    }

    /**
     * Normalise un enregistrement de détail
     */
    private function normalizeDetailRecord(array $record): array
    {
        $normalized = [];
        
        foreach (self::BCT_DETAIL_FIELDS as $field) {
            $value = $record[$field] ?? null;
            
            // Convertir les chaînes vides en null
            if ($value === '' || $value === 'NULL' || $value === 'null') {
                $value = null;
            }
            
            $normalized[$field] = $value;
        }

        // Formatage spécifique selon les règles BCT
        if (isset($normalized['bureau_identifier'])) {
            $normalized['bureau_identifier'] = str_pad($normalized['bureau_identifier'], 4, '0', STR_PAD_LEFT);
        }

        if (isset($normalized['cashier_id'])) {
            $normalized['cashier_id'] = str_pad($normalized['cashier_id'], 20, ' ', STR_PAD_RIGHT);
        }

        if (isset($normalized['operation_date'])) {
            $normalized['operation_date'] = $this->formatDate($normalized['operation_date']);
        }

        if (isset($normalized['currency_amount'])) {
            $normalized['currency_amount'] = $this->formatAmount($normalized['currency_amount'], 18);
        }

        if (isset($normalized['dinar_counter_value'])) {
            $normalized['dinar_counter_value'] = $this->formatAmount($normalized['dinar_counter_value'], 15);
        }

        if (isset($normalized['exchange_rate'])) {
            $normalized['exchange_rate'] = $this->formatExchangeRate($normalized['exchange_rate']);
        }

        if (isset($normalized['currency_code'])) {
            $normalized['currency_code'] = str_pad($normalized['currency_code'], 3, '0', STR_PAD_LEFT);
        }

        return $normalized;
    }

    /**
     * Formate un montant selon les spécifications BCT
     */
    private function formatAmount(string $amount, int $totalLength): string
    {
        // Supprimer les espaces et caractères non numériques sauf le point
        $amount = preg_replace('/[^\d.]/', '', $amount);
        
        // Convertir en float puis formater
        $floatAmount = (float) $amount;
        
        // Format avec 3 décimales
        $formatted = number_format($floatAmount, 3, '.', '');
        
        // Padding à gauche avec des zéros
        return str_pad($formatted, $totalLength, '0', STR_PAD_LEFT);
    }

    /**
     * Formate un taux de change
     */
    private function formatExchangeRate(string $rate): string
    {
        if (empty($rate) || $rate === 'null') {
            return '';
        }

        $rate = preg_replace('/[^\d.]/', '', $rate);
        $floatRate = (float) $rate;
        
        return str_pad(number_format($floatRate, 8, '.', ''), 12, '0', STR_PAD_LEFT);
    }

    /**
     * Formate une date selon le format BCT (JJMMAAAAHHMISS)
     */
    private function formatDate(string $date): string
    {
        if (empty($date)) {
            return '';
        }

        // Essayer de parser différents formats de date
        $formats = [
            'Y-m-d H:i:s',
            'Y-m-d',
            'd/m/Y H:i:s',
            'd/m/Y',
            'YmdHis',
            'dmYHis'
        ];

        foreach ($formats as $format) {
            $dateTime = \DateTime::createFromFormat($format, $date);
            if ($dateTime !== false) {
                return $dateTime->format('dmYHis');
            }
        }

        // Si aucun format ne fonctionne, retourner tel quel
        return $date;
    }
}
