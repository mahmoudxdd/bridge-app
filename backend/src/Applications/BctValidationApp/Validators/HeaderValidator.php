<?php

namespace App\Applications\BctValidationApp\Validators;

/**
 * Validateur pour l'en-tête des déclarations BCT
 */
class HeaderValidator
{
    /**
     * Valide l'en-tête d'une déclaration
     */
    public function validate(array $header): array
    {
        $errors = [];

        // 1. Validation de l'identifiant du bureau de change
        $errors = array_merge($errors, $this->validateOfficeId($header));

        // 2. Validation de la période de déclaration
        $errors = array_merge($errors, $this->validateDeclarationPeriod($header));

        // 3. Validation de la contre-valeur en dinars
        $errors = array_merge($errors, $this->validateCounterValueDinars($header));

        // 4. Validation du nombre d'écritures
        $errors = array_merge($errors, $this->validateNumberOfEntries($header));

        // 5. Validation du type d'opération
        $errors = array_merge($errors, $this->validateOperationType($header));

        return $errors;
    }

    /**
     * Valide l'identifiant du bureau de change
     */
    private function validateOfficeId(array $header): array
    {
        $errors = [];
        $officeId = $header['office_id'] ?? null;

        if (empty($officeId)) {
            $errors[] = [
                'field' => 'header.office_id',
                'message' => 'Identifiant du bureau de change obligatoire',
                'code' => 'MISSING_OFFICE_ID'
            ];
        } elseif (!preg_match('/^\d{4}$/', $officeId)) {
            $errors[] = [
                'field' => 'header.office_id',
                'message' => 'Identifiant du bureau doit contenir exactement 4 chiffres',
                'code' => 'INVALID_OFFICE_ID_FORMAT'
            ];
        }

        return $errors;
    }

    /**
     * Valide la période de déclaration
     */
    private function validateDeclarationPeriod(array $header): array
    {
        $errors = [];
        $period = $header['declaration_period'] ?? null;

        if (empty($period)) {
            $errors[] = [
                'field' => 'header.declaration_period',
                'message' => 'Période de déclaration obligatoire',
                'code' => 'MISSING_DECLARATION_PERIOD'
            ];
            return $errors;
        }

        // Format MMAAAA
        if (!preg_match('/^(\d{2})(\d{4})$/', $period, $matches)) {
            $errors[] = [
                'field' => 'header.declaration_period',
                'message' => 'Format de période invalide (attendu: MMAAAA, ex: 072025)',
                'code' => 'INVALID_PERIOD_FORMAT'
            ];
            return $errors;
        }

        $month = (int)$matches[1];
        $year = (int)$matches[2];

        // Validation du mois
        if ($month < 1 || $month > 12) {
            $errors[] = [
                'field' => 'header.declaration_period',
                'message' => 'Mois invalide (doit être entre 01 et 12)',
                'code' => 'INVALID_MONTH'
            ];
        }

        // Validation de l'année
        $currentYear = (int)date('Y');
        if ($year < 2020 || $year > $currentYear + 1) {
            $errors[] = [
                'field' => 'header.declaration_period',
                'message' => "Année invalide (doit être entre 2020 et " . ($currentYear + 1) . ")",
                'code' => 'INVALID_YEAR'
            ];
        }

        return $errors;
    }

    /**
     * Valide la contre-valeur en dinars
     */
    private function validateCounterValueDinars(array $header): array
    {
        $errors = [];
        $counterValue = $header['counter_value_dinars'] ?? null;

        if ($counterValue === null || $counterValue === '') {
            $errors[] = [
                'field' => 'header.counter_value_dinars',
                'message' => 'Contre-valeur en dinars obligatoire',
                'code' => 'MISSING_COUNTER_VALUE'
            ];
            return $errors;
        }

        // Validation du format numérique (14 entiers, 3 décimaux)
        if (!preg_match('/^\d{1,14}(\.\d{1,3})?$/', $counterValue)) {
            $errors[] = [
                'field' => 'header.counter_value_dinars',
                'message' => 'Format de contre-valeur invalide (max 14 entiers, 3 décimaux)',
                'code' => 'INVALID_COUNTER_VALUE_FORMAT'
            ];
        }

        // Validation de la valeur positive
        if (is_numeric($counterValue) && (float)$counterValue < 0) {
            $errors[] = [
                'field' => 'header.counter_value_dinars',
                'message' => 'La contre-valeur ne peut pas être négative',
                'code' => 'NEGATIVE_COUNTER_VALUE'
            ];
        }

        return $errors;
    }

    /**
     * Valide le nombre d'écritures
     */
    private function validateNumberOfEntries(array $header): array
    {
        $errors = [];
        $numberOfEntries = $header['number_of_entries'] ?? null;

        if ($numberOfEntries === null || $numberOfEntries === '') {
            $errors[] = [
                'field' => 'header.number_of_entries',
                'message' => 'Nombre d\'écritures obligatoire',
                'code' => 'MISSING_NUMBER_OF_ENTRIES'
            ];
            return $errors;
        }

        if (!is_numeric($numberOfEntries) || (int)$numberOfEntries != $numberOfEntries || (int)$numberOfEntries <= 0) {
            $errors[] = [
                'field' => 'header.number_of_entries',
                'message' => 'Le nombre d\'écritures doit être un entier positif',
                'code' => 'INVALID_NUMBER_OF_ENTRIES'
            ];
        }

        return $errors;
    }

    /**
     * Valide le type d'opération
     */
    private function validateOperationType(array $header): array
    {
        $errors = [];
        $operationType = $header['operation_type'] ?? null;

        if (!empty($operationType)) {
            $validTypes = ['Purchase', 'Sale', 'Mixed'];
            if (!in_array($operationType, $validTypes)) {
                $errors[] = [
                    'field' => 'header.operation_type',
                    'message' => 'Type d\'opération invalide (Purchase, Sale, Mixed)',
                    'code' => 'INVALID_OPERATION_TYPE'
                ];
            }
        }

        return $errors;
    }
}
