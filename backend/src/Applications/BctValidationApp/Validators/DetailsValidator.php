<?php

namespace App\Applications\BctValidationApp\Validators;

/**
 * Validateur pour les détails des opérations BCT
 */
class DetailsValidator
{
    private const OPERATION_CODES = ['A0', 'A1', 'A2', 'V0', 'V1', 'V2', 'V3'];
    private const NATURE_CODES_PURCHASE = [1, 2, 3, 4, 5, 6, 7]; // A0
    private const NATURE_CODES_SALE = [8, 9, 10, 11]; // V0

    /**
     * Valide un détail d'opération
     */
    public function validate(array $detail, array $header, int $index): array
    {
        $errors = [];

        // 1. Validation des champs communs
        $errors = array_merge($errors, $this->validateCommonFields($detail, $header, $index));

        // 2. Validation spécifique par type d'opération
        $operationCode = $detail['operation_code'] ?? '';
        switch ($operationCode) {
            case 'A0':
                $errors = array_merge($errors, $this->validateA0Operation($detail, $index));
                break;
            case 'V0':
                $errors = array_merge($errors, $this->validateV0Operation($detail, $index));
                break;
            case 'A1':
            case 'A2':
                $errors = array_merge($errors, $this->validateA1A2Operation($detail, $index));
                break;
            case 'V1':
            case 'V2':
            case 'V3':
                $errors = array_merge($errors, $this->validateV1V2V3Operation($detail, $index));
                break;
        }

        return $errors;
    }

    /**
     * Valide les champs communs à toutes les opérations
     */
    private function validateCommonFields(array $detail, array $header, int $index): array
    {
        $errors = [];
        $prefix = "details[$index]";

        // Type d'enregistrement
        if (($detail['record_type'] ?? '') !== 'D') {
            $errors[] = [
                'field' => "$prefix.record_type",
                'message' => 'Type d\'enregistrement doit être "D"',
                'code' => 'INVALID_RECORD_TYPE'
            ];
        }

        // Identifiant du bureau
        $detailOfficeId = $detail['office_id'] ?? '';
        $headerOfficeId = $header['office_id'] ?? '';
        if ($detailOfficeId !== $headerOfficeId) {
            $errors[] = [
                'field' => "$prefix.office_id",
                'message' => 'L\'identifiant du bureau doit correspondre à celui de l\'en-tête',
                'code' => 'OFFICE_ID_MISMATCH'
            ];
        }

        // ID Caissier
        $cashierId = $detail['cashier_id'] ?? '';
        if (empty($cashierId)) {
            $errors[] = [
                'field' => "$prefix.cashier_id",
                'message' => 'ID Caissier obligatoire',
                'code' => 'MISSING_CASHIER_ID'
            ];
        } elseif (strlen($cashierId) > 20 || !preg_match('/^[a-zA-Z0-9]+$/', $cashierId)) {
            $errors[] = [
                'field' => "$prefix.cashier_id",
                'message' => 'ID Caissier invalide (max 20 caractères alphanumériques)',
                'code' => 'INVALID_CASHIER_ID'
            ];
        }

        // Date de l'opération
        $errors = array_merge($errors, $this->validateOperationDate($detail, $header, $index));

        // Montant en devises
        $errors = array_merge($errors, $this->validateCurrencyAmount($detail, $index));

        // Code devise
        $errors = array_merge($errors, $this->validateCurrencyCode($detail, $index));

        // Code opération
        $operationCode = $detail['operation_code'] ?? '';
        if (!in_array($operationCode, self::OPERATION_CODES)) {
            $errors[] = [
                'field' => "$prefix.operation_code",
                'message' => 'Code opération invalide (' . implode(', ', self::OPERATION_CODES) . ')',
                'code' => 'INVALID_OPERATION_CODE'
            ];
        }

        return $errors;
    }

    /**
     * Valide la date de l'opération
     */
    private function validateOperationDate(array $detail, array $header, int $index): array
    {
        $errors = [];
        $prefix = "details[$index]";
        $operationDate = $detail['operation_date'] ?? '';

        if (empty($operationDate)) {
            $errors[] = [
                'field' => "$prefix.operation_date",
                'message' => 'Date de l\'opération obligatoire',
                'code' => 'MISSING_OPERATION_DATE'
            ];
            return $errors;
        }

        // Format JJMMAAAAhhmmss
        if (!preg_match('/^(\d{2})(\d{2})(\d{4})(\d{2})(\d{2})(\d{2})$/', $operationDate, $matches)) {
            $errors[] = [
                'field' => "$prefix.operation_date",
                'message' => 'Format de date invalide (attendu: JJMMAAAAhhmmss)',
                'code' => 'INVALID_DATE_FORMAT'
            ];
            return $errors;
        }

        $day = (int)$matches[1];
        $month = (int)$matches[2];
        $year = (int)$matches[3];
        $hour = (int)$matches[4];
        $minute = (int)$matches[5];
        $second = (int)$matches[6];

        // Validation de la date
        if (!checkdate($month, $day, $year)) {
            $errors[] = [
                'field' => "$prefix.operation_date",
                'message' => 'Date invalide',
                'code' => 'INVALID_DATE'
            ];
        }

        // Validation de l'heure
        if ($hour > 23 || $minute > 59 || $second > 59) {
            $errors[] = [
                'field' => "$prefix.operation_date",
                'message' => 'Heure invalide',
                'code' => 'INVALID_TIME'
            ];
        }

        // Vérifier que la date est dans la période déclarée
        $declarationPeriod = $header['declaration_period'] ?? '';
        if (preg_match('/^(\d{2})(\d{4})$/', $declarationPeriod, $periodMatches)) {
            $declaredMonth = (int)$periodMatches[1];
            $declaredYear = (int)$periodMatches[2];

            if ($month !== $declaredMonth || $year !== $declaredYear) {
                $errors[] = [
                    'field' => "$prefix.operation_date",
                    'message' => 'La date de l\'opération doit être dans la période déclarée',
                    'code' => 'DATE_OUTSIDE_PERIOD'
                ];
            }
        }

        return $errors;
    }

    /**
     * Valide le montant en devises
     */
    private function validateCurrencyAmount(array $detail, int $index): array
    {
        $errors = [];
        $prefix = "details[$index]";
        $amount = $detail['currency_amount'] ?? null;

        if ($amount === null || $amount === '') {
            $errors[] = [
                'field' => "$prefix.currency_amount",
                'message' => 'Montant en devises obligatoire',
                'code' => 'MISSING_CURRENCY_AMOUNT'
            ];
            return $errors;
        }

        // Format numérique (14 entiers, 3 décimaux)
        if (!preg_match('/^\d{1,14}(\.\d{1,3})?$/', $amount)) {
            $errors[] = [
                'field' => "$prefix.currency_amount",
                'message' => 'Format de montant invalide (max 14 entiers, 3 décimaux)',
                'code' => 'INVALID_AMOUNT_FORMAT'
            ];
        }

        // Valeur positive
        if (is_numeric($amount) && (float)$amount <= 0) {
            $errors[] = [
                'field' => "$prefix.currency_amount",
                'message' => 'Le montant doit être positif',
                'code' => 'NEGATIVE_AMOUNT'
            ];
        }

        return $errors;
    }

    /**
     * Valide le code devise
     */
    private function validateCurrencyCode(array $detail, int $index): array
    {
        $errors = [];
        $prefix = "details[$index]";
        $currencyCode = $detail['currency_code'] ?? '';

        if (empty($currencyCode)) {
            $errors[] = [
                'field' => "$prefix.currency_code",
                'message' => 'Code devise obligatoire',
                'code' => 'MISSING_CURRENCY_CODE'
            ];
        } elseif (!preg_match('/^\d{3}$/', $currencyCode)) {
            $errors[] = [
                'field' => "$prefix.currency_code",
                'message' => 'Code devise doit être un code ISO numérique à 3 chiffres',
                'code' => 'INVALID_CURRENCY_CODE_FORMAT'
            ];
        }

        return $errors;
    }

    /**
     * Valide une opération A0 (Achat auprès d'un client)
     */
    private function validateA0Operation(array $detail, int $index): array
    {
        $errors = [];
        $prefix = "details[$index]";

        // Cours d'achat obligatoire
        $exchangeRate = $detail['exchange_rate'] ?? null;
        if (empty($exchangeRate)) {
            $errors[] = [
                'field' => "$prefix.exchange_rate",
                'message' => 'Cours d\'achat obligatoire pour opération A0',
                'code' => 'MISSING_EXCHANGE_RATE'
            ];
        } elseif (!preg_match('/^\d{1,3}(\.\d{1,8})?$/', $exchangeRate)) {
            $errors[] = [
                'field' => "$prefix.exchange_rate",
                'message' => 'Format de cours invalide (3 entiers, 8 décimaux)',
                'code' => 'INVALID_EXCHANGE_RATE_FORMAT'
            ];
        }

        // Code nature opération
        $natureCode = $detail['nature_code'] ?? null;
        if (!in_array($natureCode, self::NATURE_CODES_PURCHASE)) {
            $errors[] = [
                'field' => "$prefix.nature_code",
                'message' => 'Code nature invalide pour A0 (1-7)',
                'code' => 'INVALID_NATURE_CODE_A0'
            ];
        }

        // Validations conditionnelles selon le code nature
        if ($natureCode == 7) {
            $errors = array_merge($errors, $this->validateAuthorizationFields($detail, $index));
        }

        if ($natureCode == 6) {
            $errors = array_merge($errors, $this->validateMissionOrderFields($detail, $index));
        }

        // Validation selon le montant CVD
        $counterValue = (float)($detail['counter_value_dinars'] ?? 0);
        if ($counterValue > 5000) {
            $errors = array_merge($errors, $this->validateClientIdentity($detail, $index));
        }

        if ($counterValue >= 20000) {
            $errors = array_merge($errors, $this->validateCustomsDeclaration($detail, $index));
        }

        return $errors;
    }

    /**
     * Valide une opération V0 (Vente à un client)
     */
    private function validateV0Operation(array $detail, int $index): array
    {
        $errors = [];
        $prefix = "details[$index]";

        // Code nature opération pour vente
        $natureCode = $detail['purchase_sale_nature_code'] ?? null;
        if (!in_array($natureCode, self::NATURE_CODES_SALE)) {
            $errors[] = [
                'field' => "$prefix.purchase_sale_nature_code",
                'message' => 'Code nature invalide pour V0 (8-11)',
                'code' => 'INVALID_NATURE_CODE_V0'
            ];
        }

        // Validations conditionnelles
        if ($natureCode == 11) {
            $errors = array_merge($errors, $this->validateAuthorizationFields($detail, $index));
        }

        if ($natureCode == 8) {
            $errors = array_merge($errors, $this->validatePurchaseReceiptFields($detail, $index));
        }

        return $errors;
    }

    /**
     * Valide les opérations A1/A2 (Achat auprès d'intermédiaires)
     */
    private function validateA1A2Operation(array $detail, int $index): array
    {
        $errors = [];
        $prefix = "details[$index]";

        // ID intermédiaire agréé obligatoire
        if (empty($detail['authorized_intermediary_id'] ?? '')) {
            $errors[] = [
                'field' => "$prefix.authorized_intermediary_id",
                'message' => 'ID intermédiaire agréé obligatoire pour A1/A2',
                'code' => 'MISSING_INTERMEDIARY_ID'
            ];
        }

        return $errors;
    }

    /**
     * Valide les opérations V1/V2/V3 (Vente à intermédiaires/banques)
     */
    private function validateV1V2V3Operation(array $detail, int $index): array
    {
        $errors = [];
        $prefix = "details[$index]";
        $operationCode = $detail['operation_code'] ?? '';

        if ($operationCode === 'V2') {
            // Numéro de bordereau obligatoire pour V2
            if (empty($detail['receipt_number'] ?? '')) {
                $errors[] = [
                    'field' => "$prefix.receipt_number",
                    'message' => 'Numéro de bordereau obligatoire pour V2',
                    'code' => 'MISSING_RECEIPT_NUMBER'
                ];
            }
        }

        return $errors;
    }

    /**
     * Valide les champs d'autorisation BCT
     */
    private function validateAuthorizationFields(array $detail, int $index): array
    {
        $errors = [];
        $prefix = "details[$index]";

        if (empty($detail['bct_authorization_number'] ?? '')) {
            $errors[] = [
                'field' => "$prefix.bct_authorization_number",
                'message' => 'Numéro d\'autorisation BCT obligatoire',
                'code' => 'MISSING_BCT_AUTHORIZATION'
            ];
        }

        if (empty($detail['bct_authorization_date'] ?? '')) {
            $errors[] = [
                'field' => "$prefix.bct_authorization_date",
                'message' => 'Date d\'autorisation BCT obligatoire',
                'code' => 'MISSING_BCT_AUTHORIZATION_DATE'
            ];
        }

        return $errors;
    }

    /**
     * Valide les champs d'ordre de mission
     */
    private function validateMissionOrderFields(array $detail, int $index): array
    {
        $errors = [];
        $prefix = "details[$index]";

        if (empty($detail['mission_order_number'] ?? '')) {
            $errors[] = [
                'field' => "$prefix.mission_order_number",
                'message' => 'Numéro d\'ordre de mission obligatoire',
                'code' => 'MISSING_MISSION_ORDER'
            ];
        }

        if (empty($detail['mission_order_date'] ?? '')) {
            $errors[] = [
                'field' => "$prefix.mission_order_date",
                'message' => 'Date d\'ordre de mission obligatoire',
                'code' => 'MISSING_MISSION_ORDER_DATE'
            ];
        }

        return $errors;
    }

    /**
     * Valide l'identité du client
     */
    private function validateClientIdentity(array $detail, int $index): array
    {
        $errors = [];
        $prefix = "details[$index]";

        $requiredFields = [
            'client_id_type' => 'Type d\'identifiant client',
            'client_id_code' => 'Code d\'identifiant client',
            'client_last_name' => 'Nom du client',
            'client_first_name' => 'Prénom du client',
            'client_nationality' => 'Nationalité du client'
        ];

        foreach ($requiredFields as $field => $label) {
            if (empty($detail[$field] ?? '')) {
                $errors[] = [
                    'field' => "$prefix.$field",
                    'message' => "$label obligatoire pour CVD > 5000 TND",
                    'code' => 'MISSING_CLIENT_FIELD'
                ];
            }
        }

        // Vérification nationalité israélienne
        $nationality = $detail['client_nationality'] ?? '';
        if (strtoupper($nationality) === 'ISR' || strtoupper($nationality) === 'ISRAEL') {
            $errors[] = [
                'field' => "$prefix.client_nationality",
                'message' => 'Nationalité israélienne non autorisée',
                'code' => 'FORBIDDEN_NATIONALITY'
            ];
        }

        return $errors;
    }

    /**
     * Valide la déclaration douane
     */
    private function validateCustomsDeclaration(array $detail, int $index): array
    {
        $errors = [];
        $prefix = "details[$index]";

        if (empty($detail['customs_declaration_number'] ?? '')) {
            $errors[] = [
                'field' => "$prefix.customs_declaration_number",
                'message' => 'Numéro de déclaration douane obligatoire pour CVD ≥ 20000 TND',
                'code' => 'MISSING_CUSTOMS_DECLARATION'
            ];
        }

        if (empty($detail['customs_declaration_date'] ?? '')) {
            $errors[] = [
                'field' => "$prefix.customs_declaration_date",
                'message' => 'Date de déclaration douane obligatoire pour CVD ≥ 20000 TND',
                'code' => 'MISSING_CUSTOMS_DECLARATION_DATE'
            ];
        }

        return $errors;
    }

    /**
     * Valide les champs de bordereau d'achat
     */
    private function validatePurchaseReceiptFields(array $detail, int $index): array
    {
        $errors = [];
        $prefix = "details[$index]";

        if (empty($detail['initial_purchase_receipt_number'] ?? '')) {
            $errors[] = [
                'field' => "$prefix.initial_purchase_receipt_number",
                'message' => 'Numéro de bordereau d\'achat initial obligatoire',
                'code' => 'MISSING_PURCHASE_RECEIPT'
            ];
        }

        $originOffice = $detail['origin_office_ia'] ?? '';
        if (empty($originOffice)) {
            $errors[] = [
                'field' => "$prefix.origin_office_ia",
                'message' => 'Bureau/IA d\'origine obligatoire',
                'code' => 'MISSING_ORIGIN_OFFICE'
            ];
        } elseif (!preg_match('/^[BI]/', $originOffice)) {
            $errors[] = [
                'field' => "$prefix.origin_office_ia",
                'message' => 'Bureau/IA d\'origine doit commencer par B ou I',
                'code' => 'INVALID_ORIGIN_OFFICE_FORMAT'
            ];
        }

        return $errors;
    }
}
