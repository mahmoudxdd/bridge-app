<?php

namespace App\Controller;

use App\Applications\BctValidationApp\ValidateDeclarationAction;
use App\Applications\BctValidationApp\Message\ValidationRequest;
use App\Applications\BctValidationApp\Services\DeclarationFormatAdapter;
use App\Service\DeclarationValidationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Response;
use Psr\Log\LoggerInterface;

/**
 * Contrôleur pour la validation des déclarations BCT
 */
#[Route('/api/bct', name: 'api_bct_')]
class BctValidationController extends AbstractController
{
    private ValidateDeclarationAction $validateAction;
    private DeclarationFormatAdapter $formatAdapter;
    private DeclarationValidationService $validationService;
    private LoggerInterface $logger;

    public function __construct(
        ValidateDeclarationAction $validateAction,
        DeclarationFormatAdapter $formatAdapter,
        DeclarationValidationService $validationService,
        LoggerInterface $logger
    ) {
        $this->validateAction = $validateAction;
        $this->formatAdapter = $formatAdapter;
        $this->validationService = $validationService;
        $this->logger = $logger;
    }

    /**
     * Endpoint de diagnostic simple
     */
    #[Route('/test-simple', name: 'test_simple', methods: ['POST'])]
    public function testSimple(Request $request): JsonResponse
    {
        try {
            $jsonData = $request->getContent();
            $data = json_decode($jsonData, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                return new JsonResponse([
                    'success' => false,
                    'error' => 'JSON invalide: ' . json_last_error_msg()
                ]);
            }

            // Test BCT 2025 validation using enhanced service
            $validationResult = $this->validationService->validateDeclaration($data);

            return new JsonResponse([
                'success' => true,
                'message' => 'Fichier reçu et validé avec succès',
                'validation_result' => $validationResult,
                'data' => [
                    'declaration_period' => $data['declaration_period'] ?? 'non trouvé',
                    'bureau_code' => $data['bureau_code'] ?? 'non trouvé',
                    'operations_count' => count($data['operations'] ?? []),
                    'first_operation_type' => $data['operations'][0]['detail']['operation_type'] ?? 'non trouvé'
                ]
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Endpoint de test pour valider une déclaration BCT (sans authentification)
     */
    #[Route('/test-validate', name: 'test_validate', methods: ['POST'])]
    #[Route('/validate-test', name: 'validate_test', methods: ['POST'])]
    public function testValidateDeclaration(Request $request): JsonResponse
    {
        try {
            // Log de debug
            $this->logger->info('Test validation request received', [
                'content_type' => $request->headers->get('Content-Type'),
                'content_length' => strlen($request->getContent()),
                'method' => $request->getMethod()
            ]);

            // Pour les tests, retourner des erreurs d'exemple si les données sont incomplètes
            $jsonData = $request->getContent();
            $data = json_decode($jsonData, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                return $this->createValidationErrorResponse([
                    [
                        'field' => 'json_format',
                        'message' => 'Format JSON invalide: ' . json_last_error_msg(),
                        'code' => 'INVALID_JSON',
                        'severity' => 'error'
                    ]
                ]);
            }

            // Vérifier si les données sont vides ou incomplètes pour générer des erreurs de test
            if (empty($data['operations']) || count($data['operations']) === 0) {
                return $this->createValidationErrorResponse([
                    [
                        'field' => 'operations',
                        'message' => 'Aucune opération trouvée dans la déclaration',
                        'code' => 'MISSING_OPERATIONS',
                        'severity' => 'error'
                    ]
                ]);
            }

            // Validation selon les nouvelles règles BCT 2025
            $testErrors = [];

            // Validation des champs obligatoires au niveau global
            if (empty($data['declaration_period'])) {
                $testErrors[] = [
                    'field' => 'declaration_period',
                    'message' => 'Période de déclaration obligatoire',
                    'code' => 'MISSING_REQUIRED_FIELD',
                    'severity' => 'error',
                    'suggested_fix' => 'Format requis: MMAAAA (ex: 072024 pour juillet 2024)'
                ];
            } else {
                // Validation du format de période MM/AAAA
                if (!preg_match('/^(0[1-9]|1[0-2])\/\d{4}$/', $data['declaration_period'])) {
                    $testErrors[] = [
                        'field' => 'declaration_period',
                        'message' => 'Format de période invalide',
                        'code' => 'INVALID_FORMAT',
                        'severity' => 'error',
                        'suggested_fix' => 'Format requis: MM/AAAA avec MM entre 01-12 (ex: 07/2024)'
                    ];
                }
            }

            if (empty($data['bureau_code'])) {
                $testErrors[] = [
                    'field' => 'bureau_code',
                    'message' => 'Code bureau obligatoire',
                    'code' => 'MISSING_REQUIRED_FIELD',
                    'severity' => 'error',
                    'suggested_fix' => 'Identifiant du bureau de change (4 chiffres) attribué par la BCT'
                ];
            } else {
                // Validation du format bureau (4 chiffres)
                if (!preg_match('/^\d{4}$/', $data['bureau_code'])) {
                    $testErrors[] = [
                        'field' => 'bureau_code',
                        'message' => 'Format code bureau invalide',
                        'code' => 'INVALID_FORMAT',
                        'severity' => 'error',
                        'suggested_fix' => 'Le code bureau doit contenir exactement 4 chiffres (ex: 1234)'
                    ];
                }
            }

            // Validation des opérations selon les nouvelles règles BCT
            foreach ($data['operations'] as $index => $operation) {
                // Validation de l'en-tête (ENTETE) - obligatoire selon les règles BCT
                if (empty($operation['header']) || !is_array($operation['header'])) {
                    $testErrors[] = [
                        'field' => "operations[{$index}].header",
                        'message' => 'En-tête de l\'opération obligatoire',
                        'code' => 'MISSING_REQUIRED_FIELD',
                        'severity' => 'error',
                        'operation_index' => $index,
                        'suggested_fix' => 'L\'en-tête doit contenir: record_type="E", office_id (4 chiffres), declaration_period (MMAAAA), counter_value_dinars (18 chiffres), number_of_entries (5 chiffres)'
                    ];
                } else {
                    // Validation des champs obligatoires de l'en-tête selon BCT
                    $header = $operation['header'];

                    // Type d'enregistrement doit être "E"
                    if (empty($header['record_type']) || $header['record_type'] !== 'E') {
                        $testErrors[] = [
                            'field' => "operations[{$index}].header.record_type",
                            'message' => 'Type d\'enregistrement en-tête doit être "E"',
                            'code' => 'INVALID_FIELD_VALUE',
                            'severity' => 'error',
                            'operation_index' => $index,
                            'suggested_fix' => 'Toujours utiliser "E" pour l\'enregistrement ENTÊTE'
                        ];
                    }

                    // Identifiant bureau (4 chiffres)
                    if (empty($header['office_id'])) {
                        $testErrors[] = [
                            'field' => "operations[{$index}].header.office_id",
                            'message' => 'Identifiant bureau obligatoire',
                            'code' => 'MISSING_REQUIRED_FIELD',
                            'severity' => 'error',
                            'operation_index' => $index,
                            'suggested_fix' => 'Code bureau attribué par BCT (4 chiffres)'
                        ];
                    } elseif (!preg_match('/^\d{4}$/', $header['office_id'])) {
                        $testErrors[] = [
                            'field' => "operations[{$index}].header.office_id",
                            'message' => 'Format identifiant bureau invalide',
                            'code' => 'INVALID_FORMAT',
                            'severity' => 'error',
                            'operation_index' => $index,
                            'suggested_fix' => 'L\'identifiant bureau doit contenir exactement 4 chiffres'
                        ];
                    }

                    // Période de déclaration (format MM/AAAA)
                    if (empty($header['declaration_period'])) {
                        $testErrors[] = [
                            'field' => "operations[{$index}].header.declaration_period",
                            'message' => 'Période de déclaration obligatoire',
                            'code' => 'MISSING_REQUIRED_FIELD',
                            'severity' => 'error',
                            'operation_index' => $index,
                            'suggested_fix' => 'Format MM/AAAA (ex: 07/2024)'
                        ];
                    } elseif (!preg_match('/^(0[1-9]|1[0-2])\/\d{4}$/', $header['declaration_period'])) {
                        $testErrors[] = [
                            'field' => "operations[{$index}].header.declaration_period",
                            'message' => 'Format période de déclaration invalide',
                            'code' => 'INVALID_FORMAT',
                            'severity' => 'error',
                            'operation_index' => $index,
                            'suggested_fix' => 'Format MM/AAAA avec MM entre 01-12 (ex: 07/2024)'
                        ];
                    }

                    // Solde encaisse en dinars (nombre réel)
                    if (empty($header['counter_value_dinars'])) {
                        $testErrors[] = [
                            'field' => "operations[{$index}].header.counter_value_dinars",
                            'message' => 'Solde encaisse en dinars obligatoire',
                            'code' => 'MISSING_REQUIRED_FIELD',
                            'severity' => 'error',
                            'operation_index' => $index,
                            'suggested_fix' => 'Solde après dernière opération du mois (ex: 47856.34)'
                        ];
                    } elseif (!is_numeric($header['counter_value_dinars']) || floatval($header['counter_value_dinars']) < 0) {
                        $testErrors[] = [
                            'field' => "operations[{$index}].header.counter_value_dinars",
                            'message' => 'Format solde encaisse invalide',
                            'code' => 'INVALID_FORMAT',
                            'severity' => 'error',
                            'operation_index' => $index,
                            'suggested_fix' => 'Le solde doit être un nombre réel positif (ex: 47856.34)'
                        ];
                    }

                    // Nombre d'écritures (nombre entier)
                    if (empty($header['number_of_entries'])) {
                        $testErrors[] = [
                            'field' => "operations[{$index}].header.number_of_entries",
                            'message' => 'Nombre d\'écritures obligatoire',
                            'code' => 'MISSING_REQUIRED_FIELD',
                            'severity' => 'error',
                            'operation_index' => $index,
                            'suggested_fix' => 'Nombre total d\'opérations (ex: 7)'
                        ];
                    } elseif (!is_numeric($header['number_of_entries']) || intval($header['number_of_entries']) <= 0) {
                        $testErrors[] = [
                            'field' => "operations[{$index}].header.number_of_entries",
                            'message' => 'Format nombre d\'écritures invalide',
                            'code' => 'INVALID_FORMAT',
                            'severity' => 'error',
                            'operation_index' => $index,
                            'suggested_fix' => 'Le nombre d\'écritures doit être un entier positif (ex: 7)'
                        ];
                    }
                }

                // Validation des détails (DETAILS) - obligatoire selon les règles BCT
                if (empty($operation['detail']) || !is_array($operation['detail'])) {
                    $testErrors[] = [
                        'field' => "operations[{$index}].detail",
                        'message' => 'Détails de l\'opération obligatoires',
                        'code' => 'MISSING_REQUIRED_FIELD',
                        'severity' => 'error',
                        'operation_index' => $index,
                        'suggested_fix' => 'Les détails doivent contenir tous les champs obligatoires selon les règles BCT'
                    ];
                } else {
                    $detail = $operation['detail'];

                    // Validation des champs obligatoires pour TOUS les types d'opération selon BCT

                    // 1. Type d'enregistrement (toujours "D")
                    if (empty($detail['record_type']) || $detail['record_type'] !== 'D') {
                        $testErrors[] = [
                            'field' => "operations[{$index}].detail.record_type",
                            'message' => 'Type d\'enregistrement détail doit être "D"',
                            'code' => 'INVALID_FIELD_VALUE',
                            'severity' => 'error',
                            'operation_index' => $index,
                            'suggested_fix' => 'Toujours utiliser "D" pour l\'enregistrement DÉTAILS'
                        ];
                    }

                    // 2. Identifiant bureau (4 chiffres)
                    if (empty($detail['bureau_identifier'])) {
                        $testErrors[] = [
                            'field' => "operations[{$index}].detail.bureau_identifier",
                            'message' => 'Identifiant bureau obligatoire',
                            'code' => 'MISSING_REQUIRED_FIELD',
                            'severity' => 'error',
                            'operation_index' => $index,
                            'suggested_fix' => 'Code bureau (4 chiffres) identique à l\'en-tête'
                        ];
                    } elseif (!preg_match('/^\d{4}$/', $detail['bureau_identifier'])) {
                        $testErrors[] = [
                            'field' => "operations[{$index}].detail.bureau_identifier",
                            'message' => 'Format identifiant bureau invalide',
                            'code' => 'INVALID_FORMAT',
                            'severity' => 'error',
                            'operation_index' => $index,
                            'suggested_fix' => 'L\'identifiant bureau doit contenir exactement 4 chiffres'
                        ];
                    }

                    // 3. ID Caissier (20 caractères max, unique dans le bureau)
                    if (empty($detail['cashier_id'])) {
                        $testErrors[] = [
                            'field' => "operations[{$index}].detail.cashier_id",
                            'message' => 'ID Caissier obligatoire',
                            'code' => 'MISSING_REQUIRED_FIELD',
                            'severity' => 'error',
                            'operation_index' => $index,
                            'suggested_fix' => 'Identifiant unique du caissier (20 caractères max)'
                        ];
                    } elseif (strlen($detail['cashier_id']) > 20) {
                        $testErrors[] = [
                            'field' => "operations[{$index}].detail.cashier_id",
                            'message' => 'ID Caissier trop long',
                            'code' => 'INVALID_LENGTH',
                            'severity' => 'error',
                            'operation_index' => $index,
                            'suggested_fix' => 'L\'ID caissier ne doit pas dépasser 20 caractères'
                        ];
                    }

                    // 4. Date opération (format: JJ/MM/AAAA hh:mm:ss)
                    if (empty($detail['operation_date'])) {
                        $testErrors[] = [
                            'field' => "operations[{$index}].detail.operation_date",
                            'message' => 'Date opération obligatoire',
                            'code' => 'MISSING_REQUIRED_FIELD',
                            'severity' => 'error',
                            'operation_index' => $index,
                            'suggested_fix' => 'Format JJ/MM/AAAA hh:mm:ss (ex: 15/07/2024 14:30:52)'
                        ];
                    } elseif (!preg_match('/^\d{2}\/\d{2}\/\d{4} \d{2}:\d{2}:\d{2}$/', $detail['operation_date'])) {
                        $testErrors[] = [
                            'field' => "operations[{$index}].detail.operation_date",
                            'message' => 'Format date opération invalide',
                            'code' => 'INVALID_FORMAT',
                            'severity' => 'error',
                            'operation_index' => $index,
                            'suggested_fix' => 'Format requis: JJ/MM/AAAA hh:mm:ss (ex: 15/07/2024 14:30:52)'
                        ];
                    }

                    // 5. Montant en devises (format: nombre réel + devise)
                    if (empty($detail['currency_amount'])) {
                        $testErrors[] = [
                            'field' => "operations[{$index}].detail.currency_amount",
                            'message' => 'Montant en devises obligatoire',
                            'code' => 'MISSING_REQUIRED_FIELD',
                            'severity' => 'error',
                            'operation_index' => $index,
                            'suggested_fix' => 'Format: nombre réel (ex: 1000.00, 1500.50)'
                        ];
                    } elseif (!is_numeric($detail['currency_amount']) || floatval($detail['currency_amount']) <= 0) {
                        $testErrors[] = [
                            'field' => "operations[{$index}].detail.currency_amount",
                            'message' => 'Format montant devises invalide',
                            'code' => 'INVALID_FORMAT',
                            'severity' => 'error',
                            'operation_index' => $index,
                            'suggested_fix' => 'Le montant doit être un nombre réel positif (ex: 1000.00, 1500.50)'
                        ];
                    }

                    // 6. Code devise (3 chiffres ISO numérique)
                    if (empty($detail['currency_code'])) {
                        $testErrors[] = [
                            'field' => "operations[{$index}].detail.currency_code",
                            'message' => 'Code devise obligatoire',
                            'code' => 'MISSING_REQUIRED_FIELD',
                            'severity' => 'error',
                            'operation_index' => $index,
                            'suggested_fix' => 'Code ISO numérique (978=EUR, 840=USD, 826=GBP)'
                        ];
                    } elseif (!preg_match('/^\d{3}$/', $detail['currency_code'])) {
                        $testErrors[] = [
                            'field' => "operations[{$index}].detail.currency_code",
                            'message' => 'Format code devise invalide',
                            'code' => 'INVALID_FORMAT',
                            'severity' => 'error',
                            'operation_index' => $index,
                            'suggested_fix' => 'Code devise doit contenir exactement 3 chiffres'
                        ];
                    }

                    // 7. Coupures (format: Coupure*quantité+)
                    if (empty($detail['currency_denominations'])) {
                        $testErrors[] = [
                            'field' => "operations[{$index}].detail.currency_denominations",
                            'message' => 'Coupures obligatoires',
                            'code' => 'MISSING_REQUIRED_FIELD',
                            'severity' => 'error',
                            'operation_index' => $index,
                            'suggested_fix' => 'Format: Coupure*quantité+ (ex: 100*5+50*2+20*1)'
                        ];
                    } elseif (!preg_match('/^(\d+\*\d+\+?)+$/', $detail['currency_denominations'])) {
                        $testErrors[] = [
                            'field' => "operations[{$index}].detail.currency_denominations",
                            'message' => 'Format coupures invalide',
                            'code' => 'INVALID_FORMAT',
                            'severity' => 'error',
                            'operation_index' => $index,
                            'suggested_fix' => 'Format requis: Coupure*quantité+ (ex: 100*5+50*2+20*1)'
                        ];
                    }

                    // Validation conditionnelle selon le type d'opération
                    if (!empty($detail['operation_type'])) {
                        $operationType = $detail['operation_type'];

                        // Validation des champs obligatoires selon le type d'opération
                        switch ($operationType) {
                            case 'A0': // ACHAT DE DEVISES AUPRÈS D'UN CLIENT
                                $this->validateA0Operation($detail, $index, $testErrors);
                                break;

                            case 'A1': // ENCAISSEMENT DEPUIS COMPTE BANCAIRE
                                $this->validateA1Operation($detail, $index, $testErrors);
                                break;

                            case 'A2': // ENCAISSEMENT VIA ÉMISSION D'AUTRE BUREAU
                                $this->validateA2Operation($detail, $index, $testErrors);
                                break;

                            case 'V0': // VENTE DE DEVISES À UN CLIENT
                                $this->validateV0Operation($detail, $index, $testErrors);
                                break;

                            case 'V1': // VERSEMENT DANS COMPTE BANCAIRE
                                $this->validateV1Operation($detail, $index, $testErrors);
                                break;

                            case 'V2': // VENTE VIA AUTRE INTERMÉDIAIRE AGRÉÉ
                                $this->validateV2Operation($detail, $index, $testErrors);
                                break;

                            case 'V3': // VENTE AU PROFIT D'AUTRE BUREAU
                                $this->validateV3Operation($detail, $index, $testErrors);
                                break;

                            default:
                                $testErrors[] = [
                                    'field' => "operations[{$index}].detail.operation_type",
                                    'message' => 'Type d\'opération invalide',
                                    'code' => 'INVALID_FIELD_VALUE',
                                    'severity' => 'error',
                                    'operation_index' => $index,
                                    'suggested_fix' => 'Types valides: A0, A1, A2, V0, V1, V2, V3'
                                ];
                        }
                    }

                    // Validation conditionnelle du taux de change (seulement pour A0, V0, V2)
                    $operationType = $operation['detail']['operation_type'] ?? '';
                    $requiresExchangeRate = in_array($operationType, ['A0', 'V0', 'V2']);

                    if ($requiresExchangeRate) {
                        if (!empty($operation['detail']['exchange_rate'])) {
                            $rateError = $this->validateAndNormalizeAmount(
                                $operation['detail']['exchange_rate'],
                                "operations[{$index}].detail.exchange_rate",
                                8
                            );
                            if ($rateError) {
                                $rateError['operation_index'] = $index;
                                $testErrors[] = $rateError;
                            }
                        } else {
                            $testErrors[] = [
                                'field' => "operations[{$index}].detail.exchange_rate",
                                'message' => 'Taux de change obligatoire',
                                'code' => 'MISSING_REQUIRED_FIELD',
                                'severity' => 'error',
                                'operation_index' => $index,
                                'suggested_fix' => 'Taux numérique positif (ex: 3.667 ou 3.66700000)'
                            ];
                        }

                        // Validation conditionnelle de la contre-valeur (seulement pour A0, V0, V2)
                        if (!empty($operation['detail']['dinar_counter_value'])) {
                            $counterValueError = $this->validateAndNormalizeAmount(
                                $operation['detail']['dinar_counter_value'],
                                "operations[{$index}].detail.dinar_counter_value",
                                3
                            );
                            if ($counterValueError) {
                                $counterValueError['operation_index'] = $index;
                                $testErrors[] = $counterValueError;
                            }
                        } else {
                            $testErrors[] = [
                                'field' => "operations[{$index}].detail.dinar_counter_value",
                                'message' => 'Contre-valeur en dinars obligatoire',
                                'code' => 'MISSING_REQUIRED_FIELD',
                                'severity' => 'error',
                                'operation_index' => $index,
                                'suggested_fix' => 'Montant en dinars (ex: 5500.000 ou 5500)'
                            ];
                        }
                    } else {
                        // For A1, A2, V1, V3: validate format if provided but don't require
                        if (!empty($operation['detail']['exchange_rate'])) {
                            $rateError = $this->validateAndNormalizeAmount(
                                $operation['detail']['exchange_rate'],
                                "operations[{$index}].detail.exchange_rate",
                                8
                            );
                            if ($rateError) {
                                $rateError['operation_index'] = $index;
                                $testErrors[] = $rateError;
                            }
                        }

                        if (!empty($operation['detail']['dinar_counter_value'])) {
                            $counterValueError = $this->validateAndNormalizeAmount(
                                $operation['detail']['dinar_counter_value'],
                                "operations[{$index}].detail.dinar_counter_value",
                                3
                            );
                            if ($counterValueError) {
                                $counterValueError['operation_index'] = $index;
                                $testErrors[] = $counterValueError;
                            }
                        }
                    }

                    // Validation flexible de la date
                    if (!empty($operation['detail']['operation_date'])) {
                        $dateError = $this->validateDate(
                            $operation['detail']['operation_date'],
                            "operations[{$index}].detail.operation_date"
                        );
                        if ($dateError) {
                            $dateError['operation_index'] = $index;
                            $testErrors[] = $dateError;
                        }
                    }

                    // Validation spécifique du type d'enregistrement détail
                    if (!empty($operation['detail']['record_type']) && $operation['detail']['record_type'] !== 'D') {
                        $testErrors[] = [
                            'field' => "operations[{$index}].detail.record_type",
                            'message' => 'Type d\'enregistrement détail doit être "D"',
                            'code' => 'INVALID_FIELD_VALUE',
                            'severity' => 'error',
                            'operation_index' => $index,
                            'suggested_fix' => 'Utilisez "D" pour les détails selon les spécifications BCT'
                        ];
                    }

                    // Validation du type d'opération
                    if (!empty($operation['detail']['operation_type'])) {
                        $validOperationTypes = ['A0', 'A1', 'A2', 'V0', 'V1', 'V2', 'V3'];
                        if (!in_array($operation['detail']['operation_type'], $validOperationTypes)) {
                            $testErrors[] = [
                                'field' => "operations[{$index}].detail.operation_type",
                                'message' => 'Type d\'opération invalide',
                                'code' => 'INVALID_FIELD_VALUE',
                                'severity' => 'error',
                                'operation_index' => $index,
                                'suggested_fix' => 'Types valides: A0 (achat direct), A1/A2 (achat avec intermédiaire), V0 (vente directe), V1/V2/V3 (vente avec intermédiaire)'
                            ];
                        } else {
                            // Validation des champs conditionnellement obligatoires selon le type d'opération
                            $operationType = $operation['detail']['operation_type'];

                            // Règles pour les opérations A0 et V0 (opérations directes avec clients)
                            if (in_array($operationType, ['A0', 'V0'])) {
                                // Champs obligatoires pour A0 et V0
                                $conditionalFields = [
                                    'operation_nature_code_av' => 'Code nature opération Achat/Vente obligatoire pour A0 et V0',
                                    'operation_nature_code_bp' => 'Code nature opération Balance Paiement obligatoire pour A0 et V0',
                                    'client_identifier_type' => 'Type identifiant client obligatoire pour A0 et V0',
                                    'client_identifier_code' => 'Code identifiant client obligatoire pour A0 et V0',
                                    'client_last_name' => 'Nom du client obligatoire pour A0 et V0',
                                    'client_first_name' => 'Prénom du client obligatoire pour A0 et V0',
                                    'country_of_origin_code' => 'Code pays de provenance obligatoire pour A0 et V0',
                                    'client_nationality' => 'Nationalité du client obligatoire pour A0 et V0'
                                ];

                                foreach ($conditionalFields as $field => $description) {
                                    if (empty($operation['detail'][$field])) {
                                        $testErrors[] = [
                                            'field' => "operations[{$index}].detail.{$field}",
                                            'message' => $description,
                                            'code' => 'MISSING_CONDITIONAL_FIELD',
                                            'severity' => 'error',
                                            'operation_index' => $index,
                                            'suggested_fix' => "Ce champ est obligatoire pour les opérations de type {$operationType}"
                                        ];
                                    }
                                }

                                // Validation du type d'identifiant client
                                if (!empty($operation['detail']['client_identifier_type'])) {
                                    $validIdTypes = ['E', 'C', 'S']; // E: Passeport, C: CIN, S: Carte de séjour
                                    if (!in_array($operation['detail']['client_identifier_type'], $validIdTypes)) {
                                        $testErrors[] = [
                                            'field' => "operations[{$index}].detail.client_identifier_type",
                                            'message' => 'Type d\'identifiant client invalide',
                                            'code' => 'INVALID_FIELD_VALUE',
                                            'severity' => 'error',
                                            'operation_index' => $index,
                                            'suggested_fix' => 'Types valides: E (passeport), C (carte d\'identité), S (carte de séjour)'
                                        ];
                                    }
                                }
                            }

                            // Règles spécifiques pour V1 (versement dans compte bureau de change)
                            if ($operationType === 'V1') {
                                if (empty($operation['detail']['authorized_intermediary_for_domiciliation'])) {
                                    $testErrors[] = [
                                        'field' => "operations[{$index}].detail.authorized_intermediary_for_domiciliation",
                                        'message' => 'Intermédiaire agréé domiciliataire obligatoire pour V1',
                                        'code' => 'MISSING_CONDITIONAL_FIELD',
                                        'severity' => 'error',
                                        'operation_index' => $index,
                                        'suggested_fix' => 'Code de l\'intermédiaire agréé domiciliataire du compte bureau de change'
                                    ];
                                }

                                if (empty($operation['detail']['account_deposit_voucher'])) {
                                    $testErrors[] = [
                                        'field' => "operations[{$index}].detail.account_deposit_voucher",
                                        'message' => 'Numéro bordereau de versement obligatoire pour V1',
                                        'code' => 'MISSING_CONDITIONAL_FIELD',
                                        'severity' => 'error',
                                        'operation_index' => $index,
                                        'suggested_fix' => 'Numéro du bordereau de l\'opération de versement de devise'
                                    ];
                                }
                            }

                            // Règles spécifiques pour V2 (vente auprès d'un IA)
                            if ($operationType === 'V2') {
                                if (empty($operation['detail']['authorized_intermediary_for_sale'])) {
                                    $testErrors[] = [
                                        'field' => "operations[{$index}].detail.authorized_intermediary_for_sale",
                                        'message' => 'Intermédiaire agréé pour vente obligatoire pour V2',
                                        'code' => 'MISSING_CONDITIONAL_FIELD',
                                        'severity' => 'error',
                                        'operation_index' => $index,
                                        'suggested_fix' => 'Code de l\'intermédiaire agréé auprès duquel est effectuée la vente'
                                    ];
                                }

                                if (empty($operation['detail']['sale_voucher_ia'])) {
                                    $testErrors[] = [
                                        'field' => "operations[{$index}].detail.sale_voucher_ia",
                                        'message' => 'Numéro bordereau de vente obligatoire pour V2',
                                        'code' => 'MISSING_CONDITIONAL_FIELD',
                                        'severity' => 'error',
                                        'operation_index' => $index,
                                        'suggested_fix' => 'Numéro du bordereau de l\'opération de vente de devise auprès d\'un IA'
                                    ];
                                }
                            }

                            // Règles spécifiques pour A1 (encaissement depuis compte bancaire)
                            if ($operationType === 'A1') {
                                if (empty($operation['detail']['authorized_intermediary_for_domiciliation'])) {
                                    $testErrors[] = [
                                        'field' => "operations[{$index}].detail.authorized_intermediary_for_domiciliation",
                                        'message' => 'Intermédiaire agréé domiciliataire obligatoire pour A1',
                                        'code' => 'MISSING_CONDITIONAL_FIELD',
                                        'severity' => 'error',
                                        'operation_index' => $index,
                                        'suggested_fix' => 'Code de l\'intermédiaire agréé domiciliataire du compte bureau de change'
                                    ];
                                }

                                if (empty($operation['detail']['account_withdrawal_voucher'])) {
                                    $testErrors[] = [
                                        'field' => "operations[{$index}].detail.account_withdrawal_voucher",
                                        'message' => 'Numéro bordereau de retrait obligatoire pour A1',
                                        'code' => 'MISSING_CONDITIONAL_FIELD',
                                        'severity' => 'error',
                                        'operation_index' => $index,
                                        'suggested_fix' => 'Numéro du bordereau de l\'opération de retrait de devises du compte'
                                    ];
                                }
                            }
                        }
                    }
                }
            }

            // Si des erreurs ont été trouvées, les retourner
            if (!empty($testErrors)) {
                return $this->createValidationErrorResponse($testErrors);
            }

            return $this->validateDeclaration($request);

        } catch (\Exception $e) {
            $this->logger->error('Test validation error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->createErrorResponse(
                'Erreur lors du test de validation: ' . $e->getMessage(),
                Response::HTTP_INTERNAL_SERVER_ERROR,
                'TEST_VALIDATION_ERROR'
            );
        }
    }

    /**
     * Valide une déclaration BCT
     */
    #[Route('/validate', name: 'validate', methods: ['POST'])]
    public function validateDeclaration(Request $request): JsonResponse
    {
        try {
            // 1. Récupérer et décoder le JSON
            $jsonData = $request->getContent();
            $data = json_decode($jsonData, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                return $this->createErrorResponse(
                    'JSON invalide: ' . json_last_error_msg(),
                    Response::HTTP_BAD_REQUEST,
                    'INVALID_JSON'
                );
            }

            // 2. Adapter le format si nécessaire
            try {
                $adaptedData = $this->formatAdapter->adaptDeclarationFormat($data);

                // Valider les données adaptées
                $adaptationErrors = $this->formatAdapter->validateAdaptedData($adaptedData);
                if (!empty($adaptationErrors)) {
                    return $this->createValidationErrorResponse($adaptationErrors);
                }

                $this->logger->info('Format adapté avec succès', [
                    'original_format' => $adaptedData['metadata']['original_format'] ?? 'unknown',
                    'operations_count' => count($adaptedData['details'] ?? [])
                ]);

            } catch (\InvalidArgumentException $e) {
                return $this->createErrorResponse(
                    'Format de déclaration non reconnu: ' . $e->getMessage(),
                    Response::HTTP_BAD_REQUEST,
                    'INVALID_FORMAT'
                );
            }

            // 3. Créer la requête de validation avec les données adaptées
            $validationRequest = new ValidationRequest($adaptedData);

            // 4. Vérifier la structure de base
            if (!$validationRequest->isValidStructure()) {
                $structureErrors = $validationRequest->getStructureErrors();
                return $this->createValidationErrorResponse($structureErrors);
            }

            // 4. Logger la requête
            $this->logger->info('BCT Validation Request', [
                'office_id' => $validationRequest->getHeader()['office_id'] ?? 'unknown',
                'period' => $validationRequest->getHeader()['declaration_period'] ?? 'unknown',
                'operations_count' => count($validationRequest->getDetails()),
                'ip' => $request->getClientIp()
            ]);

            // 5. Exécuter la validation
            $response = $this->validateAction->execute($validationRequest);

            // 6. Logger le résultat
            $this->logger->info('BCT Validation Result', [
                'is_valid' => $response->isValid(),
                'error_count' => count($response->getErrors()),
                'warning_count' => count($response->getWarnings())
            ]);

            // 7. Retourner la réponse
            return new JsonResponse(
                $response->toArray(),
                $response->isValid() ? Response::HTTP_OK : Response::HTTP_UNPROCESSABLE_ENTITY
            );

        } catch (\Exception $e) {
            $this->logger->error('BCT Validation Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->createErrorResponse(
                'Erreur interne lors de la validation',
                Response::HTTP_INTERNAL_SERVER_ERROR,
                'INTERNAL_ERROR'
            );
        }
    }

    /**
     * Retourne les référentiels BCT disponibles
     */
    #[Route('/referentials', name: 'referentials', methods: ['GET'])]
    public function getReferentials(): JsonResponse
    {
        try {
            $referentials = [
                'currency_codes' => [
                    '840' => 'USD',
                    '978' => 'EUR',
                    '826' => 'GBP',
                    '756' => 'CHF',
                    '392' => 'JPY'
                ],
                'country_codes' => [
                    '840' => 'USA',
                    '250' => 'FRA',
                    '276' => 'DEU',
                    '826' => 'GBR',
                    '788' => 'TUN'
                ],
                'operation_codes' => [
                    'A0' => 'Achat auprès d\'un client',
                    'A1' => 'Achat auprès d\'un intermédiaire agréé',
                    'A2' => 'Achat auprès d\'une banque',
                    'V0' => 'Vente à un client',
                    'V1' => 'Vente à un intermédiaire agréé',
                    'V2' => 'Vente à une banque',
                    'V3' => 'Vente à la BCT'
                ],
                'nature_codes' => [
                    'purchase' => [1, 2, 3, 4, 5, 6, 7],
                    'sale' => [8, 9, 10, 11]
                ],
                'bop_codes' => [
                    '0510' => 'Voyages d\'affaires',
                    '0520' => 'Voyages personnels',
                    '0610' => 'Transport de passagers',
                    '0710' => 'Services de communication'
                ]
            ];

            return new JsonResponse([
                'success' => true,
                'data' => $referentials,
                'timestamp' => date('Y-m-d H:i:s')
            ]);

        } catch (\Exception $e) {
            return $this->createErrorResponse(
                'Erreur lors de la récupération des référentiels',
                Response::HTTP_INTERNAL_SERVER_ERROR,
                'REFERENTIALS_ERROR'
            );
        }
    }

    /**
     * Valide un fichier JSON uploadé
     */
    #[Route('/validate-file', name: 'validate_file', methods: ['POST'])]
    public function validateFile(Request $request): JsonResponse
    {
        try {
            $uploadedFile = $request->files->get('declaration_file');

            if (!$uploadedFile) {
                return $this->createErrorResponse(
                    'Aucun fichier fourni',
                    Response::HTTP_BAD_REQUEST,
                    'MISSING_FILE'
                );
            }

            // Vérifier l'extension
            if ($uploadedFile->getClientOriginalExtension() !== 'json') {
                return $this->createErrorResponse(
                    'Seuls les fichiers JSON sont acceptés',
                    Response::HTTP_BAD_REQUEST,
                    'INVALID_FILE_TYPE'
                );
            }

            // Vérifier la taille (max 10MB)
            if ($uploadedFile->getSize() > 10 * 1024 * 1024) {
                return $this->createErrorResponse(
                    'Fichier trop volumineux (max 10MB)',
                    Response::HTTP_BAD_REQUEST,
                    'FILE_TOO_LARGE'
                );
            }

            // Lire et valider le contenu
            $content = file_get_contents($uploadedFile->getPathname());
            $data = json_decode($content, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                return $this->createErrorResponse(
                    'Fichier JSON invalide: ' . json_last_error_msg(),
                    Response::HTTP_BAD_REQUEST,
                    'INVALID_JSON_FILE'
                );
            }

            // Créer une nouvelle requête avec le contenu du fichier
            $newRequest = new Request([], [], [], [], [], [], json_encode($data));
            $newRequest->headers->set('Content-Type', 'application/json');

            // Déléguer à la méthode de validation standard
            return $this->validateDeclaration($newRequest);

        } catch (\Exception $e) {
            $this->logger->error('File Validation Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->createErrorResponse(
                'Erreur lors de la validation du fichier',
                Response::HTTP_INTERNAL_SERVER_ERROR,
                'FILE_VALIDATION_ERROR'
            );
        }
    }

    /**
     * Générer un fichier PDF exemple valide
     */
    #[Route('/generate-example-pdf', name: 'generate_example_pdf', methods: ['POST'])]
    public function generateExamplePdf(Request $request): Response
    {
        try {
            $data = json_decode($request->getContent(), true);

            // Require data to be provided - no default mock data
            if (!$data || empty($data)) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Données requises pour générer le PDF. Aucune donnée d\'exemple par défaut disponible.'
                ], Response::HTTP_BAD_REQUEST);
            }

            $htmlContent = $this->generatePdfHtml($data);

            return new Response($htmlContent, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="declaration_bct.pdf"'
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors de la génération du PDF: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Endpoint de santé pour vérifier le service
     */
    #[Route('/health', name: 'health', methods: ['GET'])]
    public function health(): JsonResponse
    {
        return new JsonResponse([
            'status' => 'healthy',
            'service' => 'BCT Validation API',
            'version' => '1.0.0',
            'timestamp' => date('Y-m-d H:i:s'),
            'endpoints' => [
                'POST /api/bct/validate' => 'Valider une déclaration JSON',
                'POST /api/bct/validate-file' => 'Valider un fichier JSON',
                'GET /api/bct/referentials' => 'Obtenir les référentiels',
                'POST /api/bct/generate-example-pdf' => 'Générer un PDF exemple',
                'GET /api/bct/health' => 'Vérifier la santé du service'
            ]
        ]);
    }

    /**
     * Générer le contenu HTML pour le PDF selon le format BCT 2025
     */
    private function generatePdfHtml(array $data): string
    {
        $period = $data['declaration_period'] ?? '07/2024';
        $bureauCode = $data['bureau_code'] ?? '1234';

        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Déclaration Mensuelle des Opérations de Change</title>
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        body { font-family: Arial, sans-serif; margin: 0; font-size: 10px; }
        .header { text-align: center; margin-bottom: 15px; }
        .logo { width: 40px; height: 40px; background: #d32f2f; border-radius: 50%; color: white;
                display: inline-flex; align-items: center; justify-content: center; font-weight: bold; font-size: 16px; }
        .title { color: #d32f2f; font-weight: bold; font-size: 14px; margin: 10px 0; }
        .subtitle { font-size: 12px; margin: 5px 0; }
        .period-box { background: #e3f2fd; padding: 8px; margin: 10px 0; text-align: center; border: 1px solid #90caf9; }
        .summary-table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        .summary-table th, .summary-table td { border: 1px solid #333; padding: 4px; text-align: center; font-size: 9px; }
        .summary-table th { background: #1976d2; color: white; font-weight: bold; }
        .details-table { width: 100%; border-collapse: collapse; margin: 10px 0; font-size: 8px; }
        .details-table th, .details-table td { border: 1px solid #333; padding: 2px; text-align: center; }
        .details-table th { background: #d32f2f; color: white; font-weight: bold; }
        .details-table .row-even { background: #fff3e0; }
        .details-table .row-odd { background: #ffffff; }
        .totals-section { background: #fff9c4; padding: 8px; margin-top: 15px; }
        .totals-table { width: 100%; border-collapse: collapse; }
        .totals-table td { padding: 3px; font-size: 9px; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div class="logo">BC</div>
            <div style="text-align: center; flex-grow: 1;">
                <div class="title">BUREAU DE CHANGE INTERNATIONAL</div>
                <div style="font-size: 10px;">Rue Farhat Hached - 1000 TUNIS</div>
                <div class="subtitle">DÉCLARATION MENSUELLE DES OPÉRATIONS DE CHANGE</div>
            </div>
            <div style="text-align: right; font-size: 9px;">
                <div>Déclaration n°: 001/2024</div>
                <div>Date: ' . date('d/m/Y') . '</div>
            </div>
        </div>
    </div>

    <div class="period-box">
        <strong>PÉRIODE: ' . strtoupper($period) . ' (' . $this->formatPeriodName($period) . ')</strong><br>
        Solde encaisse fin de période: ' . $this->calculateTotalBalance($data) . ' TND | Nombre total d\'opérations: ' . $this->countTotalOperations($data) . '
    </div>';

        // Summary table
        $html .= '<div style="font-weight: bold; background: #1976d2; color: white; padding: 5px; text-align: center;">
            RÉSUMÉ DES OPÉRATIONS
        </div>
        <table class="summary-table">
            <tr>
                <th>NOMBRE</th>
                <th>MONTANT TOTAL DEVISES</th>
                <th>CONTRE-VALEUR TND</th>
                <th>PRINCIPALES DEVISES</th>
            </tr>
            <tr>
                <td>' . $this->countTotalOperations($data) . '</td>
                <td>' . $this->formatTotalAmount($data) . '</td>
                <td>' . $this->calculateTotalBalance($data) . ' TND</td>
                <td>EUR, USD</td>
            </tr>
        </table>';

        // Operations details table
        $html .= '<div style="font-weight: bold; background: #d32f2f; color: white; padding: 5px; text-align: center; margin-top: 20px;">
            DÉTAIL DES OPÉRATIONS
        </div>
        <table class="details-table">
            <tr>
                <th>N°</th>
                <th>DATE/HEURE</th>
                <th>TYPE</th>
                <th>DEVISE</th>
                <th>MONTANT</th>
                <th>COURS</th>
                <th>CONTRE-VAL TND</th>
                <th>CLIENT</th>
                <th>NATURE</th>
                <th>BORDEREAU</th>
            </tr>';

        foreach ($data['operations'] as $index => $operation) {
            $detail = $operation['detail'];
            $rowClass = ($index % 2 == 0) ? 'row-even' : 'row-odd';

            $html .= '<tr class="' . $rowClass . '">
                <td>' . str_pad($index + 1, 3, '0', STR_PAD_LEFT) . '</td>
                <td>' . $this->formatOperationDate($detail['operation_date'] ?? '') . '</td>
                <td>' . ($detail['operation_type'] ?? '') . '</td>
                <td>' . $this->getCurrencyName($detail['currency_code'] ?? '') . '</td>
                <td>' . number_format(floatval($detail['currency_amount'] ?? 0), 2) . '</td>
                <td>' . ($detail['exchange_rate'] ?? '') . '</td>
                <td>' . number_format(floatval($detail['dinar_counter_value'] ?? 0), 2) . '</td>
                <td>' . $this->formatClientName($detail) . '</td>
                <td>' . $this->formatNatureCode($detail['operation_nature_code_av'] ?? '') . '</td>
                <td>' . $this->formatVoucherNumber($detail) . '</td>
            </tr>';
        }

        $html .= '</table>';

        // Totals section
        $html .= '<div class="totals-section">
            <div style="font-weight: bold; margin-bottom: 10px;">TOTAUX DE LA PÉRIODE</div>
            <table class="totals-table">
                <tr><td style="width: 70%;">Total Achats EUR:</td><td>' . $this->calculateTotalByTypeAndCurrency($data, 'A', 'EUR') . ' EUR</td></tr>
                <tr><td>Total Achats USD:</td><td>' . $this->calculateTotalByTypeAndCurrency($data, 'A', 'USD') . ' USD</td></tr>
                <tr><td>Total Ventes EUR:</td><td>' . $this->calculateTotalByTypeAndCurrency($data, 'V', 'EUR') . ' EUR</td></tr>
                <tr><td>Total Ventes USD:</td><td>' . $this->calculateTotalByTypeAndCurrency($data, 'V', 'USD') . ' USD</td></tr>
                <tr style="border-top: 2px solid #333; font-weight: bold;"><td>Solde USD (encaissement-décaissement):</td><td>' . $this->calculateNetBalance($data, 'USD') . ' USD</td></tr>
            </table>
        </div>

    <div style="margin-top: 20px; font-size: 9px; text-align: center; color: #666;">
        Document généré automatiquement - Conforme aux spécifications BCT 2025
    </div>
</body>
</html>';

        return $html;
    }

    /**
     * Helper methods for PDF generation
     */
    private function formatPeriodName(string $period): string
    {
        $months = [
            '01' => 'JANVIER', '02' => 'FÉVRIER', '03' => 'MARS', '04' => 'AVRIL',
            '05' => 'MAI', '06' => 'JUIN', '07' => 'JUILLET', '08' => 'AOÛT',
            '09' => 'SEPTEMBRE', '10' => 'OCTOBRE', '11' => 'NOVEMBRE', '12' => 'DÉCEMBRE'
        ];

        if (preg_match('/^(\d{2})\/(\d{4})$/', $period, $matches)) {
            $month = $matches[1];
            $year = $matches[2];
            return ($months[$month] ?? 'MOIS') . ' ' . $year;
        }

        return $period;
    }

    private function calculateTotalBalance(array $data): string
    {
        $total = 0;
        foreach ($data['operations'] as $operation) {
            if (isset($operation['detail']['dinar_counter_value'])) {
                $total += floatval($operation['detail']['dinar_counter_value']);
            }
        }
        return number_format($total, 2);
    }

    private function countTotalOperations(array $data): int
    {
        return count($data['operations'] ?? []);
    }

    private function formatTotalAmount(array $data): string
    {
        $totalEUR = 0;
        $totalUSD = 0;

        foreach ($data['operations'] as $operation) {
            $detail = $operation['detail'];
            $amount = floatval($detail['currency_amount'] ?? 0);
            $currency = $detail['currency_code'] ?? '';

            if ($currency === '978') $totalEUR += $amount; // EUR
            if ($currency === '840') $totalUSD += $amount; // USD
        }

        return number_format($totalEUR, 2) . ' EUR + ' . number_format($totalUSD, 2) . ' USD';
    }

    private function formatOperationDate(string $date): string
    {
        // Convert from JJ/MM/AAAA hh:mm:ss to display format
        return $date;
    }

    private function getCurrencyName(string $code): string
    {
        $currencies = ['978' => 'EUR', '840' => 'USD', '826' => 'GBP', '756' => 'CHF'];
        return $currencies[$code] ?? $code;
    }

    private function formatClientName(array $detail): string
    {
        $lastName = $detail['client_last_name'] ?? '';
        $firstName = $detail['client_first_name'] ?? '';
        return trim($firstName . ' ' . $lastName);
    }

    private function formatNatureCode(string $code): string
    {
        $codes = [
            '1' => 'Non-résident', '2' => 'Résident', '3' => 'Reliquat', '4' => 'Rétrocession',
            '5' => 'Non utilisée', '6' => 'Mission', '7' => 'Autorisation',
            '8' => 'Reconversion', '9' => 'Allocation', '10' => 'Mission', '11' => 'Autorisé BCT'
        ];
        return $codes[$code] ?? $code;
    }

    private function formatVoucherNumber(array $detail): string
    {
        return $detail['purchase_voucher_number'] ?? $detail['sale_voucher_ia'] ?? $detail['emission_voucher_number'] ?? '';
    }

    private function calculateTotalByTypeAndCurrency(array $data, string $type, string $currency): string
    {
        $total = 0;
        $currencyCode = $currency === 'EUR' ? '978' : ($currency === 'USD' ? '840' : '');

        foreach ($data['operations'] as $operation) {
            $detail = $operation['detail'];
            $opType = substr($detail['operation_type'] ?? '', 0, 1);

            if ($opType === $type && ($detail['currency_code'] ?? '') === $currencyCode) {
                $total += floatval($detail['currency_amount'] ?? 0);
            }
        }

        return number_format($total, 2);
    }

    private function calculateNetBalance(array $data, string $currency): string
    {
        $purchases = floatval($this->calculateTotalByTypeAndCurrency($data, 'A', $currency));
        $sales = floatval($this->calculateTotalByTypeAndCurrency($data, 'V', $currency));
        return number_format($purchases - $sales, 2);
    }

    /**
     * Validation spécifique pour opération A0 - ACHAT DE DEVISES AUPRÈS D'UN CLIENT
     */
    private function validateA0Operation(array $detail, int $index, array &$testErrors): void
    {
        // Champs obligatoires systématiques pour A0
        $requiredFields = [
            'exchange_rate' => 'Cours achat/vente obligatoire',
            'dinar_counter_value' => 'Contre-valeur en dinars obligatoire',
            'operation_nature_code_av' => 'Code nature opération Achat/Vente (1-7)',
            'operation_nature_code_bp' => 'Code nature opération Balance Paiement',
            'purchase_voucher_number' => 'Numéro bordereau d\'achat'
        ];

        foreach ($requiredFields as $field => $description) {
            if (empty($detail[$field])) {
                $testErrors[] = [
                    'field' => "operations[{$index}].detail.{$field}",
                    'message' => $description,
                    'code' => 'MISSING_REQUIRED_FIELD',
                    'severity' => 'error',
                    'operation_index' => $index,
                    'suggested_fix' => $description
                ];
            }
        }

        // Validation du code nature A/V (doit être entre 1 et 7 pour A0)
        if (!empty($detail['operation_nature_code_av'])) {
            $natureCode = (int)$detail['operation_nature_code_av'];
            if ($natureCode < 1 || $natureCode > 7) {
                $testErrors[] = [
                    'field' => "operations[{$index}].detail.operation_nature_code_av",
                    'message' => 'Code nature A/V invalide pour A0',
                    'code' => 'INVALID_FIELD_VALUE',
                    'severity' => 'error',
                    'operation_index' => $index,
                    'suggested_fix' => 'Pour A0, codes valides: 1=Achat auprès non-résident, 2=Achat auprès résident, 3=Reliquat allocation touristique, 4=Rétrocession reliquat allocation en cours, 5=Rétrocession allocation non utilisée, 6=Rétrocession frais mission/stage, 7=Reliquat autorisation BCT (F1)'
                ];
            }

            // Validation conditionnelle selon le code nature
            $this->validateA0ConditionalFields($detail, $index, $natureCode, $testErrors);
        }
    }

    /**
     * Validation des champs conditionnels pour A0
     */
    private function validateA0ConditionalFields(array $detail, int $index, int $natureCode, array &$testErrors): void
    {
        // Si code nature = 7 : Autorisation BCT obligatoire
        if ($natureCode === 7) {
            if (empty($detail['bct_authorization_number'])) {
                $testErrors[] = [
                    'field' => "operations[{$index}].detail.bct_authorization_number",
                    'message' => 'N° autorisation BCT obligatoire pour code nature 7',
                    'code' => 'MISSING_CONDITIONAL_FIELD',
                    'severity' => 'error',
                    'operation_index' => $index,
                    'suggested_fix' => 'Numéro d\'autorisation BCT requis pour reliquat montant autorisé'
                ];
            }
            if (empty($detail['bct_authorization_date'])) {
                $testErrors[] = [
                    'field' => "operations[{$index}].detail.bct_authorization_date",
                    'message' => 'Date autorisation BCT obligatoire pour code nature 7',
                    'code' => 'MISSING_CONDITIONAL_FIELD',
                    'severity' => 'error',
                    'operation_index' => $index,
                    'suggested_fix' => 'Date d\'autorisation BCT au format JJMMAAAA'
                ];
            }
        }

        // Si code nature = 6 : Ordre de mission obligatoire
        if ($natureCode === 6) {
            if (empty($detail['mission_order_number'])) {
                $testErrors[] = [
                    'field' => "operations[{$index}].detail.mission_order_number",
                    'message' => 'N° ordre mission obligatoire pour code nature 6',
                    'code' => 'MISSING_CONDITIONAL_FIELD',
                    'severity' => 'error',
                    'operation_index' => $index,
                    'suggested_fix' => 'Numéro d\'ordre de mission requis pour frais mission/stage'
                ];
            }
            if (empty($detail['mission_order_date'])) {
                $testErrors[] = [
                    'field' => "operations[{$index}].detail.mission_order_date",
                    'message' => 'Date ordre mission obligatoire pour code nature 6',
                    'code' => 'MISSING_CONDITIONAL_FIELD',
                    'severity' => 'error',
                    'operation_index' => $index,
                    'suggested_fix' => 'Date d\'ordre de mission au format JJMMAAAA'
                ];
            }
        }

        // Validation des informations client si CVD > 5000 TND
        $cvd = (float)($detail['dinar_counter_value'] ?? 0);
        if ($cvd > 5000) {
            $this->validateClientInfo($detail, $index, $testErrors);
        }

        // Validation déclaration douane si codes 1,2,3,4 ET CVD >= 20000 TND
        if (in_array($natureCode, [1, 2, 3, 4]) && $cvd >= 20000) {
            if (empty($detail['customs_declaration_number'])) {
                $testErrors[] = [
                    'field' => "operations[{$index}].detail.customs_declaration_number",
                    'message' => 'N° déclaration douane obligatoire (CVD >= 20000 TND)',
                    'code' => 'MISSING_CONDITIONAL_FIELD',
                    'severity' => 'error',
                    'operation_index' => $index,
                    'suggested_fix' => 'Numéro de déclaration douane requis pour montants >= 20000 TND'
                ];
            }
            if (empty($detail['customs_declaration_date'])) {
                $testErrors[] = [
                    'field' => "operations[{$index}].detail.customs_declaration_date",
                    'message' => 'Date déclaration douane obligatoire (CVD >= 20000 TND)',
                    'code' => 'MISSING_CONDITIONAL_FIELD',
                    'severity' => 'error',
                    'operation_index' => $index,
                    'suggested_fix' => 'Date de déclaration douane au format JJMMAAAA'
                ];
            }
        }
    }

    /**
     * Validation spécifique pour opération A1 - ENCAISSEMENT DEPUIS COMPTE BANCAIRE
     */
    private function validateA1Operation(array $detail, int $index, array &$testErrors): void
    {
        $requiredFields = [
            'authorized_intermediary_for_domiciliation' => 'ID Intermédiaire agréé domiciliataire',
            'account_withdrawal_voucher' => 'N° bordereau de retrait de devises'
        ];

        foreach ($requiredFields as $field => $description) {
            if (empty($detail[$field])) {
                $testErrors[] = [
                    'field' => "operations[{$index}].detail.{$field}",
                    'message' => $description . ' obligatoire pour A1',
                    'code' => 'MISSING_CONDITIONAL_FIELD',
                    'severity' => 'error',
                    'operation_index' => $index,
                    'suggested_fix' => $description
                ];
            }
        }

        // A1 does NOT require exchange_rate or dinar_counter_value
        // These are only required for A0, V0, V2
    }

    /**
     * Validation spécifique pour opération A2 - ENCAISSEMENT VIA ÉMISSION D'AUTRE BUREAU
     */
    private function validateA2Operation(array $detail, int $index, array &$testErrors): void
    {
        // A2 : Encaissement via autre bureau - champs obligatoires selon BCT 2025
        // Code nature BP est facultatif selon les règles

        // A2 does NOT require exchange_rate or dinar_counter_value
        // These are only required for A0, V0, V2
        // Seuls les champs universels (date, montant, devise, coupures) sont requis
    }

    /**
     * Validation spécifique pour opération V0 - VENTE DE DEVISES À UN CLIENT
     */
    private function validateV0Operation(array $detail, int $index, array &$testErrors): void
    {
        $requiredFields = [
            'exchange_rate' => 'Cours achat/vente obligatoire',
            'dinar_counter_value' => 'Contre-valeur en dinars obligatoire',
            'operation_nature_code_av' => 'Code nature opération Achat/Vente (8-11)',
            'operation_nature_code_bp' => 'Code nature opération Balance Paiement',
            'sale_voucher_ia' => 'Numéro bordereau de vente'
        ];

        foreach ($requiredFields as $field => $description) {
            if (empty($detail[$field])) {
                $testErrors[] = [
                    'field' => "operations[{$index}].detail.{$field}",
                    'message' => $description,
                    'code' => 'MISSING_REQUIRED_FIELD',
                    'severity' => 'error',
                    'operation_index' => $index,
                    'suggested_fix' => $description
                ];
            }
        }

        // Validation du code nature A/V (doit être entre 8 et 11 pour V0)
        if (!empty($detail['operation_nature_code_av'])) {
            $natureCode = (int)$detail['operation_nature_code_av'];
            if ($natureCode < 8 || $natureCode > 11) {
                $testErrors[] = [
                    'field' => "operations[{$index}].detail.operation_nature_code_av",
                    'message' => 'Code nature A/V invalide pour V0',
                    'code' => 'INVALID_FIELD_VALUE',
                    'severity' => 'error',
                    'operation_index' => $index,
                    'suggested_fix' => 'Pour V0, codes valides: 8=Vente à non-résident (reconversion), 9=Vente à résident (allocation touristique), 10=Vente à résident (frais mission/stage), 11=Montant autorisé BCT (F1)'
                ];
            }

            // Validation conditionnelle selon le code nature
            $this->validateV0ConditionalFields($detail, $index, $natureCode, $testErrors);
        }

        // Validation des informations client si CVD > 5000 TND
        $cvd = (float)($detail['dinar_counter_value'] ?? 0);
        if ($cvd > 5000) {
            $this->validateClientInfo($detail, $index, $testErrors);
        }
    }

    /**
     * Validation des champs conditionnels pour V0
     */
    private function validateV0ConditionalFields(array $detail, int $index, int $natureCode, array &$testErrors): void
    {
        // Si code nature = 11 : Autorisation BCT obligatoire
        if ($natureCode === 11) {
            if (empty($detail['bct_authorization_number'])) {
                $testErrors[] = [
                    'field' => "operations[{$index}].detail.bct_authorization_number",
                    'message' => 'N° autorisation BCT obligatoire pour code nature 11',
                    'code' => 'MISSING_CONDITIONAL_FIELD',
                    'severity' => 'error',
                    'operation_index' => $index,
                    'suggested_fix' => 'Numéro d\'autorisation BCT requis'
                ];
            }
            if (empty($detail['bct_authorization_date'])) {
                $testErrors[] = [
                    'field' => "operations[{$index}].detail.bct_authorization_date",
                    'message' => 'Date autorisation BCT obligatoire pour code nature 11',
                    'code' => 'MISSING_CONDITIONAL_FIELD',
                    'severity' => 'error',
                    'operation_index' => $index,
                    'suggested_fix' => 'Date d\'autorisation BCT au format JJMMAAAA'
                ];
            }
        }

        // Si code nature = 10 : Ordre de mission obligatoire
        if ($natureCode === 10) {
            if (empty($detail['mission_order_number'])) {
                $testErrors[] = [
                    'field' => "operations[{$index}].detail.mission_order_number",
                    'message' => 'N° ordre mission obligatoire pour code nature 10',
                    'code' => 'MISSING_CONDITIONAL_FIELD',
                    'severity' => 'error',
                    'operation_index' => $index,
                    'suggested_fix' => 'Numéro d\'ordre de mission requis'
                ];
            }
            if (empty($detail['mission_order_date'])) {
                $testErrors[] = [
                    'field' => "operations[{$index}].detail.mission_order_date",
                    'message' => 'Date ordre mission obligatoire pour code nature 10',
                    'code' => 'MISSING_CONDITIONAL_FIELD',
                    'severity' => 'error',
                    'operation_index' => $index,
                    'suggested_fix' => 'Date d\'ordre de mission au format JJMMAAAA'
                ];
            }
        }

        // Si code nature = 8 : Bordereau achat initial obligatoire
        if ($natureCode === 8) {
            if (empty($detail['initial_purchase_voucher_nr'])) {
                $testErrors[] = [
                    'field' => "operations[{$index}].detail.initial_purchase_voucher_nr",
                    'message' => 'N° bordereau achat initial obligatoire pour code nature 8',
                    'code' => 'MISSING_CONDITIONAL_FIELD',
                    'severity' => 'error',
                    'operation_index' => $index,
                    'suggested_fix' => 'Numéro du bordereau d\'achat initial'
                ];
            }
            if (empty($detail['initial_purchase_intermediary_nr'])) {
                $testErrors[] = [
                    'field' => "operations[{$index}].detail.initial_purchase_intermediary_nr",
                    'message' => 'Bureau/IA d\'achat initial obligatoire pour code nature 8',
                    'code' => 'MISSING_CONDITIONAL_FIELD',
                    'severity' => 'error',
                    'operation_index' => $index,
                    'suggested_fix' => 'Code bureau ou intermédiaire agréé (doit commencer par B ou I)'
                ];
            } elseif (!preg_match('/^[BI]/', $detail['initial_purchase_intermediary_nr'])) {
                $testErrors[] = [
                    'field' => "operations[{$index}].detail.initial_purchase_intermediary_nr",
                    'message' => 'Format bureau/IA invalide',
                    'code' => 'INVALID_FORMAT',
                    'severity' => 'error',
                    'operation_index' => $index,
                    'suggested_fix' => 'Doit commencer par B (bureau) ou I (intermédiaire agréé)'
                ];
            }
        }
    }

    /**
     * Validation des informations client
     */
    private function validateClientInfo(array $detail, int $index, array &$testErrors): void
    {
        $requiredClientFields = [
            'client_identifier_type' => 'Type identifiant client (E, C, S)',
            'client_identifier_code' => 'Code identifiant client',
            'client_last_name' => 'Nom client',
            'client_first_name' => 'Prénom client',
            'country_of_origin_code' => 'Code pays de provenance',
            'client_nationality' => 'Nationalité du client'
        ];

        foreach ($requiredClientFields as $field => $description) {
            if (empty($detail[$field])) {
                $testErrors[] = [
                    'field' => "operations[{$index}].detail.{$field}",
                    'message' => $description . ' obligatoire (CVD > 5000 TND)',
                    'code' => 'MISSING_CONDITIONAL_FIELD',
                    'severity' => 'error',
                    'operation_index' => $index,
                    'suggested_fix' => $description
                ];
            }
        }

        // Validation du type d'identifiant
        if (!empty($detail['client_identifier_type'])) {
            $validTypes = ['E', 'C', 'S'];
            if (!in_array($detail['client_identifier_type'], $validTypes)) {
                $testErrors[] = [
                    'field' => "operations[{$index}].detail.client_identifier_type",
                    'message' => 'Type identifiant client invalide',
                    'code' => 'INVALID_FIELD_VALUE',
                    'severity' => 'error',
                    'operation_index' => $index,
                    'suggested_fix' => 'Types valides: E (passeport européen), C (CIN), S (société)'
                ];
            }
        }

        // Validation conditionnelle selon le code nature
        $natureCode = (int)($detail['operation_nature_code_av'] ?? 0);

        // Si code nature = 8 : Bordereau achat initial et bureau/IA d'achat obligatoires
        if ($natureCode === 8) {
            $conditionalFields = [
                'initial_purchase_voucher_nr' => 'N° bordereau achat initial obligatoire pour code nature 8',
                'initial_purchase_intermediary_nr' => 'Bureau/IA d\'achat initial obligatoire pour code nature 8'
            ];

            foreach ($conditionalFields as $field => $message) {
                if (empty($detail[$field])) {
                    $testErrors[] = [
                        'field' => "operations[{$index}].detail.{$field}",
                        'message' => $message,
                        'code' => 'MISSING_CONDITIONAL_FIELD',
                        'severity' => 'error',
                        'operation_index' => $index,
                        'suggested_fix' => $field === 'initial_purchase_voucher_nr' ?
                            'Numéro du bordereau d\'achat initial' :
                            'Code bureau ou intermédiaire agréé (doit commencer par B ou I)'
                    ];
                }
            }
        }
    }

    /**
     * Validation spécifique pour opération V1 - VERSEMENT DANS COMPTE BANCAIRE
     */
    private function validateV1Operation(array $detail, int $index, array &$testErrors): void
    {
        $requiredFields = [
            'authorized_intermediary_for_domiciliation' => 'ID Intermédiaire agréé domiciliataire',
            'account_deposit_voucher' => 'N° bordereau de versement'
        ];

        foreach ($requiredFields as $field => $description) {
            if (empty($detail[$field])) {
                $testErrors[] = [
                    'field' => "operations[{$index}].detail.{$field}",
                    'message' => $description . ' obligatoire pour V1',
                    'code' => 'MISSING_CONDITIONAL_FIELD',
                    'severity' => 'error',
                    'operation_index' => $index,
                    'suggested_fix' => $description
                ];
            }
        }

        // V1 does NOT require exchange_rate or dinar_counter_value
        // These are only required for A0, V0, V2
    }

    /**
     * Validation spécifique pour opération V2 - VENTE VIA AUTRE INTERMÉDIAIRE AGRÉÉ
     */
    private function validateV2Operation(array $detail, int $index, array &$testErrors): void
    {
        $requiredFields = [
            'exchange_rate' => 'Cours achat/vente obligatoire',
            'dinar_counter_value' => 'Contre-valeur en dinars obligatoire',
            'authorized_intermediary_for_sale' => 'ID Intermédiaire agréé (autre que domiciliataire)',
            'sale_voucher_ia' => 'N° bordereau de vente'
        ];

        foreach ($requiredFields as $field => $description) {
            if (empty($detail[$field])) {
                $testErrors[] = [
                    'field' => "operations[{$index}].detail.{$field}",
                    'message' => $description,
                    'code' => 'MISSING_REQUIRED_FIELD',
                    'severity' => 'error',
                    'operation_index' => $index,
                    'suggested_fix' => $description
                ];
            }
        }
    }

    /**
     * Validation spécifique pour opération V3 - VENTE AU PROFIT D'AUTRE BUREAU
     */
    private function validateV3Operation(array $detail, int $index, array &$testErrors): void
    {
        // V3 : Vente au profit d'un autre bureau - champs obligatoires selon BCT 2025
        $requiredFields = [
            'emission_voucher_number' => 'Numéro bordereau d\'émission obligatoire pour V3',
            'transaction_reference' => 'Référence transaction obligatoire pour V3'
        ];

        foreach ($requiredFields as $field => $description) {
            if (empty($detail[$field])) {
                $testErrors[] = [
                    'field' => "operations[{$index}].detail.{$field}",
                    'message' => $description,
                    'code' => 'MISSING_REQUIRED_FIELD',
                    'severity' => 'error',
                    'operation_index' => $index,
                    'suggested_fix' => $description
                ];
            }
        }

        // V3 does NOT require exchange_rate or dinar_counter_value
        // These are only required for A0, V0, V2
    }

    /**
     * Crée une réponse d'erreur standardisée
     */
    private function createErrorResponse(string $message, int $statusCode, string $errorCode): JsonResponse
    {
        return new JsonResponse([
            'success' => false,
            'error' => [
                'message' => $message,
                'code' => $errorCode,
                'timestamp' => date('Y-m-d H:i:s')
            ]
        ], $statusCode);
    }

    /**
     * Crée une réponse d'erreur de validation
     */
    private function createValidationErrorResponse(array $errors): JsonResponse
    {
        return new JsonResponse([
            'is_valid' => false,
            'errors' => $errors,
            'warnings' => [],
            'summary' => [
                'total_errors' => count($errors),
                'validation_timestamp' => date('Y-m-d H:i:s')
            ]
        ], Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    /**
     * Valide et normalise un montant numérique de manière flexible
     */
    private function validateAndNormalizeAmount(string $amount, string $fieldName, int $maxDecimals = 3): ?array
    {
        // Supprimer les espaces et normaliser
        $amount = trim($amount);

        // Vérifier si c'est un nombre valide
        if (!is_numeric($amount)) {
            return [
                'field' => $fieldName,
                'message' => 'Montant invalide - doit être un nombre',
                'code' => 'INVALID_NUMBER_FORMAT',
                'severity' => 'error',
                'suggested_fix' => 'Utilisez un format numérique valide (ex: 1500.000 ou 1500)'
            ];
        }

        $numericValue = floatval($amount);

        // Vérifier que le montant est positif
        if ($numericValue < 0) {
            return [
                'field' => $fieldName,
                'message' => 'Le montant doit être positif',
                'code' => 'INVALID_AMOUNT',
                'severity' => 'error',
                'suggested_fix' => 'Utilisez un montant positif'
            ];
        }

        // Vérifier le nombre de décimales
        $decimalPart = explode('.', $amount)[1] ?? '';
        if (strlen($decimalPart) > $maxDecimals) {
            return [
                'field' => $fieldName,
                'message' => "Trop de décimales (maximum {$maxDecimals})",
                'code' => 'TOO_MANY_DECIMALS',
                'severity' => 'warning',
                'suggested_fix' => "Limitez à {$maxDecimals} décimales maximum"
            ];
        }

        return null; // Pas d'erreur
    }

    /**
     * Valide un code de devise de manière flexible
     */
    private function validateCurrencyCode(string $currencyCode, string $fieldName): ?array
    {
        $currencyCode = trim($currencyCode);

        // Vérifier que c'est un code à 3 chiffres
        if (!preg_match('/^\d{3}$/', $currencyCode)) {
            return [
                'field' => $fieldName,
                'message' => 'Code devise invalide',
                'code' => 'INVALID_CURRENCY_FORMAT',
                'severity' => 'error',
                'suggested_fix' => 'Utilisez un code ISO numérique à 3 chiffres (ex: 978 pour EUR, 840 pour USD)'
            ];
        }

        // Liste des codes devises valides (peut être étendue)
        $validCurrencies = ['978', '840', '826', '756', '392', '124', '036', '784'];
        if (!in_array($currencyCode, $validCurrencies)) {
            return [
                'field' => $fieldName,
                'message' => 'Code devise non reconnu',
                'code' => 'UNKNOWN_CURRENCY',
                'severity' => 'warning',
                'suggested_fix' => 'Codes courants: 978 (EUR), 840 (USD), 826 (GBP), 756 (CHF)'
            ];
        }

        return null; // Pas d'erreur
    }

    /**
     * Valide une date de manière flexible
     */
    private function validateDate(string $date, string $fieldName, string $format = 'JJ/MM/AAAA hh:mm:ss'): ?array
    {
        $date = trim($date);

        // BCT 2025 format: JJ/MM/AAAA hh:mm:ss
        if ($format === 'JJ/MM/AAAA hh:mm:ss') {
            if (!preg_match('/^\d{2}\/\d{2}\/\d{4} \d{2}:\d{2}:\d{2}$/', $date)) {
                return [
                    'field' => $fieldName,
                    'message' => 'Format de date invalide',
                    'code' => 'INVALID_DATE_FORMAT',
                    'severity' => 'error',
                    'suggested_fix' => 'Format requis: JJ/MM/AAAA hh:mm:ss (ex: 15/07/2024 14:30:52)'
                ];
            }

            // Validate the actual date values
            if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4}) (\d{2}):(\d{2}):(\d{2})$/', $date, $matches)) {
                $day = (int)$matches[1];
                $month = (int)$matches[2];
                $year = (int)$matches[3];
                $hour = (int)$matches[4];
                $minute = (int)$matches[5];
                $second = (int)$matches[6];

                if (!checkdate($month, $day, $year) || $hour > 23 || $minute > 59 || $second > 59) {
                    return [
                        'field' => $fieldName,
                        'message' => 'Date ou heure invalide',
                        'code' => 'INVALID_DATE_VALUES',
                        'severity' => 'error',
                        'suggested_fix' => 'Vérifiez que la date et l\'heure sont valides'
                    ];
                }
            }
        }
        // Legacy format support for backward compatibility
        elseif ($format === 'JJMMAAAAhhmmss') {
            if (!preg_match('/^\d{14}$/', $date)) {
                return [
                    'field' => $fieldName,
                    'message' => 'Format de date invalide',
                    'code' => 'INVALID_DATE_FORMAT',
                    'severity' => 'error',
                    'suggested_fix' => 'Format requis: JJMMAAAAhhmmss (14 chiffres, ex: 15122025143000)'
                ];
            }
        }

        return null; // Pas d'erreur
    }


}
