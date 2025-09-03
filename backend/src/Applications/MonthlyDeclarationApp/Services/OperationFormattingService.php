<?php

namespace App\Applications\MonthlyDeclarationApp\Services;

use App\Entity\Operation;

class OperationFormattingService
{
    /**
     * Format operation for API response
     */
    public function formatOperationForApi(Operation $operation): array
    {
        $bureau = $operation->getBureau();

        return [
            'id' => 'OP-' . str_pad($operation->getId(), 6, '0', STR_PAD_LEFT),
            'date' => $operation->getOperationDate()->format('Y-m-d\TH:i:s\Z'),
            'operation_number' => 'OP' . $operation->getOperationDate()->format('Ymd') . str_pad($operation->getId(), 4, '0', STR_PAD_LEFT),
            'type_label' => $this->getOperationTypeLabel($operation->getOperationType()),
            'currency_name' => $this->getCurrencyName($operation->getCurrencyCode()),
            'currency_code' => $operation->getCurrencyCode(),
            'currency_amount' => (float)$operation->getCurrencyAmount(),
            'exchange_rate' => $operation->getExchangeRate() ? (float)$operation->getExchangeRate() : null,
            'dinar_counter_value' => (float)$operation->getDinarCounterValue(),
            'client_name' => trim(($operation->getClientFirstName() ?? '') . ' ' . ($operation->getClientLastName() ?? '')),
            'client_identifier_code' => $operation->getClientIdentifierCode(),
            'status' => $this->getOperationStatus($operation),
            'bureau' => [
                'id' => $bureau->getId(),
                'name' => $bureau->getName(),
                'code' => $bureau->getCode()
            ]
        ];
    }

    /**
     * Format operation in BCT format
     */
    public function formatOperation(Operation $operation): array
    {
        $clientName = trim($operation->getClientFirstName() . ' ' . $operation->getClientLastName());
        $cashierId = trim($operation->getCashierId());

        return [
            // BCT complete format
            'header' => [
                'record_type' => 'E',
                'bureau_identifier' => $operation->getBureau()->getCode(),
                'declaration_period' => $operation->getOperationDate()->format('mY'),
                'cash_balance_counter_value' => sprintf('%019.3f', (float)$operation->getDinarCounterValue()),
                'number_of_entries' => '00001'
            ],
            'detail' => [
                'record_type' => 'D',
                'bureau_identifier' => $operation->getBureau()->getCode(),
                'cashier_id' => $operation->getCashierId(),
                'operation_date' => $operation->getOperationDate()->format('dmYHis'),
                'currency_amount' => sprintf('%018.3f', (float)$operation->getCurrencyAmount()),
                'currency_code' => $operation->getCurrencyCode(),
                'currency_denominations' => $operation->getCurrencyDenominations() ?: '',
                'exchange_rate' => sprintf('%012.8f', (float)$operation->getExchangeRate()),
                'dinar_counter_value' => sprintf('%015.3f', (float)$operation->getDinarCounterValue()),
                'operation_type' => $operation->getOperationType(),
                'authorized_intermediary_for_sale' => $operation->getAuthorizedIntermediaryForSale(),
                'authorized_intermediary_for_domiciliation' => $operation->getAuthorizedIntermediaryForDomiciliation(),
                'sale_voucher_ia' => $operation->getSaleVoucherIa(),
                'deposit_voucher_ia' => $operation->getDepositVoucherIa(),
                'account_withdrawal_voucher' => $operation->getAccountWithdrawalVoucher(),
                'operation_nature_code_av' => $operation->getOperationNatureCodeAv(),
                'operation_nature_code_bp' => $operation->getOperationNatureCodeBp(),
                'bct_authorization_number' => null, // Field not available in entity
                'bct_authorization_date' => null, // Field not available in entity
                'mission_order_number' => null, // Field not available in entity
                'mission_order_date' => null, // Field not available in entity
                'client_identifier_type' => $operation->getClientIdentifierType(),
                'client_identifier_code' => $operation->getClientIdentifierCode(),
                'client_last_name' => $operation->getClientLastName(),
                'client_first_name' => $operation->getClientFirstName(),
                'country_of_origin_code' => $operation->getCountryOfOriginCode(),
                'client_nationality' => $operation->getClientNationality(),
                'purchase_voucher_number' => null, // Field not available in entity
                'customs_declaration_number' => null, // Field not available in entity
                'customs_declaration_date' => null, // Field not available in entity
                'export_authorization_number' => null, // Field not available in entity
                'initial_sale_voucher' => null, // Field not available in entity
                'initial_sale_intermediary' => null, // Field not available in entity
                'initial_purchase_voucher_nr' => null, // Field not available in entity
                'initial_purchase_intermediary_nr' => null // Field not available in entity
            ],
            // Simplified display data for interface
            'display' => [
                'id' => $operation->getId(),
                'date' => $operation->getOperationDate()->format('d/m/Y'),
                'operation_date' => $operation->getOperationDate()->format('Y-m-d'),
                'operation_number' => 'OP-' . $operation->getOperationDate()->format('Y') . '-' . str_pad($operation->getId(), 3, '0', STR_PAD_LEFT),
                'operation_type' => $operation->getOperationType(),
                'type_label' => $this->getOperationTypeLabel($operation->getOperationType()),
                'currency_code' => $operation->getCurrencyCode(),
                'currency_name' => $this->getCurrencyName($operation->getCurrencyCode()),
                'currency_amount' => (float)$operation->getCurrencyAmount(),
                'exchange_rate' => (float)$operation->getExchangeRate(),
                'dinar_counter_value' => (float)$operation->getDinarCounterValue(),
                'client_first_name' => $operation->getClientFirstName() ?: '',
                'client_last_name' => $operation->getClientLastName() ?: '',
                'client_name' => $clientName ?: 'Client non spécifié',
                'client_identifier_code' => $operation->getClientIdentifierCode() ?: '',
                'cashier_id' => $cashierId ?: 'N/A',
                'status' => 'VALIDEE',
                'created_at' => $operation->getCreatedAt()->format('Y-m-d H:i:s')
            ]
        ];
    }

    /**
     * Convert Operation entities to array format for PDF generation
     */
    public function convertOperationsToArray(array $operationEntities): array
    {
        $operations = [];

        foreach ($operationEntities as $operation) {
            $operations[] = [
                'operation_type' => $operation->getOperationType(),
                'currency_code' => $operation->getCurrencyCode(),
                'currency_amount' => $operation->getCurrencyAmount(),
                'exchange_rate' => $operation->getExchangeRate(),
                'dinar_counter_value' => $operation->getDinarCounterValue(),
                'amount_tnd' => $operation->getDinarCounterValue(), // Same as dinar_counter_value
                'operation_date' => $operation->getOperationDate()->format('Y-m-d'),
                'client_last_name' => $operation->getClientLastName(),
                'client_first_name' => $operation->getClientFirstName() ?? '',
                'client_cin' => $operation->getClientIdentifierCode(),
                'client_identifier_type' => $operation->getClientIdentifierType(),
                'client_nationality' => $operation->getClientNationality(),
                'country_of_origin_code' => $operation->getCountryOfOriginCode(),
                'cashier_id' => $operation->getCashierId(),
                'operation_nature_code_av' => $operation->getOperationNatureCodeAv(),
                'operation_nature_code_bp' => $operation->getOperationNatureCodeBp(),
                'currency_denominations' => $operation->getCurrencyDenominations()
            ];
        }

        return $operations;
    }

    /**
     * Get operation type label
     */
    public function getOperationTypeLabel(string $type): string
    {
        $labels = [
            'A0' => 'Achat direct',
            'A1' => 'Achat banque',
            'A2' => 'Achat bureau',
            'V0' => 'Vente directe',
            'V1' => 'Vente banque',
            'V2' => 'Vente intermédiaire',
            'V3' => 'Vente bureau'
        ];

        return $labels[$type] ?? 'Type inconnu';
    }

    /**
     * Get currency name from code
     */
    public function getCurrencyName(string $code): string
    {
        $currencies = [
            '978' => 'Euro',
            '840' => 'Dollar US',
            '826' => 'Livre Sterling',
            '756' => 'Franc Suisse',
            '392' => 'Yen Japonais',
            '124' => 'Dollar Canadien'
        ];

        return $currencies[$code] ?? 'Devise inconnue';
    }

    /**
     * Get operation status
     */
    public function getOperationStatus(Operation $operation): string
    {
        // For now, return a simple status based on creation date
        $daysSinceCreation = $operation->getCreatedAt()->diff(new \DateTimeImmutable())->days;

        if ($daysSinceCreation < 1) {
            return 'EN_ATTENTE';
        } elseif ($daysSinceCreation < 7) {
            return 'VALIDEE';
        } else {
            return 'DECLAREE';
        }
    }

    /**
     * Generate sample BCT operations for testing
     */
    public function generateSampleBctOperations($bureau, int $month, int $year): array
    {
        $operations = [];
        $operationCount = rand(3, 8);

        $currencies = [
            ['code' => '840', 'name' => 'USD'],
            ['code' => '978', 'name' => 'EUR'],
            ['code' => '826', 'name' => 'GBP']
        ];

        $operationTypes = ['A0', 'A1', 'V0', 'V1'];

        for ($i = 0; $i < $operationCount; $i++) {
            $currency = $currencies[array_rand($currencies)];
            $operationType = $operationTypes[array_rand($operationTypes)];
            $amount = rand(100, 2000);
            $rate = rand(280, 350) / 100;
            $dinarValue = $amount * $rate;

            $day = rand(1, 28);
            $hour = rand(8, 17);
            $minute = rand(0, 59);

            $operations[] = [
                'header' => [
                    'record_type' => 'E',
                    'office_id' => $bureau->getCode(),
                    'declaration_period' => sprintf('%02d/%04d', $month, $year),
                    'counter_value_dinars' => sprintf('%.2f', $dinarValue),
                    'number_of_entries' => '1'
                ],
                'detail' => [
                    'record_type' => 'D',
                    'bureau_identifier' => $bureau->getCode(),
                    'cashier_id' => 'CAISSIER01',
                    'operation_date' => sprintf('%02d/%02d/%04d %02d:%02d:00', $day, $month, $year, $hour, $minute),
                    'currency_amount' => sprintf('%.2f', $amount),
                    'currency_code' => $currency['code'],
                    'currency_denominations' => $this->generateDenominations($amount),
                    'exchange_rate' => sprintf('%.3f', $rate),
                    'dinar_counter_value' => sprintf('%.2f', $dinarValue),
                    'operation_type' => $operationType,
                    'operation_nature_code_av' => strpos($operationType, 'A') === 0 ? '1' : '8',
                    'operation_nature_code_bp' => '0520',
                    'client_identifier_type' => rand(0, 1) ? 'C' : 'E',
                    'client_identifier_code' => $this->generateClientId(),
                    'client_last_name' => $this->generateClientName(),
                    'client_first_name' => $this->generateFirstName(),
                    'client_nationality' => 'Tunisienne',
                    'country_of_origin_code' => '788'
                ]
            ];
        }

        return $operations;
    }

    /**
     * Generate currency denominations
     */
    private function generateDenominations(float $amount): string
    {
        $denominations = [];
        $remaining = $amount;

        $bills = [500, 200, 100, 50, 20, 10, 5];

        foreach ($bills as $bill) {
            if ($remaining >= $bill) {
                $count = intval($remaining / $bill);
                if ($count > 0) {
                    $denominations[] = $bill . '*' . $count;
                    $remaining -= $bill * $count;
                }
            }
        }

        return implode('+', $denominations);
    }

    /**
     * Generate sample client ID
     */
    private function generateClientId(): string
    {
        return sprintf('%08d', rand(10000000, 99999999));
    }

    /**
     * Generate sample client name
     */
    private function generateClientName(): string
    {
        $names = ['Ben Ahmed', 'Trabelsi', 'Bouazizi', 'Khelifi', 'Mansouri', 'Gharbi', 'Sassi', 'Jemli'];
        return $names[array_rand($names)];
    }

    /**
     * Generate sample first name
     */
    private function generateFirstName(): string
    {
        $names = ['Mohamed', 'Ahmed', 'Fatma', 'Amel', 'Karim', 'Sonia', 'Hedi', 'Leila'];
        return $names[array_rand($names)];
    }
}
