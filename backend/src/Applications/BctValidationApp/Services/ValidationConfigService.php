<?php

namespace App\Applications\BctValidationApp\Services;

/**
 * Service de configuration pour les règles de validation BCT
 * Permet d'ajuster la sévérité des validations selon le contexte
 */
class ValidationConfigService
{
    private bool $strictMode = false;
    private bool $allowNullOptionalFields = true;
    private bool $requireIntermediaryForA1A2 = false;
    private bool $requireNatureCodesForOperations = false;

    /**
     * Active le mode strict (toutes les règles BCT appliquées)
     */
    public function enableStrictMode(): void
    {
        $this->strictMode = true;
        $this->allowNullOptionalFields = false;
        $this->requireIntermediaryForA1A2 = true;
        $this->requireNatureCodesForOperations = true;
    }

    /**
     * Active le mode permissif (pour les tests et imports)
     */
    public function enablePermissiveMode(): void
    {
        $this->strictMode = false;
        $this->allowNullOptionalFields = true;
        $this->requireIntermediaryForA1A2 = false;
        $this->requireNatureCodesForOperations = false;
    }

    /**
     * Vérifie si le mode strict est activé
     */
    public function isStrictMode(): bool
    {
        return $this->strictMode;
    }

    /**
     * Vérifie si les champs optionnels null sont autorisés
     */
    public function allowsNullOptionalFields(): bool
    {
        return $this->allowNullOptionalFields;
    }

    /**
     * Vérifie si l'intermédiaire est requis pour A1/A2
     */
    public function requiresIntermediaryForA1A2(): bool
    {
        return $this->requireIntermediaryForA1A2;
    }

    /**
     * Vérifie si les codes nature sont requis
     */
    public function requiresNatureCodes(): bool
    {
        return $this->requireNatureCodesForOperations;
    }

    /**
     * Retourne les champs considérés comme optionnels
     */
    public function getOptionalFields(): array
    {
        return [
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
            'purchase_voucher_number',
            'customs_declaration_number',
            'customs_declaration_date',
            'export_authorization_number',
            'initial_sale_voucher',
            'initial_sale_intermediary',
            'initial_purchase_voucher_nr',
            'initial_purchase_intermediary_nr',
            'client_first_name',
            'country_of_origin_code',
            'client_nationality',
            'currency_denominations'
        ];
    }

    /**
     * Vérifie si un champ est considéré comme optionnel
     */
    public function isOptionalField(string $fieldName): bool
    {
        return in_array($fieldName, $this->getOptionalFields());
    }

    /**
     * Retourne les codes nature par défaut pour chaque type d'opération
     */
    public function getDefaultNatureCodes(): array
    {
        return [
            'A0' => '1', // Code nature par défaut pour achat direct
            'A1' => '2', // Code nature par défaut pour achat avec intermédiaire
            'A2' => '3', // Code nature par défaut pour achat avec intermédiaire spécialisé
            'V0' => '8', // Code nature par défaut pour vente directe
            'V1' => '9', // Code nature par défaut pour vente avec intermédiaire
            'V2' => '10', // Code nature par défaut pour vente avec banque
            'V3' => '11'  // Code nature par défaut pour vente spécialisée
        ];
    }

    /**
     * Retourne un code nature par défaut pour un type d'opération
     */
    public function getDefaultNatureCode(string $operationType): ?string
    {
        $defaults = $this->getDefaultNatureCodes();
        return $defaults[$operationType] ?? null;
    }

    /**
     * Configuration pour les tests d'acceptation de fichiers
     */
    public function configureForFileAcceptance(): void
    {
        $this->enablePermissiveMode();
        
        // Configuration spécifique pour l'acceptation de fichiers
        $this->allowNullOptionalFields = true;
        $this->requireIntermediaryForA1A2 = false;
        $this->requireNatureCodesForOperations = false;
    }

    /**
     * Configuration pour la validation finale avant soumission BCT
     */
    public function configureForBctSubmission(): void
    {
        $this->enableStrictMode();
        
        // Configuration stricte pour soumission BCT
        $this->allowNullOptionalFields = false;
        $this->requireIntermediaryForA1A2 = true;
        $this->requireNatureCodesForOperations = true;
    }

    /**
     * Retourne la configuration actuelle sous forme de tableau
     */
    public function getCurrentConfig(): array
    {
        return [
            'strict_mode' => $this->strictMode,
            'allow_null_optional_fields' => $this->allowNullOptionalFields,
            'require_intermediary_for_a1a2' => $this->requireIntermediaryForA1A2,
            'require_nature_codes' => $this->requireNatureCodesForOperations,
            'optional_fields_count' => count($this->getOptionalFields())
        ];
    }
}
