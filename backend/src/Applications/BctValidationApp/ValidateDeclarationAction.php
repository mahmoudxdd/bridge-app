<?php

namespace App\Applications\BctValidationApp;

use App\Applications\BctValidationApp\Message\ValidationRequest;
use App\Applications\BctValidationApp\Message\ValidationResponse;
use App\Applications\BctValidationApp\Validators\HeaderValidator;
use App\Applications\BctValidationApp\Validators\DetailsValidator;
use App\Applications\BctValidationApp\Validators\CrossValidator;
use App\Applications\BctValidationApp\Services\BctReferentialService;

/**
 * Action principale pour valider une déclaration BCT
 */
class ValidateDeclarationAction
{
    private HeaderValidator $headerValidator;
    private DetailsValidator $detailsValidator;
    private CrossValidator $crossValidator;
    private BctReferentialService $referentialService;

    public function __construct(
        HeaderValidator $headerValidator,
        DetailsValidator $detailsValidator,
        CrossValidator $crossValidator,
        BctReferentialService $referentialService
    ) {
        $this->headerValidator = $headerValidator;
        $this->detailsValidator = $detailsValidator;
        $this->crossValidator = $crossValidator;
        $this->referentialService = $referentialService;
    }

    /**
     * Valide une déclaration BCT complète
     */
    public function execute(ValidationRequest $request): ValidationResponse
    {
        $errors = [];
        $warnings = [];

        try {
            // 1. Validation de l'en-tête
            $headerErrors = $this->headerValidator->validate($request->getHeader());
            $errors = array_merge($errors, $headerErrors);

            // 2. Validation des détails
            foreach ($request->getDetails() as $index => $detail) {
                $detailErrors = $this->detailsValidator->validate($detail, $request->getHeader(), $index);
                $errors = array_merge($errors, $detailErrors);
            }

            // 3. Validations croisées (si pas d'erreurs critiques)
            if (empty($errors)) {
                $crossErrors = $this->crossValidator->validate($request->getHeader(), $request->getDetails());
                $errors = array_merge($errors, $crossErrors);
            }

            // 4. Vérifications avec les référentiels BCT
            $referentialErrors = $this->validateWithReferentials($request);
            $errors = array_merge($errors, $referentialErrors);

        } catch (\Exception $e) {
            $errors[] = [
                'field' => 'global',
                'message' => 'Erreur lors de la validation: ' . $e->getMessage(),
                'code' => 'VALIDATION_ERROR'
            ];
        }

        return new ValidationResponse(
            empty($errors),
            $errors,
            $warnings,
            $this->generateValidationSummary($request, $errors)
        );
    }

    /**
     * Valide avec les référentiels BCT
     */
    private function validateWithReferentials(ValidationRequest $request): array
    {
        $errors = [];

        // Vérifier l'existence du bureau de change
        if (!$this->referentialService->isValidOfficeId($request->getHeader()['office_id'] ?? '')) {
            $errors[] = [
                'field' => 'header.office_id',
                'message' => 'Identifiant du bureau de change non trouvé dans la base BCT',
                'code' => 'INVALID_OFFICE_ID'
            ];
        }

        // Vérifier les codes devises
        foreach ($request->getDetails() as $index => $detail) {
            $currencyCode = $detail['currency_code'] ?? '';
            if (!$this->referentialService->isValidCurrencyCode($currencyCode)) {
                $errors[] = [
                    'field' => "details[$index].currency_code",
                    'message' => "Code devise '$currencyCode' non trouvé dans le référentiel BCT",
                    'code' => 'INVALID_CURRENCY_CODE'
                ];
            }
        }

        return $errors;
    }

    /**
     * Génère un résumé de la validation
     */
    private function generateValidationSummary(ValidationRequest $request, array $errors): array
    {
        return [
            'total_operations' => count($request->getDetails()),
            'header_office_id' => $request->getHeader()['office_id'] ?? null,
            'declaration_period' => $request->getHeader()['declaration_period'] ?? null,
            'total_errors' => count($errors),
            'validation_timestamp' => date('Y-m-d H:i:s'),
            'is_complete' => empty($errors)
        ];
    }
}
