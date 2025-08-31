<?php

namespace App\Applications\BctValidationApp\Validators;

/**
 * Validateur pour les contrôles croisés entre en-tête et détails
 */
class CrossValidator
{
    /**
     * Valide la cohérence entre l'en-tête et les détails
     */
    public function validate(array $header, array $details): array
    {
        $errors = [];

        // 1. Vérifier le nombre d'écritures
        $errors = array_merge($errors, $this->validateNumberOfEntries($header, $details));

        // 2. Vérifier la cohérence des montants
        $errors = array_merge($errors, $this->validateAmountConsistency($header, $details));

        // 3. Vérifier l'unicité des IDs caissier
        $errors = array_merge($errors, $this->validateCashierIdUniqueness($details));

        // 4. Vérifier la cohérence des dates
        $errors = array_merge($errors, $this->validateDateConsistency($header, $details));

        // 5. Vérifier la cohérence des bureaux
        $errors = array_merge($errors, $this->validateOfficeConsistency($header, $details));

        return $errors;
    }

    /**
     * Valide que le nombre d'écritures correspond
     */
    private function validateNumberOfEntries(array $header, array $details): array
    {
        $errors = [];
        $declaredCount = (int)($header['number_of_entries'] ?? 0);
        $actualCount = count($details);

        if ($declaredCount !== $actualCount) {
            $errors[] = [
                'field' => 'header.number_of_entries',
                'message' => "Nombre d'écritures déclaré ($declaredCount) ne correspond pas au nombre réel ($actualCount)",
                'code' => 'ENTRY_COUNT_MISMATCH'
            ];
        }

        return $errors;
    }

    /**
     * Valide la cohérence des montants
     */
    private function validateAmountConsistency(array $header, array $details): array
    {
        $errors = [];
        $declaredTotal = (float)($header['counter_value_dinars'] ?? 0);

        // Calculer la somme des contre-valeurs des détails
        $actualTotal = 0;
        foreach ($details as $detail) {
            // Essayer les deux formats possibles
            $counterValue = $detail['counter_value_dinars'] ?? $detail['dinar_counter_value'] ?? '0';

            // Nettoyer et convertir la valeur (format BCT: 00000005500.000)
            $cleanValue = str_replace([' ', 'TND', ','], '', $counterValue);

            // Si c'est au format BCT avec des zéros de padding, convertir correctement
            if (preg_match('/^0*(\d+)\.(\d{3})$/', $cleanValue, $matches)) {
                $integerPart = (int) $matches[1];
                $decimalPart = (int) $matches[2];
                $actualTotal += $integerPart + ($decimalPart / 1000);
            } else {
                $actualTotal += (float) $cleanValue;
            }
        }

        // Tolérance de 0.01 TND pour les arrondis
        $tolerance = 0.01;
        if (abs($declaredTotal - $actualTotal) > $tolerance) {
            $errors[] = [
                'field' => 'header.counter_value_dinars',
                'message' => sprintf(
                    'Somme des contre-valeurs (%.3f TND) ne correspond pas au total déclaré (%.3f TND)',
                    $actualTotal,
                    $declaredTotal
                ),
                'code' => 'AMOUNT_TOTAL_MISMATCH'
            ];
        }

        return $errors;
    }

    /**
     * Valide l'unicité des IDs caissier par bureau
     */
    private function validateCashierIdUniqueness(array $details): array
    {
        $errors = [];
        $cashierIds = [];

        foreach ($details as $index => $detail) {
            $officeId = $detail['office_id'] ?? '';
            $cashierId = $detail['cashier_id'] ?? '';
            $operationDate = $detail['operation_date'] ?? '';

            if (!empty($cashierId)) {
                $key = $officeId . '_' . $cashierId . '_' . substr($operationDate, 0, 8); // Date sans heure

                if (isset($cashierIds[$key])) {
                    $errors[] = [
                        'field' => "details[$index].cashier_id",
                        'message' => "ID Caissier '$cashierId' déjà utilisé pour ce bureau le même jour",
                        'code' => 'DUPLICATE_CASHIER_ID'
                    ];
                } else {
                    $cashierIds[$key] = true;
                }
            }
        }

        return $errors;
    }

    /**
     * Valide la cohérence des dates
     */
    private function validateDateConsistency(array $header, array $details): array
    {
        $errors = [];
        $declarationPeriod = $header['declaration_period'] ?? '';

        if (!preg_match('/^(\d{2})(\d{4})$/', $declarationPeriod, $matches)) {
            return $errors; // Erreur déjà détectée dans HeaderValidator
        }

        $declaredMonth = (int)$matches[1];
        $declaredYear = (int)$matches[2];

        foreach ($details as $index => $detail) {
            $operationDate = $detail['operation_date'] ?? '';

            if (preg_match('/^\d{2}\/(\d{2})\/(\d{4}) \d{2}:\d{2}:\d{2}$/', $operationDate, $dateMatches)) {
                $operationMonth = (int)$dateMatches[1];
                $operationYear = (int)$dateMatches[2];

                if ($operationMonth !== $declaredMonth || $operationYear !== $declaredYear) {
                    $errors[] = [
                        'field' => "details[$index].operation_date",
                        'message' => 'Date d\'opération hors période déclarée',
                        'code' => 'DATE_OUTSIDE_DECLARED_PERIOD'
                    ];
                }
            }

            // Vérifier les dates d'autorisation si présentes
            $authDate = $detail['bct_authorization_date'] ?? '';
            if (!empty($authDate) && !empty($operationDate)) {
                if ($this->compareDates($authDate, $operationDate) > 0) {
                    $errors[] = [
                        'field' => "details[$index].bct_authorization_date",
                        'message' => 'Date d\'autorisation postérieure à la date d\'opération',
                        'code' => 'INVALID_AUTHORIZATION_DATE'
                    ];
                }
            }
        }

        return $errors;
    }

    /**
     * Valide la cohérence des bureaux
     */
    private function validateOfficeConsistency(array $header, array $details): array
    {
        $errors = [];
        $headerOfficeId = $header['office_id'] ?? '';

        foreach ($details as $index => $detail) {
            $detailOfficeId = $detail['office_id'] ?? '';

            if (!empty($detailOfficeId) && $detailOfficeId !== $headerOfficeId) {
                $errors[] = [
                    'field' => "details[$index].office_id",
                    'message' => 'ID bureau dans les détails doit correspondre à l\'en-tête',
                    'code' => 'OFFICE_ID_INCONSISTENCY'
                ];
            }
        }

        return $errors;
    }

    /**
     * Compare deux dates au format JJ/MM/AAAA hh:mm:ss
     */
    private function compareDates(string $date1, string $date2): int
    {
        // Convert BCT 2025 format to comparable format
        $timestamp1 = $this->convertBctDateToTimestamp($date1);
        $timestamp2 = $this->convertBctDateToTimestamp($date2);

        return $timestamp1 <=> $timestamp2;
    }

    /**
     * Convert BCT 2025 date format to timestamp
     */
    private function convertBctDateToTimestamp(string $bctDate): int
    {
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4}) (\d{2}):(\d{2}):(\d{2})$/', $bctDate, $matches)) {
            $day = (int)$matches[1];
            $month = (int)$matches[2];
            $year = (int)$matches[3];
            $hour = (int)$matches[4];
            $minute = (int)$matches[5];
            $second = (int)$matches[6];

            return mktime($hour, $minute, $second, $month, $day, $year);
        }

        return 0;
    }

    /**
     * Valide la cohérence des coupures de devises
     */
    public function validateCurrencyDenominations(array $details): array
    {
        $errors = [];

        foreach ($details as $index => $detail) {
            $denominations = $detail['currency_denominations'] ?? '';
            $totalAmount = (float)($detail['currency_amount'] ?? 0);

            if (!empty($denominations) && $totalAmount > 0) {
                $calculatedTotal = $this->calculateDenominationsTotal($denominations);

                if (abs($calculatedTotal - $totalAmount) > 0.01) {
                    $errors[] = [
                        'field' => "details[$index].currency_denominations",
                        'message' => sprintf(
                            'Total des coupures (%.2f) ne correspond pas au montant déclaré (%.2f)',
                            $calculatedTotal,
                            $totalAmount
                        ),
                        'code' => 'DENOMINATIONS_AMOUNT_MISMATCH'
                    ];
                }
            }
        }

        return $errors;
    }

    /**
     * Calcule le total des coupures
     */
    private function calculateDenominationsTotal(string $denominations): float
    {
        $total = 0;

        // Format: "50*10 + 20*5" ou array de coupures
        if (is_string($denominations)) {
            preg_match_all('/(\d+(?:\.\d+)?)\*(\d+)/', $denominations, $matches, PREG_SET_ORDER);

            foreach ($matches as $match) {
                $value = (float)$match[1];
                $quantity = (int)$match[2];
                $total += $value * $quantity;
            }
        }

        return $total;
    }
}
