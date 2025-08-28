<?php

namespace App\Applications\FileValidationApp\Services;

use App\Entity\DeclarationFile;
use App\Applications\FileValidationApp\ValueObjects\ValidationResult;
use App\Applications\FileValidationApp\ValueObjects\ValidationError;
use App\Applications\FileValidationApp\Parsers\FileParserInterface;
use App\Applications\FileValidationApp\Parsers\PdfParser;
use App\Applications\FileValidationApp\Parsers\CsvParser;
use App\Applications\FileValidationApp\Parsers\JsonParser;
use App\Applications\BctValidationApp\Services\BctReferentialService;

class BctFileValidationService
{
    private array $parsers = [];

    public function __construct(
        private readonly BctReferentialService $referentialService,
        PdfParser $pdfParser,
        CsvParser $csvParser,
        JsonParser $jsonParser
    ) {
        $this->parsers = [
            'PDF' => $pdfParser,
            'CSV' => $csvParser,
            'JSON' => $jsonParser
        ];
    }

    /**
     * Valide un fichier de déclaration selon les règles BCT
     */
    public function validateFile(DeclarationFile $file): ValidationResult
    {
        $errors = [];
        $warnings = [];

        try {
            // 1. Validation du format de fichier
            $formatValidation = $this->validateFileFormat($file);
            if (!$formatValidation->isValid()) {
                return $formatValidation;
            }

            // 2. Parsing du fichier
            $parser = $this->getParser($file->getFileType());
            $parsedData = $parser->parse($file->getFilePath());

            if (!$parsedData) {
                return new ValidationResult(false, [
                    new ValidationError('PARSE_ERROR', 'Impossible de parser le fichier', 'FILE')
                ]);
            }

            // 3. Validation de la structure selon les règles BCT
            $structureValidation = $this->validateBctStructure($parsedData, $file);
            $errors = array_merge($errors, $structureValidation->getErrors());
            $warnings = array_merge($warnings, $structureValidation->getWarnings());

            // 4. Validation des données métier
            $businessValidation = $this->validateBusinessRules($parsedData, $file);
            $errors = array_merge($errors, $businessValidation->getErrors());
            $warnings = array_merge($warnings, $businessValidation->getWarnings());

            // 5. Mise à jour du fichier avec les données extraites
            $file->setExtractedData($parsedData);
            $file->setOperationsCount($this->countOperations($parsedData));
            $file->setTotalAmount($this->calculateTotalAmount($parsedData));

            return new ValidationResult(empty($errors), $errors, $warnings);

        } catch (\Exception $e) {
            return new ValidationResult(false, [
                new ValidationError('SYSTEM_ERROR', 'Erreur système: ' . $e->getMessage(), 'SYSTEM')
            ]);
        }
    }

    /**
     * Valide le format du fichier
     */
    private function validateFileFormat(DeclarationFile $file): ValidationResult
    {
        $errors = [];

        // Vérification de l'existence du fichier
        if (!file_exists($file->getFilePath())) {
            $errors[] = new ValidationError('FILE_NOT_FOUND', 'Fichier non trouvé', 'FILE');
            return new ValidationResult(false, $errors);
        }

        // Vérification de la taille du fichier (max 50MB)
        if ($file->getFileSize() > 50 * 1024 * 1024) {
            $errors[] = new ValidationError('FILE_TOO_LARGE', 'Fichier trop volumineux (max 50MB)', 'FILE');
        }

        // Vérification du type de fichier
        if (!in_array($file->getFileType(), ['PDF', 'CSV', 'JSON'])) {
            $errors[] = new ValidationError('INVALID_FILE_TYPE', 'Type de fichier non supporté', 'FILE');
        }

        // Vérification de l'extension
        $extension = strtoupper(pathinfo($file->getFilename(), PATHINFO_EXTENSION));
        if ($extension !== $file->getFileType()) {
            $errors[] = new ValidationError('EXTENSION_MISMATCH', 'Extension ne correspond pas au type déclaré', 'FILE');
        }

        return new ValidationResult(empty($errors), $errors);
    }

    /**
     * Valide la structure selon les règles BCT
     */
    private function validateBctStructure(array $data, DeclarationFile $file): ValidationResult
    {
        $errors = [];
        $warnings = [];

        // Validation de l'en-tête (ENTETE)
        if (!isset($data['header'])) {
            $errors[] = new ValidationError('MISSING_HEADER', 'En-tête manquant', 'STRUCTURE');
        } else {
            $headerValidation = $this->validateHeader($data['header'], $file);
            $errors = array_merge($errors, $headerValidation->getErrors());
            $warnings = array_merge($warnings, $headerValidation->getWarnings());
        }

        // Validation des détails (DETAILS)
        if (!isset($data['details']) || !is_array($data['details'])) {
            $errors[] = new ValidationError('MISSING_DETAILS', 'Détails des opérations manquants', 'STRUCTURE');
        } else {
            $detailsValidation = $this->validateDetails($data['details'], $data['header'] ?? []);
            $errors = array_merge($errors, $detailsValidation->getErrors());
            $warnings = array_merge($warnings, $detailsValidation->getWarnings());
        }

        return new ValidationResult(empty($errors), $errors, $warnings);
    }

    /**
     * Valide l'en-tête selon les règles BCT
     */
    private function validateHeader(array $header, DeclarationFile $file): ValidationResult
    {
        $errors = [];
        $warnings = [];

        // Règles de l'en-tête selon le document BCT
        $requiredFields = [
            'record_type' => ['length' => 1, 'value' => 'E'],
            'bureau_identifier' => ['length' => 4, 'type' => 'numeric'],
            'declaration_period' => ['length' => 6, 'format' => 'MMAAAA'],
            'cash_balance_counter_value' => ['length' => 18, 'type' => 'decimal'],
            'number_of_entries' => ['length' => 5, 'type' => 'numeric']
        ];

        foreach ($requiredFields as $field => $rules) {
            if (!isset($header[$field])) {
                $errors[] = new ValidationError(
                    'MISSING_FIELD',
                    "LIGNE EN-TÊTE: Champ obligatoire manquant '{$field}'. Ajoutez ce champ dans la section 'header' de votre fichier JSON.",
                    'HEADER',
                    $field,
                    1 // Ligne 1 pour l'en-tête
                );
                continue;
            }

            $value = $header[$field];

            // Validation de la longueur
            if (isset($rules['length']) && strlen($value) !== $rules['length']) {
                $errors[] = new ValidationError(
                    'INVALID_LENGTH',
                    "LIGNE EN-TÊTE: Longueur invalide pour '{$field}': attendu {$rules['length']} caractères, reçu " . strlen($value) . " (valeur: '{$value}'). Corrigez la valeur dans la section 'header'.",
                    'HEADER',
                    $field,
                    1
                );
            }

            // Validation de la valeur fixe
            if (isset($rules['value']) && $value !== $rules['value']) {
                $errors[] = new ValidationError(
                    'INVALID_VALUE',
                    "LIGNE EN-TÊTE: Valeur invalide pour '{$field}': attendu '{$rules['value']}', reçu '{$value}'. Changez la valeur à '{$rules['value']}' dans la section 'header'.",
                    'HEADER',
                    $field,
                    1
                );
            }

            // Validation du format
            if (isset($rules['format'])) {
                if ($rules['format'] === 'MMAAAA' && !preg_match('/^\d{6}$/', $value)) {
                    $errors[] = new ValidationError(
                        'INVALID_FORMAT',
                        "LIGNE EN-TÊTE: Format invalide pour '{$field}': attendu MMAAAA (ex: 012025 pour Janvier 2025), reçu '{$value}'. Corrigez le format dans la section 'header'.",
                        'HEADER',
                        $field,
                        1
                    );
                }
            }

            // Validation du type
            if (isset($rules['type'])) {
                if ($rules['type'] === 'numeric' && !is_numeric($value)) {
                    $errors[] = new ValidationError(
                        'INVALID_TYPE',
                        "LIGNE EN-TÊTE: Type invalide pour '{$field}': doit être numérique, reçu '{$value}'. Utilisez uniquement des chiffres dans la section 'header'.",
                        'HEADER',
                        $field,
                        1
                    );
                }
            }
        }

        // Validation du bureau avec message détaillé
        if (isset($header['bureau_identifier'])) {
            if (!$this->referentialService->isValidOfficeId($header['bureau_identifier'])) {
                $validOffices = ['0001', '1234', '5678', '9012', '3456'];
                $errors[] = new ValidationError(
                    'INVALID_BUREAU',
                    "LIGNE EN-TÊTE: Bureau non reconnu '{$header['bureau_identifier']}'. Bureaux valides: " . implode(', ', $validOffices) . ". Changez 'bureau_identifier' dans la section 'header' avec un code valide.",
                    'HEADER',
                    'bureau_identifier',
                    1
                );
            }
        }

        // Validation de la période
        if (isset($header['declaration_period'])) {
            $file->setDeclarationPeriod($header['declaration_period']);
        }

        return new ValidationResult(empty($errors), $errors, $warnings);
    }

    /**
     * Valide les détails des opérations
     */
    private function validateDetails(array $details, array $header): ValidationResult
    {
        $errors = [];
        $warnings = [];

        $expectedCount = isset($header['number_of_entries']) ? (int)$header['number_of_entries'] : 0;
        $actualCount = count($details);

        if ($actualCount !== $expectedCount) {
            $errors[] = new ValidationError(
                'COUNT_MISMATCH',
                "SECTION DETAILS: Nombre d'opérations incorrect: attendu {$expectedCount} (selon 'number_of_entries' dans l'en-tête), trouvé {$actualCount}. Vérifiez le nombre d'éléments dans la section 'details' de votre fichier JSON.",
                'DETAILS',
                'count',
                2 // Ligne des détails commence à 2
            );
        }

        foreach ($details as $index => $detail) {
            $lineNumber = $index + 2; // +2 car ligne 1 = header, ligne 2+ = détails
            $detailValidation = $this->validateSingleDetail($detail, $lineNumber);
            $errors = array_merge($errors, $detailValidation->getErrors());
            $warnings = array_merge($warnings, $detailValidation->getWarnings());
        }

        return new ValidationResult(empty($errors), $errors, $warnings);
    }

    /**
     * Valide une opération individuelle
     */
    private function validateSingleDetail(array $detail, int $lineNumber): ValidationResult
    {
        $errors = [];
        $warnings = [];

        // Validation des champs obligatoires selon le type d'opération
        $operationType = $detail['operation_type'] ?? '';

        $requiredFields = $this->getRequiredFieldsForOperationType($operationType);

        foreach ($requiredFields as $field => $rules) {
            if (!isset($detail[$field]) || $detail[$field] === null || $detail[$field] === '') {
                $errors[] = new ValidationError(
                    'MISSING_REQUIRED_FIELD',
                    "LIGNE {$lineNumber}: Champ obligatoire manquant '{$field}' pour l'opération de type '{$operationType}'. Ajoutez ce champ dans l'élément {$lineNumber} de la section 'details'.",
                    'DETAIL',
                    $field,
                    $lineNumber
                );
            }
        }

        // Validation de la devise
        if (isset($detail['currency_code'])) {
            if (!$this->referentialService->isValidCurrencyCode($detail['currency_code'])) {
                $validCurrencies = ['840' => 'USD', '978' => 'EUR', '826' => 'GBP', '392' => 'JPY'];
                $currencyList = implode(', ', array_map(fn($k, $v) => "$k ($v)", array_keys($validCurrencies), $validCurrencies));
                $errors[] = new ValidationError(
                    'INVALID_CURRENCY',
                    "LIGNE {$lineNumber}: Code devise invalide '{$detail['currency_code']}'. Codes valides: {$currencyList}. Corrigez 'currency_code' dans l'élément {$lineNumber} de la section 'details'.",
                    'DETAIL',
                    'currency_code',
                    $lineNumber
                );
            }
        }

        return new ValidationResult(empty($errors), $errors, $warnings);
    }

    /**
     * Retourne les champs obligatoires selon le type d'opération
     */
    private function getRequiredFieldsForOperationType(string $operationType): array
    {
        // Selon les règles BCT du document
        $commonFields = [
            'record_type' => ['value' => 'D'],
            'bureau_identifier' => ['length' => 4],
            'cashier_id' => ['length' => 20],
            'operation_date' => ['length' => 14],
            'currency_amount' => ['length' => 18],
            'currency_code' => ['length' => 3],
            'operation_type' => ['length' => 2]
        ];

        $specificFields = [];

        switch ($operationType) {
            case 'A0': // Achat auprès d'un client
                $specificFields = [
                    'exchange_rate' => ['required' => true],
                    'dinar_counter_value' => ['required' => true],
                    'operation_nature_code_av' => ['required' => true],
                    'client_identifier_type' => ['required' => true],
                    'client_identifier_code' => ['required' => true]
                ];
                break;
            case 'V0': // Vente à un client
                $specificFields = [
                    'exchange_rate' => ['required' => true],
                    'dinar_counter_value' => ['required' => true],
                    'operation_nature_code_av' => ['required' => true],
                    'client_identifier_type' => ['required' => true],
                    'client_identifier_code' => ['required' => true]
                ];
                break;
            case 'A1': // Encaissement compte bancaire
                $specificFields = [
                    'authorized_intermediary_for_domiciliation' => ['required' => true],
                    'account_withdrawal_voucher' => ['required' => true]
                ];
                break;
            case 'V1': // Versement compte bancaire
                $specificFields = [
                    'authorized_intermediary_for_domiciliation' => ['required' => true],
                    'deposit_voucher_ia' => ['required' => true]
                ];
                break;
        }

        return array_merge($commonFields, $specificFields);
    }

    /**
     * Validation des règles métier
     */
    private function validateBusinessRules(array $data, DeclarationFile $file): ValidationResult
    {
        $errors = [];
        $warnings = [];

        // Règles métier spécifiques selon les spécifications BCT
        // À implémenter selon les besoins spécifiques

        return new ValidationResult(empty($errors), $errors, $warnings);
    }

    /**
     * Retourne le parser approprié pour le type de fichier
     */
    private function getParser(string $fileType): FileParserInterface
    {
        if (!isset($this->parsers[$fileType])) {
            throw new \InvalidArgumentException("Parser non disponible pour le type: {$fileType}");
        }

        return $this->parsers[$fileType];
    }

    /**
     * Compte le nombre d'opérations
     */
    private function countOperations(array $data): int
    {
        return isset($data['details']) ? count($data['details']) : 0;
    }

    /**
     * Calcule le montant total
     */
    private function calculateTotalAmount(array $data): string
    {
        $total = 0;
        if (isset($data['details'])) {
            foreach ($data['details'] as $detail) {
                if (isset($detail['dinar_counter_value'])) {
                    $total += (float) $detail['dinar_counter_value'];
                }
            }
        }
        return (string) $total;
    }
}
