<?php

namespace App\Applications\BctValidationApp\Validators;

use App\Applications\BctValidationApp\Services\ValidationConfigService;

/**
 * Validateur pour les détails des opérations BCT
 */
class DetailsValidator
{
    private const OPERATION_CODES = ['A0', 'A1', 'A2', 'V0', 'V1', 'V2', 'V3'];
    private const NATURE_CODES_PURCHASE = [1, 2, 3, 4, 5, 6, 7]; // A0
    private const NATURE_CODES_SALE = [8, 9, 10, 11]; // V0

    private ValidationConfigService $configService;

    public function __construct(ValidationConfigService $configService = null)
    {
        $this->configService = $configService ?? new ValidationConfigService();
        // Configuration permissive par défaut pour l'acceptation de fichiers
        $this->configService->configureForFileAcceptance();
    }

    /**
     * Valide un détail d'opération
     */
    public function validate(array $detail, array $header, int $index): array
    {
        $errors = [];

        // 1. Validation des champs obligatoires seulement
        $errors = array_merge($errors, $this->validateRequiredFields($detail, $header, $index));

        // 2. Validation des champs communs (plus permissive)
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
     * Valide uniquement les champs obligatoires
     */
    private function validateRequiredFields(array $detail, array $header, int $index): array
    {
        $errors = [];

        // Champs absolument obligatoires pour toutes les opérations
        $requiredFields = [
            'operation_type' => 'Type d\'opération obligatoire',
            'currency_code' => 'Code devise obligatoire',
            'currency_amount' => 'Montant en devise obligatoire'
        ];

        // Champs conditionnellement obligatoires selon le type d'opération
        $operationType = $detail['operation_type'] ?? '';

        // Pour A0, V0, V2: taux de change et contre-valeur obligatoires
        if (in_array($operationType, ['A0', 'V0', 'V2'])) {
            $requiredFields['exchange_rate'] = 'Taux de change obligatoire';
            $requiredFields['dinar_counter_value'] = 'Contre-valeur en dinars obligatoire';
        }

        // Pour A0 et V0: informations client obligatoires (opérations directes)
        if (in_array($operationType, ['A0', 'V0'])) {
            $requiredFields['client_last_name'] = 'Nom du client obligatoire pour opérations directes';
            $requiredFields['client_first_name'] = 'Prénom du client obligatoire pour opérations directes';
        }

        foreach ($requiredFields as $field => $message) {
            if (!isset($detail[$field]) || $detail[$field] === '' || $detail[$field] === null) {
                $errors[] = [
                    'field' => "details[$index].$field",
                    'message' => $message,
                    'code' => 'MISSING_REQUIRED_FIELD',
                    'operation_index' => $index,
                    'line_number' => $this->estimateLineNumber($index, $field),
                    'suggested_fix' => $this->getSuggestedFix($field),
                    'severity' => 'error'
                ];
            }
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

        // Type d'enregistrement (optionnel, défaut à 'D')
        $recordType = $detail['record_type'] ?? 'D';
        if ($recordType !== 'D') {
            $errors[] = [
                'field' => "$prefix.record_type",
                'message' => 'Type d\'enregistrement doit être "D"',
                'code' => 'INVALID_RECORD_TYPE'
            ];
        }

        // Identifiant du bureau (vérifier cohérence si présent)
        $detailOfficeId = $detail['bureau_identifier'] ?? $detail['office_id'] ?? '';
        $headerOfficeId = $header['office_id'] ?? $header['bureau_identifier'] ?? '';
        if (!empty($detailOfficeId) && !empty($headerOfficeId) && $detailOfficeId !== $headerOfficeId) {
            $errors[] = [
                'field' => "$prefix.bureau_identifier",
                'message' => 'L\'identifiant du bureau doit correspondre à celui de l\'en-tête',
                'code' => 'OFFICE_ID_MISMATCH'
            ];
        }

        // ID Caissier (optionnel mais recommandé)
        $cashierId = $detail['cashier_id'] ?? '';
        if (!empty($cashierId)) {
            if (strlen($cashierId) > 20 || !preg_match('/^[a-zA-Z0-9]+$/', $cashierId)) {
                $errors[] = [
                    'field' => "$prefix.cashier_id",
                    'message' => 'ID Caissier invalide (max 20 caractères alphanumériques)',
                    'code' => 'INVALID_CASHIER_ID'
                ];
            }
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

        // Format BCT 2025: JJ/MM/AAAA hh:mm:ss
        if (!preg_match('/^(\d{2})\/(\d{2})\/(\d{4}) (\d{2}):(\d{2}):(\d{2})$/', $operationDate, $matches)) {
            $errors[] = [
                'field' => "$prefix.operation_date",
                'message' => 'Format de date invalide',
                'code' => 'INVALID_DATE_FORMAT',
                'suggested_fix' => 'Format requis: JJ/MM/AAAA hh:mm:ss (ex: 15/07/2024 14:30:52)'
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
        if (preg_match('/^(\d{2})\/(\d{4})$/', $declarationPeriod, $periodMatches)) {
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
        $natureCode = null; // Initialiser la variable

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

        // Code nature opération (seulement requis en mode strict)
        $natureCode = $detail['nature_code'] ?? null;
        if ($this->configService->requiresNatureCodes()) {
            if (!in_array($natureCode, self::NATURE_CODES_PURCHASE)) {
                $errors[] = [
                    'field' => "$prefix.nature_code",
                    'message' => 'Code nature invalide pour A0 (1-7)',
                    'code' => 'INVALID_NATURE_CODE_A0'
                ];
            }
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

        // Code nature opération pour vente (seulement requis en mode strict)
        if ($this->configService->requiresNatureCodes()) {
            $natureCode = $detail['purchase_sale_nature_code'] ?? null;
            if (!in_array($natureCode, self::NATURE_CODES_SALE)) {
                $errors[] = [
                    'field' => "$prefix.purchase_sale_nature_code",
                    'message' => 'Code nature invalide pour V0 (8-11)',
                    'code' => 'INVALID_NATURE_CODE_V0'
                ];
            }
        } else {
            $natureCode = null; // Pas de validation en mode permissif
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

        // ID intermédiaire agréé obligatoire seulement en mode strict
        if ($this->configService->requiresIntermediaryForA1A2()) {
            if (empty($detail['authorized_intermediary_id'] ?? '')) {
                $errors[] = [
                    'field' => "$prefix.authorized_intermediary_id",
                    'message' => 'ID intermédiaire agréé obligatoire pour A1/A2',
                    'code' => 'MISSING_INTERMEDIARY_ID'
                ];
            }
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

        // Déduplication des erreurs
        return $this->deduplicateErrors($errors);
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

    /**
     * Estime le numéro de ligne approximatif d'un champ dans le fichier JSON
     */
    private function estimateLineNumber(int $operationIndex, string $field): int
    {
        // Ligne de base : en-tête du fichier (environ 3 lignes)
        $baseLine = 3;

        // Chaque opération prend environ 40 lignes
        $operationStartLine = $baseLine + ($operationIndex * 40);

        // Mapping approximatif des champs dans une opération
        $fieldLineOffsets = [
            'operation_type' => 15,
            'currency_code' => 12,
            'currency_amount' => 11,
            'exchange_rate' => 13,
            'dinar_counter_value' => 14,
            'client_last_name' => 25,
            'client_first_name' => 26,
            'operation_date' => 8,
            'cashier_id' => 7,
            'client_identifier_code' => 24
        ];

        $offset = $fieldLineOffsets[$field] ?? 20;
        return $operationStartLine + $offset;
    }

    /**
     * Retourne une suggestion de correction pour un champ
     */
    private function getSuggestedFix(string $field): string
    {
        $suggestions = [
            'operation_type' => 'Utilisez: A0 (achat direct), A1/A2 (achat avec intermédiaire), V0 (vente directe), V1/V2/V3 (vente avec intermédiaire)',
            'currency_code' => 'Utilisez les codes ISO: 978 (EUR), 840 (USD), 826 (GBP), etc.',
            'currency_amount' => 'Format requis: montant numérique positif avec 3 décimales max (ex: 1500.000)',
            'exchange_rate' => 'Format requis: taux avec 8 décimales max (ex: 003.66700000)',
            'dinar_counter_value' => 'Format requis: contre-valeur en dinars avec 3 décimales (ex: 00000005500.000)',
            'client_last_name' => 'Nom de famille du client obligatoire (caractères alphabétiques)',
            'client_first_name' => 'Prénom du client recommandé',
            'operation_date' => 'Format requis: DDMMAAAAHHMISS (ex: 15122025143000)',
            'cashier_id' => 'Identifiant du caissier (max 20 caractères alphanumériques)',
            'client_identifier_code' => 'Code d\'identification du client (CIN, passeport, etc.)'
        ];

        return $suggestions[$field] ?? 'Vérifiez la valeur et le format de ce champ selon les spécifications BCT';
    }
}
