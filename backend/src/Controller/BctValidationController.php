<?php

namespace App\Controller;

use App\Applications\BctValidationApp\ValidateDeclarationAction;
use App\Applications\BctValidationApp\Message\ValidationRequest;
use App\Applications\BctValidationApp\Services\DeclarationFormatAdapter;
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
    private LoggerInterface $logger;

    public function __construct(
        ValidateDeclarationAction $validateAction,
        DeclarationFormatAdapter $formatAdapter,
        LoggerInterface $logger
    ) {
        $this->validateAction = $validateAction;
        $this->formatAdapter = $formatAdapter;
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

            return new JsonResponse([
                'success' => true,
                'message' => 'Fichier reçu et parsé avec succès',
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

            // Générer des erreurs d'exemple pour les tests
            $testErrors = [];
            foreach ($data['operations'] as $index => $operation) {
                if (empty($operation['detail']['operation_type'])) {
                    $testErrors[] = [
                        'field' => "details[{$index}].operation_type",
                        'message' => 'Type d\'opération obligatoire',
                        'code' => 'MISSING_REQUIRED_FIELD',
                        'severity' => 'error',
                        'operation_index' => $index,
                        'suggested_fix' => 'Utilisez: A0 (achat direct), A1/A2 (achat avec intermédiaire), V0 (vente directe), V1/V2/V3 (vente avec intermédiaire)'
                    ];
                }

                if (empty($operation['detail']['currency_code'])) {
                    $testErrors[] = [
                        'field' => "details[{$index}].currency_code",
                        'message' => 'Code devise obligatoire',
                        'code' => 'MISSING_REQUIRED_FIELD',
                        'severity' => 'error',
                        'operation_index' => $index,
                        'suggested_fix' => 'Utilisez les codes ISO: 978 (EUR), 840 (USD), 826 (GBP), etc.'
                    ];
                }

                if (empty($operation['detail']['currency_amount'])) {
                    $testErrors[] = [
                        'field' => "details[{$index}].currency_amount",
                        'message' => 'Montant en devise obligatoire',
                        'code' => 'MISSING_REQUIRED_FIELD',
                        'severity' => 'error',
                        'operation_index' => $index,
                        'suggested_fix' => 'Format requis: montant numérique positif avec 3 décimales max (ex: 1500.000)'
                    ];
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
                'GET /api/bct/health' => 'Vérifier la santé du service'
            ]
        ]);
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
}
