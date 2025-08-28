<?php

namespace App\Applications\BctValidationApp\Services;

/**
 * Service pour valider avec les référentiels BCT
 */
class BctReferentialService
{
    // Codes devises ISO valides (exemples principaux)
    private const VALID_CURRENCY_CODES = [
        '840' => 'USD', // Dollar américain
        '978' => 'EUR', // Euro
        '826' => 'GBP', // Livre sterling
        '756' => 'CHF', // Franc suisse
        '392' => 'JPY', // Yen japonais
        '124' => 'CAD', // Dollar canadien
        '036' => 'AUD', // Dollar australien
        '752' => 'SEK', // Couronne suédoise
        '578' => 'NOK', // Couronne norvégienne
        '208' => 'DKK', // Couronne danoise
    ];

    // Codes pays ISO valides (exemples)
    private const VALID_COUNTRY_CODES = [
        '840' => 'USA', // États-Unis
        '250' => 'FRA', // France
        '276' => 'DEU', // Allemagne
        '826' => 'GBR', // Royaume-Uni
        '380' => 'ITA', // Italie
        '724' => 'ESP', // Espagne
        '756' => 'CHE', // Suisse
        '124' => 'CAN', // Canada
        '036' => 'AUS', // Australie
        '392' => 'JPN', // Japon
        '788' => 'TUN', // Tunisie
    ];

    // Codes Balance des Paiements BCT (exemples)
    private const VALID_BOP_CODES = [
        '0510' => 'Voyages d\'affaires',
        '0520' => 'Voyages personnels',
        '0530' => 'Voyages - autres',
        '0610' => 'Transport de passagers',
        '0620' => 'Transport de marchandises',
        '0710' => 'Services de communication',
        '0720' => 'Services informatiques',
        '0810' => 'Services financiers',
        '0820' => 'Assurances',
        '0910' => 'Redevances et droits de licence',
    ];

    // Bureaux de change autorisés (simulé - en réalité depuis base BCT)
    private const AUTHORIZED_OFFICES = [
        '0001' => 'Bureau de Change Test Principal',
        '1234' => 'Bureau de Change Central Tunis',
        '5678' => 'Bureau de Change Aéroport',
        '9012' => 'Bureau de Change Sousse',
        '3456' => 'Bureau de Change Sfax',
        '7890' => 'Bureau de Change Monastir',
    ];

    /**
     * Vérifie si un identifiant de bureau est valide
     */
    public function isValidOfficeId(string $officeId): bool
    {
        return isset(self::AUTHORIZED_OFFICES[$officeId]);
    }

    /**
     * Vérifie si un code devise est valide
     */
    public function isValidCurrencyCode(string $currencyCode): bool
    {
        return isset(self::VALID_CURRENCY_CODES[$currencyCode]);
    }

    /**
     * Vérifie si un code pays est valide
     */
    public function isValidCountryCode(string $countryCode): bool
    {
        return isset(self::VALID_COUNTRY_CODES[$countryCode]);
    }

    /**
     * Vérifie si un code Balance des Paiements est valide
     */
    public function isValidBopCode(string $bopCode): bool
    {
        return isset(self::VALID_BOP_CODES[$bopCode]);
    }

    /**
     * Retourne les informations d'un bureau
     */
    public function getOfficeInfo(string $officeId): ?array
    {
        if (!$this->isValidOfficeId($officeId)) {
            return null;
        }

        return [
            'id' => $officeId,
            'name' => self::AUTHORIZED_OFFICES[$officeId],
            'status' => 'ACTIVE',
            'last_declaration' => '062025' // Exemple
        ];
    }

    /**
     * Retourne les informations d'une devise
     */
    public function getCurrencyInfo(string $currencyCode): ?array
    {
        if (!$this->isValidCurrencyCode($currencyCode)) {
            return null;
        }

        return [
            'code' => $currencyCode,
            'symbol' => self::VALID_CURRENCY_CODES[$currencyCode],
            'decimals' => $currencyCode === '392' ? 0 : 2, // JPY n'a pas de décimales
            'status' => 'ACTIVE'
        ];
    }

    /**
     * Retourne les informations d'un pays
     */
    public function getCountryInfo(string $countryCode): ?array
    {
        if (!$this->isValidCountryCode($countryCode)) {
            return null;
        }

        return [
            'code' => $countryCode,
            'name' => self::VALID_COUNTRY_CODES[$countryCode],
            'restricted' => $countryCode === '376', // Israël
            'status' => 'ACTIVE'
        ];
    }

    /**
     * Vérifie si une nationalité est autorisée
     */
    public function isAuthorizedNationality(string $nationality): bool
    {
        $forbidden = ['ISR', 'ISRAEL', '376'];
        return !in_array(strtoupper($nationality), $forbidden);
    }

    /**
     * Valide un numéro d'autorisation BCT
     */
    public function isValidAuthorizationNumber(string $authNumber): bool
    {
        // Format: BCT/YYYY/NNNN
        return preg_match('/^BCT\/\d{4}\/\d{4}$/', $authNumber);
    }

    /**
     * Valide un numéro d'ordre de mission
     */
    public function isValidMissionOrderNumber(string $orderNumber): bool
    {
        // Format: OM/YYYY/NNNN
        return preg_match('/^OM\/\d{4}\/\d{4}$/', $orderNumber);
    }

    /**
     * Valide un numéro de déclaration douane
     */
    public function isValidCustomsDeclarationNumber(string $declarationNumber): bool
    {
        // Format: CD/YYYY/NNNNNN
        return preg_match('/^CD\/\d{4}\/\d{6}$/', $declarationNumber);
    }

    /**
     * Retourne tous les codes devises valides
     */
    public function getValidCurrencyCodes(): array
    {
        return array_keys(self::VALID_CURRENCY_CODES);
    }

    /**
     * Retourne tous les codes pays valides
     */
    public function getValidCountryCodes(): array
    {
        return array_keys(self::VALID_COUNTRY_CODES);
    }

    /**
     * Retourne tous les codes BOP valides
     */
    public function getValidBopCodes(): array
    {
        return array_keys(self::VALID_BOP_CODES);
    }

    /**
     * Retourne tous les bureaux autorisés
     */
    public function getAuthorizedOffices(): array
    {
        return self::AUTHORIZED_OFFICES;
    }

    /**
     * Vérifie la cohérence d'une période de déclaration
     */
    public function isValidDeclarationPeriod(string $period): bool
    {
        if (!preg_match('/^(\d{2})(\d{4})$/', $period, $matches)) {
            return false;
        }

        $month = (int)$matches[1];
        $year = (int)$matches[2];
        $currentYear = (int)date('Y');
        $currentMonth = (int)date('m');

        // Vérifications de base
        if ($month < 1 || $month > 12) {
            return false;
        }

        if ($year < 2020 || $year > $currentYear + 1) {
            return false;
        }

        // Ne pas permettre de déclarer plus de 3 mois dans le futur
        $periodTimestamp = mktime(0, 0, 0, $month, 1, $year);
        $maxAllowedTimestamp = mktime(0, 0, 0, $currentMonth + 3, 1, $currentYear);

        return $periodTimestamp <= $maxAllowedTimestamp;
    }

    /**
     * Simule une requête à la base BCT pour vérifier un bureau
     */
    public function checkOfficeWithBctDatabase(string $officeId): array
    {
        // En réalité, ceci ferait une requête HTTP à l'API BCT
        // Pour la simulation, on retourne des données fictives
        
        if ($this->isValidOfficeId($officeId)) {
            return [
                'exists' => true,
                'status' => 'ACTIVE',
                'last_declaration' => '062025',
                'compliance_score' => 95.5
            ];
        }

        return [
            'exists' => false,
            'status' => null,
            'last_declaration' => null,
            'compliance_score' => null
        ];
    }
}
