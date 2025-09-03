<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\BureauRepository;
use App\Repository\MonthlyDeclarationRepository;
use App\Repository\OperationRepository;
use App\Applications\MonthlyDeclarationApp\Services\MonthlyDeclarationApplicationService;
use App\Applications\MonthlyDeclarationApp\Services\MonthlyDeclarationService;
use App\Applications\MonthlyDeclarationApp\Services\DeclarationStatusService;
use App\Applications\MonthlyDeclarationApp\Services\OperationFormattingService;
use App\Service\PdfGenerationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Psr\Log\LoggerInterface;

#[Route('/api/monthly-declarations', name: 'api_monthly_declarations_')]
class MonthlyDeclarationController extends AbstractController
{
    public function __construct(
        private readonly MonthlyDeclarationApplicationService $monthlyDeclarationApplicationService,
        private readonly MonthlyDeclarationService $monthlyDeclarationService,
        private readonly BureauRepository $bureauRepository,
        private readonly MonthlyDeclarationRepository $monthlyDeclarationRepository,
        private readonly OperationRepository $operationRepository,
        private readonly DeclarationStatusService $declarationStatusService,
        private readonly OperationFormattingService $operationFormattingService,
        private readonly PdfGenerationService $pdfGenerationService,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Get all bureaux with complete details and operations for central bank dashboard
     */
    #[Route('/central-bank-dashboard', name: 'central_bank_dashboard', methods: ['GET'])]
    public function getCentralBankDashboard(Request $request): JsonResponse
    {
        try {
            $month = $request->query->get('month');
            $year = $request->query->get('year', date('Y'));

            $bureaux = $this->bureauRepository->findBy(['isActive' => true]);
            $result = [];

            foreach ($bureaux as $bureau) {
                // Get operations for this bureau using the service
                $operations = $this->monthlyDeclarationService->getOperationsForBureau($bureau, $month, $year);

                // Calculate statistics using the service
                $stats = $this->monthlyDeclarationService->calculateMonthlyStats($operations);

                // Format operations for API response
                $operationsDetails = [];
                foreach ($operations as $operation) {
                    $operationsDetails[] = $this->operationFormattingService->formatOperationForApi($operation);
                }

                $bureauData = [
                    'bureau' => [
                        'id' => $bureau->getId(),
                        'code' => $bureau->getCode(),
                        'name' => $bureau->getName(),
                        'license_number' => $bureau->getLicenseNumber(),
                        'address' => $bureau->getAddress(),
                        'city' => $bureau->getCity(),
                        'phone' => $bureau->getPhone(),
                        'email' => $bureau->getEmail(),
                        'manager_name' => $bureau->getManagerName(),
                        'is_active' => $bureau->isActive(),
                        'created_at' => $bureau->getCreatedAt()?->format('Y-m-d H:i:s')
                    ],
                    'statistics' => [
                        'total_operations' => $stats['total_operations'],
                        'total_achats' => $stats['total_achats'],
                        'total_ventes' => $stats['total_ventes'],
                        'montant_total_achats' => $stats['amount_achats'],
                        'montant_total_ventes' => $stats['amount_ventes'],
                        'montant_total' => $stats['amount_achats'] + $stats['amount_ventes']
                    ],
                    'operations' => $operationsDetails,
                    'last_operation_date' => $stats['total_operations'] > 0 ?
                        max(array_map(fn($op) => $op['created_at'] ?? '', $operationsDetails)) : null
                ];

                $result[] = $bureauData;
            }

            // Sort by number of operations descending
            usort($result, function($a, $b) {
                return $b['statistics']['total_operations'] <=> $a['statistics']['total_operations'];
            });

            return $this->json([
                'success' => true,
                'data' => $result,
                'filters' => [
                    'month' => $month,
                    'year' => $year
                ],
                'summary' => [
                    'total_bureaux' => count($result),
                    'total_operations_all' => array_sum(array_column(array_column($result, 'statistics'), 'total_operations')),
                    'total_montant_all' => array_sum(array_column(array_column($result, 'statistics'), 'montant_total'))
                ]
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors du chargement du dashboard: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get monthly declarations for the currently logged-in user's bureau
     */
    #[Route('/my-declarations', name: 'my_declarations', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function getMyDeclarations(Request $request): JsonResponse
    {
        try {
            // Get the current authenticated user
            $user = $this->getUser();
            if (!$user) {
                return $this->json([
                    'success' => false,
                    'message' => 'Utilisateur non authentifié'
                ], Response::HTTP_UNAUTHORIZED);
            }

            // Get the user's bureau
            $bureau = $user->getBureau();
            if (!$bureau) {
                return $this->json([
                    'success' => false,
                    'message' => 'Aucun bureau associé à cet utilisateur'
                ], Response::HTTP_BAD_REQUEST);
            }

            $filters = [
                'month' => $request->query->get('month'),
                'year' => $request->query->get('year')
            ];

            // Déléguer à l'application service
            $result = $this->monthlyDeclarationApplicationService->getMonthlyDeclarationsForBureau($bureau, $user, $filters);

            return $this->json($result);

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors du chargement des déclarations', [
                'error' => $e->getMessage(),
                'user_id' => $this->getUser()?->getId()
            ]);

            return $this->json([
                'success' => false,
                'message' => 'Erreur lors du chargement des déclarations: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get operations for a specific monthly declaration (user's bureau only)
     */
    #[Route('/my-declarations/{declarationId}/operations', name: 'my_declaration_operations', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function getMyDeclarationOperations(int $declarationId): JsonResponse
    {
        try {
            // Get the current authenticated user
            $user = $this->getUser();
            if (!$user) {
                return $this->json([
                    'success' => false,
                    'message' => 'Utilisateur non authentifié'
                ], Response::HTTP_UNAUTHORIZED);
            }

            // Get the user's bureau
            $bureau = $user->getBureau();
            if (!$bureau) {
                return $this->json([
                    'success' => false,
                    'message' => 'Aucun bureau associé à cet utilisateur'
                ], Response::HTTP_BAD_REQUEST);
            }

            // Get the monthly declaration and verify it belongs to the user's bureau
            $declaration = $this->monthlyDeclarationRepository->find($declarationId);
            if (!$declaration) {
                return $this->json([
                    'success' => false,
                    'message' => 'Déclaration non trouvée'
                ], Response::HTTP_NOT_FOUND);
            }

            if ($declaration->getBureau()->getId() !== $bureau->getId()) {
                return $this->json([
                    'success' => false,
                    'message' => 'Accès non autorisé à cette déclaration'
                ], Response::HTTP_FORBIDDEN);
            }

            // Get operations for this declaration
            $operations = $declaration->getOperations();
            $formattedOperations = [];

            foreach ($operations as $operation) {
                $formattedOperations[] = [
                    'id' => $operation->getId(),
                    'operation_type' => $operation->getOperationType(),
                    'operation_date' => $operation->getOperationDate()?->format('Y-m-d H:i:s'),
                    'currency_code' => $operation->getCurrencyCode(),
                    'currency_amount' => (float) $operation->getCurrencyAmount(),
                    'exchange_rate' => (float) ($operation->getExchangeRate() ?? 0),
                    'dinar_counter_value' => (float) ($operation->getDinarCounterValue() ?? 0),
                    'client_first_name' => $operation->getClientFirstName(),
                    'client_last_name' => $operation->getClientLastName(),
                    'client_identifier_code' => $operation->getClientIdentifierCode(),
                    'cashier_id' => $operation->getCashierId(),
                    'currency_denominations' => $operation->getCurrencyDenominations(),
                    'purchase_voucher_number' => $operation->getPurchaseVoucherNumber(),
                    'sale_voucher_ia' => $operation->getSaleVoucherIa(),
                    'operation_nature_code_av' => $operation->getOperationNatureCodeAv(),
                    'created_at' => $operation->getCreatedAt()?->format('Y-m-d H:i:s')
                ];
            }

            return $this->json([
                'success' => true,
                'data' => [
                    'declaration' => [
                        'id' => $declaration->getId(),
                        'declaration_period' => $declaration->getDeclarationPeriod(),
                        'month' => $declaration->getMonth(),
                        'year' => $declaration->getYear(),
                        'status' => $declaration->getStatus(),
                        'total_operations' => $declaration->getTotalOperations()
                    ],
                    'operations' => $formattedOperations
                ],
                'total_operations' => count($formattedOperations)
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors du chargement des opérations: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get all bureaux with their monthly declarations summary
     */
    #[Route('/all-bureaux', name: 'all_bureaux', methods: ['GET'])]
    public function getAllBureauxDeclarations(Request $request): JsonResponse
    {
        try {
            $month = $request->query->get('month');
            $year = $request->query->get('year', date('Y'));

            // Get ALL bureaux (both active and inactive)
            $bureaux = $this->bureauRepository->findAll();
            $result = [];
            $totalOperations = 0;
            $totalAmount = 0;

            foreach ($bureaux as $bureau) {
                // Get operations for this bureau for the selected month/year
                $operations = $this->getOperationsForBureau($bureau, $month, $year);
                $operationsCount = count($operations);
                $bureauTotalAmount = 0;

                foreach ($operations as $operation) {
                    $bureauTotalAmount += $operation->getDinarCounterValue() ?? 0;
                }

                $totalOperations += $operationsCount;
                $totalAmount += $bureauTotalAmount;

                // Determine declaration status for the selected month
                $declarationStatus = $this->getDeclarationStatusForMonth($bureau, $month, $year);

                $bureauData = [
                    'id' => $bureau->getId(),
                    'code' => $bureau->getCode(),
                    'name' => $bureau->getName(),
                    'license_number' => $bureau->getLicenseNumber(),
                    'city' => $bureau->getCity(),
                    'address' => $bureau->getAddress(),
                    'phone' => $bureau->getPhone(),
                    'email' => $bureau->getEmail(),
                    'manager_name' => $bureau->getManagerName(),
                    'is_active' => $bureau->isActive(),
                    'status' => $bureau->isActive() ? 'ACTIF' : 'INACTIF',
                    'declaration_status' => $declarationStatus,
                    'operations_count' => $operationsCount,
                    'total_amount' => $bureauTotalAmount,
                    'created_at' => $bureau->getCreatedAt() ? $bureau->getCreatedAt()->format('Y-m-d H:i:s') : null
                ];

                $result[] = $bureauData;
            }

            return $this->json([
                'success' => true,
                'data' => $result,
                'summary' => [
                    'total_bureaux' => count($bureaux),
                    'total_operations_all' => $totalOperations,
                    'total_montant_all' => $totalAmount,
                    'active_bureaux' => count(array_filter($bureaux, fn($b) => $b->isActive())),
                    'inactive_bureaux' => count(array_filter($bureaux, fn($b) => !$b->isActive()))
                ],
                'filters' => [
                    'month' => $month,
                    'year' => $year
                ]
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors du chargement des bureaux: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get monthly declarations for a specific bureau
     */
    #[Route('/{bureauId}', name: 'bureau_declarations', methods: ['GET'])]
    public function getBureauDeclarations(string $bureauId, Request $request): JsonResponse
    {
        try {
            $bureau = $this->bureauRepository->find($bureauId);
            if (!$bureau) {
                return $this->json([
                    'success' => false,
                    'message' => 'Bureau non trouvé'
                ], Response::HTTP_NOT_FOUND);
            }

            $month = $request->query->get('month');
            $year = $request->query->get('year', date('Y'));

            $declarations = $this->getMonthlyDeclarationsForBureau($bureau, $month, $year);

            return $this->json([
                'success' => true,
                'data' => $declarations,
                'bureau' => [
                    'id' => $bureau->getId(),
                    'code' => $bureau->getCode(),
                    'name' => $bureau->getName(),
                    'license_number' => $bureau->getLicenseNumber(),
                    'city' => $bureau->getCity()
                ]
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors du chargement des déclarations: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get all operations with filtering capabilities
     */
    #[Route('/operations/all', name: 'all_operations', methods: ['GET'])]
    public function getAllOperations(Request $request): JsonResponse
    {
        try {
            $month = $request->query->get('month');
            $year = $request->query->get('year', date('Y'));
            $bureauId = $request->query->get('bureau_id');
            $currencyCode = $request->query->get('currency');
            $operationType = $request->query->get('operation_type');
            $limit = $request->query->get('limit', 100);
            $offset = $request->query->get('offset', 0);

            $queryBuilder = $this->operationRepository->createQueryBuilder('o')
                ->leftJoin('o.bureau', 'b')
                ->addSelect('b');

            // Apply filters
            if ($month && $year) {
                $startDate = new \DateTimeImmutable("$year-$month-01");
                $endDate = $startDate->modify('last day of this month')->setTime(23, 59, 59);

                $queryBuilder->andWhere('o.operationDate >= :startDate')
                           ->andWhere('o.operationDate <= :endDate')
                           ->setParameter('startDate', $startDate)
                           ->setParameter('endDate', $endDate);
            } elseif ($year) {
                $startDate = new \DateTimeImmutable("$year-01-01");
                $endDate = new \DateTimeImmutable("$year-12-31 23:59:59");

                $queryBuilder->andWhere('o.operationDate >= :startDate')
                           ->andWhere('o.operationDate <= :endDate')
                           ->setParameter('startDate', $startDate)
                           ->setParameter('endDate', $endDate);
            }

            if ($bureauId) {
                $queryBuilder->andWhere('o.bureau = :bureauId')
                           ->setParameter('bureauId', $bureauId);
            }

            if ($currencyCode) {
                $queryBuilder->andWhere('o.currencyCode = :currencyCode')
                           ->setParameter('currencyCode', $currencyCode);
            }

            if ($operationType) {
                $queryBuilder->andWhere('o.operationType = :operationType')
                           ->setParameter('operationType', $operationType);
            }

            $queryBuilder->orderBy('o.operationDate', 'DESC')
                       ->setMaxResults($limit)
                       ->setFirstResult($offset);

            $operations = $queryBuilder->getQuery()->getResult();
            $totalQuery = clone $queryBuilder;
            $total = $totalQuery->select('COUNT(o.id)')->setMaxResults(null)->setFirstResult(0)->getQuery()->getSingleScalarResult();

            $result = [];
            foreach ($operations as $operation) {
                $result[] = $this->formatOperationForApi($operation);
            }

            return $this->json([
                'success' => true,
                'data' => $result,
                'pagination' => [
                    'total' => (int)$total,
                    'limit' => (int)$limit,
                    'offset' => (int)$offset,
                    'has_more' => ($offset + $limit) < $total
                ],
                'filters' => [
                    'month' => $month,
                    'year' => $year,
                    'bureau_id' => $bureauId,
                    'currency' => $currencyCode,
                    'operation_type' => $operationType
                ]
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors du chargement des opérations: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get monthly statistics for dashboard
     */
    #[Route('/statistics', name: 'statistics', methods: ['GET'])]
    public function getStatistics(Request $request): JsonResponse
    {
        try {
            $month = $request->query->get('month');
            $year = $request->query->get('year', date('Y'));

            $queryBuilder = $this->operationRepository->createQueryBuilder('o');

            if ($month && $year) {
                $startDate = new \DateTimeImmutable("$year-$month-01");
                $endDate = $startDate->modify('last day of this month')->setTime(23, 59, 59);

                $queryBuilder->andWhere('o.operationDate >= :startDate')
                           ->andWhere('o.operationDate <= :endDate')
                           ->setParameter('startDate', $startDate)
                           ->setParameter('endDate', $endDate);
            } elseif ($year) {
                $startDate = new \DateTimeImmutable("$year-01-01");
                $endDate = new \DateTimeImmutable("$year-12-31 23:59:59");

                $queryBuilder->andWhere('o.operationDate >= :startDate')
                           ->andWhere('o.operationDate <= :endDate')
                           ->setParameter('startDate', $startDate)
                           ->setParameter('endDate', $endDate);
            }

            $operations = $queryBuilder->getQuery()->getResult();

            $stats = [
                'total_operations' => count($operations),
                'total_bureaux' => $this->bureauRepository->count(['isActive' => true]),
                'total_achats' => 0,
                'total_ventes' => 0,
                'total_amount_achats' => 0.0,
                'total_amount_ventes' => 0.0,
                'currencies' => [],
                'monthly_breakdown' => []
            ];

            $currencyStats = [];
            $monthlyStats = [];

            foreach ($operations as $operation) {
                $isAchat = in_array($operation->getOperationType(), ['A0', 'A1', 'A2']);
                $amount = (float)$operation->getDinarCounterValue();
                $currency = $operation->getCurrencyCode();
                $monthKey = $operation->getOperationDate()->format('Y-m');

                if ($isAchat) {
                    $stats['total_achats']++;
                    $stats['total_amount_achats'] += $amount;
                } else {
                    $stats['total_ventes']++;
                    $stats['total_amount_ventes'] += $amount;
                }

                // Currency statistics
                if (!isset($currencyStats[$currency])) {
                    $currencyStats[$currency] = [
                        'code' => $currency,
                        'name' => $this->getCurrencyName($currency),
                        'total_operations' => 0,
                        'total_amount' => 0.0
                    ];
                }
                $currencyStats[$currency]['total_operations']++;
                $currencyStats[$currency]['total_amount'] += $amount;

                // Monthly breakdown
                if (!isset($monthlyStats[$monthKey])) {
                    $monthlyStats[$monthKey] = [
                        'month' => $monthKey,
                        'operations' => 0,
                        'achats' => 0,
                        'ventes' => 0,
                        'amount' => 0.0
                    ];
                }
                $monthlyStats[$monthKey]['operations']++;
                $monthlyStats[$monthKey][$isAchat ? 'achats' : 'ventes']++;
                $monthlyStats[$monthKey]['amount'] += $amount;
            }

            $stats['currencies'] = array_values($currencyStats);
            $stats['monthly_breakdown'] = array_values($monthlyStats);

            return $this->json([
                'success' => true,
                'data' => $stats,
                'filters' => [
                    'month' => $month,
                    'year' => $year
                ]
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors du calcul des statistiques: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Helper method to get monthly declarations for a bureau
     */
    private function getMonthlyDeclarationsForBureau(Bureau $bureau, ?string $month = null, ?string $year = null): array
    {
        return $this->monthlyDeclarationService->getMonthlyDeclarationsForBureau($bureau, $month, $year);
    }

    /**
     * Build a monthly declaration object
     */
    private function buildMonthlyDeclaration(Bureau $bureau, int $month, string $year, array $operations): array
    {
        return $this->monthlyDeclarationService->buildMonthlyDeclaration($bureau, $month, $year, $operations);
    }

    /**
     * Format operation for API response
     */
    private function formatOperationForApi(Operation $operation): array
    {
        return $this->operationFormattingService->formatOperationForApi($operation);
    }





    /**
     * Test endpoint simple pour diagnostiquer les problèmes
     */
    #[Route('/test/{bureauId}', name: 'test', methods: ['GET'])]
    public function testMonthlyDeclarations(int $bureauId): JsonResponse
    {
        try {
            // For now, return a mix of real and mock data to ensure the frontend works
            // Try to get real bureau from database first
            try {
                $bureau = $this->bureauRepository->find($bureauId);
                if ($bureau) {
                    // Get real operations from database
                    $operations = $this->operationRepository->findBy(['bureau' => $bureau], ['operationDate' => 'DESC'], 50);

                    if (!empty($operations)) {
                        // Get real monthly declarations data
                        $monthlyDeclarations = $this->getMonthlyDeclarationsData($bureau);

                        return $this->json([
                            'success' => true,
                            'data' => $monthlyDeclarations,
                            'bureau' => [
                                'id' => $bureau->getId(),
                                'code' => $bureau->getCode(),
                                'name' => $bureau->getName()
                            ],
                            'message' => 'Données réelles depuis la base de données'
                        ]);
                    }
                }
            } catch (\Exception $dbError) {
                // Database error, return error response
                error_log("Database error: " . $dbError->getMessage());
                return $this->json([
                    'success' => false,
                    'message' => 'Erreur de connexion à la base de données',
                    'error' => $dbError->getMessage()
                ], 500);
            }

            // No data found
            return $this->json([
                'success' => true,
                'data' => [],
                'message' => 'Aucune donnée trouvée pour ce bureau'
            ]);

            // Test simple : récupérer les opérations sans groupement
            $operations = $this->operationRepository->findBy(['bureau' => $bureau], ['operationDate' => 'DESC']);

            // Grouper les opérations par mois/année - SEULEMENT les mois qui ont des opérations
            $monthlyData = [];
            foreach ($operations as $operation) {
                $date = $operation->getOperationDate();
                $year = (int)$date->format('Y');
                $month = (int)$date->format('m');
                $key = $year . '-' . $month;

                if (!isset($monthlyData[$key])) {
                    $monthlyData[$key] = [
                        'year' => $year,
                        'month' => $month,
                        'month_name' => $this->getMonthName($month),
                        'total_operations' => 0,
                        'total_achats' => 0,
                        'total_ventes' => 0,
                        'total_amount_achats' => 0.0,
                        'total_amount_ventes' => 0.0,
                        'status' => 'BROUILLON',
                        'date_creation' => $this->getCreationDate($year, $month),
                        'date_submission' => null,
                        'operations' => []
                    ];
                }

                // Ajouter l'opération au mois avec le format BCT complet
                $formattedOperation = $this->formatOperation($operation);
                $monthlyData[$key]['operations'][] = $formattedOperation;
                $monthlyData[$key]['total_operations']++;

                $amount = (float)$operation->getDinarCounterValue();
                $operationType = $operation->getOperationType();

                if ($operationType && $operationType[0] === 'A') {
                    $monthlyData[$key]['total_achats']++;
                    $monthlyData[$key]['total_amount_achats'] += $amount;
                } else {
                    $monthlyData[$key]['total_ventes']++;
                    $monthlyData[$key]['total_amount_ventes'] += $amount;
                }
            }

            // Convertir en tableau et trier par date décroissante
            $result = array_values($monthlyData);
            usort($result, function($a, $b) {
                return ($b['year'] * 100 + $b['month']) - ($a['year'] * 100 + $a['month']);
            });

            // Ajouter les dates de soumission selon le statut
            foreach ($result as &$item) {
                if (in_array($item['status'], ['SOUMISE', 'ACCEPTEE', 'REJETEE'])) {
                    $creationDate = new \DateTime($item['date_creation']);
                    $submissionDate = clone $creationDate;
                    $item['date_submission'] = $submissionDate->modify('+1 day')->format('d/m/Y');
                }
                $item['date_creation'] = (new \DateTime($item['date_creation']))->format('d/m/Y');
            }

            return $this->json([
                'success' => true,
                'data' => $result,
                'bureau' => [
                    'id' => $bureau->getId(),
                    'code' => $bureau->getCode(),
                    'name' => $bureau->getName()
                ]
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur: ' . $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Récupère les déclarations mensuelles groupées par mois/année
     */
    #[Route('/{bureauId}', name: 'list', methods: ['GET'])]
    public function getMonthlyDeclarations(int $bureauId, Request $request): JsonResponse
    {
        try {
            $bureau = $this->bureauRepository->find($bureauId);
            if (!$bureau) {
                return $this->json([
                    'success' => false,
                    'message' => 'Bureau non trouvé'
                ], Response::HTTP_NOT_FOUND);
            }

            // Récupérer les opérations groupées par mois/année
            $monthlyDeclarations = $this->getMonthlyDeclarationsData($bureau);

            return $this->json([
                'success' => true,
                'data' => $monthlyDeclarations,
                'bureau' => [
                    'id' => $bureau->getId(),
                    'code' => $bureau->getCode(),
                    'name' => $bureau->getName()
                ]
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des déclarations mensuelles'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Test endpoint pour récupérer les opérations d'un mois spécifique (sans authentification)
     */
    #[Route('/test/{bureauId}/{year}/{month}', name: 'test_details', methods: ['GET'])]
    public function testMonthlyDeclarationDetails(int $bureauId, int $year, int $month): JsonResponse
    {
        try {
            $bureau = $this->bureauRepository->find($bureauId);
            if (!$bureau) {
                return $this->json([
                    'success' => false,
                    'message' => 'Bureau non trouvé'
                ], Response::HTTP_NOT_FOUND);
            }

            // Récupérer les opérations du mois spécifique
            $operations = $this->operationRepository->findByBureauAndMonth($bureau, $year, $month);

            $formattedOperations = [];
            foreach ($operations as $operation) {
                $formattedOperations[] = $this->formatOperation($operation);
            }

            return $this->json([
                'success' => true,
                'data' => [
                    'year' => $year,
                    'month' => $month,
                    'month_name' => $this->getMonthName($month),
                    'operations' => $formattedOperations,
                    'total_operations' => count($formattedOperations)
                ]
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get BCT format sample data for testing
     */
    #[Route('/test/{bureauId}', name: 'test_bct_data', methods: ['GET'])]
    public function getBctSampleData(int $bureauId): JsonResponse
    {
        try {
            $bureau = $this->bureauRepository->find($bureauId);
            if (!$bureau) {
                return $this->json([
                    'success' => false,
                    'message' => 'Bureau non trouvé'
                ], Response::HTTP_NOT_FOUND);
            }

            // Generate sample BCT format data
            $sampleData = $this->generateBctSampleData($bureau);

            return $this->json([
                'success' => true,
                'data' => $sampleData,
                'bureau' => [
                    'id' => $bureau->getId(),
                    'code' => $bureau->getCode(),
                    'name' => $bureau->getName()
                ]
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors du chargement des données BCT: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Récupère les détails d'une déclaration mensuelle
     */
    #[Route('/{bureauId}/{year}/{month}', name: 'details', methods: ['GET'])]
    public function getMonthlyDeclarationDetails(int $bureauId, int $year, int $month): JsonResponse
    {
        try {
            $bureau = $this->bureauRepository->find($bureauId);
            if (!$bureau) {
                return $this->json([
                    'success' => false,
                    'message' => 'Bureau non trouvé'
                ], Response::HTTP_NOT_FOUND);
            }

            // Récupérer les opérations pour le mois/année spécifique
            $operations = $this->operationRepository->findByBureauAndMonth($bureau, $year, $month);

            // Calculate statistics using the service
            $stats = $this->monthlyDeclarationService->calculateMonthlyStats($operations);

            // Format operations using the service
            $formattedOperations = array_map(function(Operation $operation) {
                return $this->operationFormattingService->formatOperation($operation);
            }, $operations);

            return $this->json([
                'success' => true,
                'data' => [
                    'operations' => $formattedOperations,
                    'stats' => $stats,
                    'period' => sprintf('%02d%04d', $month, $year),
                    'bureau' => [
                        'id' => $bureau->getId(),
                        'code' => $bureau->getCode(),
                        'name' => $bureau->getName()
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des détails de la déclaration'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    private function getMonthlyDeclarationsData(Bureau $bureau): array
    {
        return $this->monthlyDeclarationService->getMonthlyDeclarationsData($bureau);
    }







    /**
     * Get operations for a specific bureau and month/year
     */
    private function getOperationsForBureau($bureau, $month = null, $year = null): array
    {
        return $this->monthlyDeclarationService->getOperationsForBureau($bureau, $month, $year);
    }

    /**
     * Update declaration status after BCT validation
     */
    #[Route('/{id}/status', name: 'update_declaration_status', methods: ['PUT'])]
    #[IsGranted('ROLE_USER')]
    public function updateDeclarationStatus(int $id, Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);

            if (!$data || !isset($data['status'])) {
                return $this->json([
                    'success' => false,
                    'message' => 'Statut manquant'
                ], Response::HTTP_BAD_REQUEST);
            }

            $status = $data['status'];
            $validationResult = $data['bct_validation_result'] ?? null;

            // Use the DeclarationStatusService to update the status
            $result = $this->declarationStatusService->updateDeclarationStatus($id, $status, $validationResult);

            return $this->json([
                'success' => true,
                'message' => 'Statut mis à jour avec succès',
                'data' => $result
            ]);

        } catch (\InvalidArgumentException $e) {
            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour du statut: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Submit declaration to BCT and handle validation result
     */
    #[Route('/{id}/submit', name: 'submit_declaration', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function submitDeclaration(int $id, Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);

            if (!$data) {
                return $this->json([
                    'success' => false,
                    'message' => 'Données de validation manquantes'
                ], Response::HTTP_BAD_REQUEST);
            }

            // Use the application service to handle the submission
            $result = $this->monthlyDeclarationApplicationService->submitDeclarationToBCT($id, $data);

            return $this->json($result);

        } catch (\InvalidArgumentException $e) {
            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la soumission de la déclaration: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Validate a declaration and update its status to VALIDE if validation passes
     */
    #[Route('/{id}/validate', name: 'validate_declaration', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function validateDeclaration(int $id): JsonResponse
    {
        try {
            // Use the application service to validate the declaration
            $result = $this->monthlyDeclarationApplicationService->validateDeclaration($id);

            return $this->json([
                'success' => true,
                'message' => $result['is_valid'] ? 'Déclaration validée avec succès' : 'Déclaration invalide',
                'data' => $result,
                'is_valid' => $result['is_valid']
            ]);

        } catch (\InvalidArgumentException $e) {
            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la validation: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Check if a declaration can be submitted (prevent duplicates)
     */
    #[Route('/{id}/can-submit', name: 'can_submit_declaration', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function canSubmitDeclaration(int $id): JsonResponse
    {
        try {
            $canSubmit = $this->declarationStatusService->canSubmitDeclaration($id);

            $declaration = $this->monthlyDeclarationRepository->find($id);
            if (!$declaration) {
                return $this->json([
                    'success' => false,
                    'message' => 'Déclaration non trouvée'
                ], Response::HTTP_NOT_FOUND);
            }

            $currentStatus = $declaration->getStatus();
            $message = '';

            if ($canSubmit) {
                $message = 'La déclaration peut être soumise';
            } else {
                switch ($currentStatus) {
                    case 'VALIDE':
                        $message = 'Cette déclaration a déjà été validée et ne peut pas être resoumise';
                        break;
                    case 'SOUMISE':
                        $message = 'Cette déclaration est en cours de traitement';
                        break;
                    default:
                        $message = 'Cette déclaration ne peut pas être soumise dans son état actuel';
                }
            }

            return $this->json([
                'success' => true,
                'can_submit' => $canSubmit,
                'current_status' => $currentStatus,
                'message' => $message
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la vérification: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Download declaration PDF
     */
    #[Route('/{id}/pdf', name: 'download_declaration_pdf', methods: ['GET'])]
    #[Route('/pdf/{year}/{month}', name: 'download_declaration_pdf_by_period', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function downloadDeclarationPdf(int $id = null, int $year = null, int $month = null): Response
    {
        try {
            // Get current user's bureau
            $user = $this->getUser();
            if (!$user) {
                return $this->json([
                    'success' => false,
                    'message' => 'Utilisateur non authentifié'
                ], Response::HTTP_UNAUTHORIZED);
            }

            $bureau = $user->getBureau();
            if (!$bureau) {
                return $this->json([
                    'success' => false,
                    'message' => 'Bureau non trouvé pour cet utilisateur'
                ], Response::HTTP_NOT_FOUND);
            }

            // Determine the period to use for PDF generation
            if ($year && $month) {
                // Use provided year and month from route parameters
                $declarationPeriod = sprintf('%02d/%04d', $month, $year);
            } elseif ($id) {
                // Try to fetch the actual monthly declaration by ID
                $monthlyDeclaration = $this->monthlyDeclarationRepository->find($id);

                if (!$monthlyDeclaration) {
                    return $this->json([
                        'success' => false,
                        'message' => 'Déclaration non trouvée'
                    ], Response::HTTP_NOT_FOUND);
                }

                if ($monthlyDeclaration->getBureau() !== $bureau) {
                    return $this->json([
                        'success' => false,
                        'message' => 'Accès non autorisé à cette déclaration'
                    ], Response::HTTP_FORBIDDEN);
                }

                // Check if declaration is VALIDE before allowing PDF download
                if ($monthlyDeclaration->getStatus() !== 'VALIDE') {
                    return $this->json([
                        'success' => false,
                        'message' => 'Le PDF ne peut être téléchargé que pour les déclarations validées. Statut actuel: ' . $monthlyDeclaration->getStatus()
                    ], Response::HTTP_BAD_REQUEST);
                }

                $declarationPeriod = $monthlyDeclaration->getDeclarationPeriod();
                $periodParts = explode('/', $declarationPeriod);
                $month = (int)$periodParts[0];
                $year = (int)$periodParts[1];
            } else {
                // Default to current month
                $declarationPeriod = date('m/Y');
                $month = (int)date('m');
                $year = (int)date('Y');
            }

            $declarationData = [
                'declaration_period' => $declarationPeriod,
                'bureau_code' => $bureau->getCode(),
                'id' => $id ?? 0,
                'year' => $year,
                'month' => $month
            ];

            // Get actual operations from database for the specified period
            $operationEntities = $this->operationRepository->findByBureauAndMonth($bureau, $year, $month);

            // Convert Operation entities to array format expected by PDF service
            $operations = $this->operationFormattingService->convertOperationsToArray($operationEntities);

            // Generate PDF
            $pdfContent = $this->pdfGenerationService->generateDeclarationPdf(
                $declarationData,
                $operations,
                $bureau
            );

            // Return PDF as blob response for direct download
            $filename = sprintf('declaration_%s_%s.pdf', str_replace('/', '', $declarationPeriod), $bureau->getCode());

            $response = new Response($pdfContent);
            $response->headers->set('Content-Type', 'application/pdf');
            $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');
            $response->headers->set('Content-Length', strlen($pdfContent));

            return $response;

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la génération du PDF: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get declaration status for a specific bureau and month/year
     */
    private function getDeclarationStatusForMonth($bureau, $month = null, $year = null): string
    {
        return $this->monthlyDeclarationService->getDeclarationStatusForMonth($bureau, $month, $year);
    }

    /**
     * Generate BCT format sample data
     */
    private function generateBctSampleData($bureau): array
    {
        $currentYear = date('Y');
        $currentMonth = date('n');

        $declarations = [];

        // Generate sample data for the last 6 months
        for ($i = 0; $i < 6; $i++) {
            $month = $currentMonth - $i;
            $year = $currentYear;

            if ($month <= 0) {
                $month += 12;
                $year--;
            }

            $monthName = $this->getMonthName($month);
            $declarationPeriod = sprintf('%02d/%04d', $month, $year);

            // Generate sample operations for this month
            $operations = $this->operationFormattingService->generateSampleBctOperations($bureau, $month, $year);

            $totalOperations = count($operations);
            $totalAchats = 0;
            $totalVentes = 0;
            $totalAmountAchats = 0;
            $totalAmountVentes = 0;

            foreach ($operations as $operation) {
                if (strpos($operation['detail']['operation_type'], 'A') === 0) {
                    $totalAchats++;
                    $totalAmountAchats += floatval($operation['detail']['dinar_counter_value'] ?? 0);
                } else {
                    $totalVentes++;
                    $totalAmountVentes += floatval($operation['detail']['dinar_counter_value'] ?? 0);
                }
            }

            $status = $i < 2 ? 'BROUILLON' : ($i < 4 ? 'ACCEPTEE' : 'SOUMISE');

            $declarations[] = [
                'declaration_period' => $declarationPeriod,
                'bureau_code' => $bureau->getCode(),
                'year' => $year,
                'month' => $month,
                'month_name' => $monthName,
                'total_operations' => $totalOperations,
                'total_achats' => $totalAchats,
                'total_ventes' => $totalVentes,
                'total_amount_achats' => $totalAmountAchats,
                'total_amount_ventes' => $totalAmountVentes,
                'status' => $status,
                'date_creation' => sprintf('%04d-%02d-01', $year, $month),
                'date_submission' => $status === 'ACCEPTEE' ? sprintf('%04d-%02d-15', $year, $month) : null,
                'operations' => $operations
            ];
        }

        return $declarations;
    }



    /**
     * Get example monthly declarations from database in BCT hierarchical format (Public endpoint for testing)
     */
    #[Route('/examples', name: 'examples', methods: ['GET'])]
    public function getExampleDeclarations(Request $request): JsonResponse
    {
        try {
            // Get filtering parameters
            $filters = [
                'bureau_code' => $request->query->get('bureau_code'),
                'declaration_period' => $request->query->get('declaration_period'),
                'operation_type' => $request->query->get('operation_type'),
                'year' => $request->query->get('year'),
                'month' => $request->query->get('month'),
                'date_from' => $request->query->get('date_from'),
                'date_to' => $request->query->get('date_to')
            ];

            // Remove null filters
            $filters = array_filter($filters, function($value) {
                return $value !== null && $value !== '';
            });

            // Get monthly declarations from database
            $monthlyDeclarations = $this->monthlyDeclarationRepository->findWithFilters($filters);

            // Format response in BCT hierarchical structure
            $response = [];
            foreach ($monthlyDeclarations as $declaration) {
                $declarationData = [
                    'declaration_period' => $declaration->getDeclarationPeriod(),
                    'bureau_code' => $declaration->getBureauCode(),
                    'operations' => []
                ];

                foreach ($declaration->getOperations() as $operation) {
                    $operationData = [
                        'header' => [
                            'record_type' => $operation->getHeaderRecordType() ?? 'E',
                            'office_id' => $operation->getHeaderOfficeId() ?? $declaration->getBureauCode(),
                            'declaration_period' => $operation->getHeaderDeclarationPeriod() ?? $declaration->getDeclarationPeriod(),
                            'counter_value_dinars' => $operation->getHeaderCounterValueDinars() ?? $operation->getDinarCounterValue(),
                            'number_of_entries' => (string) ($operation->getHeaderNumberOfEntries() ?? 1)
                        ],
                        'detail' => [
                            'record_type' => $operation->getDetailRecordType() ?? 'D',
                            'bureau_identifier' => $declaration->getBureauCode(),
                            'cashier_id' => $operation->getCashierId(),
                            'operation_date' => $operation->getOperationDate()->format('d/m/Y H:i:s'),
                            'currency_amount' => $operation->getCurrencyAmount(),
                            'currency_code' => $operation->getCurrencyCode(),
                            'operation_type' => $operation->getOperationType()
                        ]
                    ];

                    // Add conditional fields based on operation type
                    $detail = &$operationData['detail'];

                    if ($operation->getCurrencyDenominations()) {
                        $detail['currency_denominations'] = $operation->getCurrencyDenominations();
                    }
                    if ($operation->getExchangeRate()) {
                        $detail['exchange_rate'] = $operation->getExchangeRate();
                    }
                    if ($operation->getDinarCounterValue()) {
                        $detail['dinar_counter_value'] = $operation->getDinarCounterValue();
                    }
                    if ($operation->getOperationNatureCodeAv()) {
                        $detail['operation_nature_code_av'] = $operation->getOperationNatureCodeAv();
                    }
                    if ($operation->getOperationNatureCodeBp()) {
                        $detail['operation_nature_code_bp'] = $operation->getOperationNatureCodeBp();
                    }

                    // Client information (only for A0 and V0)
                    if (in_array($operation->getOperationType(), ['A0', 'V0'])) {
                        if ($operation->getClientIdentifierType()) {
                            $detail['client_identifier_type'] = $operation->getClientIdentifierType();
                        }
                        if ($operation->getClientIdentifierCode()) {
                            $detail['client_identifier_code'] = $operation->getClientIdentifierCode();
                        }
                        if ($operation->getClientLastName()) {
                            $detail['client_last_name'] = $operation->getClientLastName();
                        }
                        if ($operation->getClientFirstName()) {
                            $detail['client_first_name'] = $operation->getClientFirstName();
                        }
                        if ($operation->getClientNationality()) {
                            $detail['client_nationality'] = $operation->getClientNationality();
                        }
                        if ($operation->getCountryOfOriginCode()) {
                            $detail['country_of_origin_code'] = $operation->getCountryOfOriginCode();
                        }
                    }

                    // Voucher and reference fields
                    if ($operation->getPurchaseVoucherNumber()) {
                        $detail['purchase_voucher_number'] = $operation->getPurchaseVoucherNumber();
                    }
                    if ($operation->getAuthorizedIntermediaryForDomiciliation()) {
                        $detail['authorized_intermediary_for_domiciliation'] = $operation->getAuthorizedIntermediaryForDomiciliation();
                    }
                    if ($operation->getAccountWithdrawalVoucher()) {
                        $detail['account_withdrawal_voucher'] = $operation->getAccountWithdrawalVoucher();
                    }
                    if ($operation->getSaleVoucherIa()) {
                        $detail['sale_voucher_ia'] = $operation->getSaleVoucherIa();
                    }
                    if ($operation->getInitialPurchaseVoucherNr()) {
                        $detail['initial_purchase_voucher_nr'] = $operation->getInitialPurchaseVoucherNr();
                    }
                    if ($operation->getInitialPurchaseIntermediaryNr()) {
                        $detail['initial_purchase_intermediary_nr'] = $operation->getInitialPurchaseIntermediaryNr();
                    }
                    if ($operation->getAccountDepositVoucher()) {
                        $detail['account_deposit_voucher'] = $operation->getAccountDepositVoucher();
                    }
                    if ($operation->getAuthorizedIntermediaryForSale()) {
                        $detail['authorized_intermediary_for_sale'] = $operation->getAuthorizedIntermediaryForSale();
                    }
                    if ($operation->getEmissionVoucherNumber()) {
                        $detail['emission_voucher_number'] = $operation->getEmissionVoucherNumber();
                    }
                    if ($operation->getTransactionReference()) {
                        $detail['transaction_reference'] = $operation->getTransactionReference();
                    }

                    $declarationData['operations'][] = $operationData;
                }

                $response[] = $declarationData;
            }

            // Get statistics
            $statistics = $this->monthlyDeclarationRepository->getStatistics($filters);

            return $this->json([
                'success' => true,
                'data' => $response,
                'statistics' => $statistics,
                'filters' => $filters,
                'total_declarations' => count($response),
                'message' => 'Déclarations mensuelles récupérées avec succès'
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des déclarations: ' . $e->getMessage(),
                'error_details' => [
                    'file' => $e->getFile(),
                    'line' => $e->getLine()
                ]
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }



    /**
     * Get sample operations for PDF generation (fallback method)
     */
    private function getSampleOperationsForPdf(Bureau $bureau): array
    {
        // This method is kept as a fallback for testing purposes
        // In production, the convertOperationsToArray method should be used instead
        return [
            [
                'operation_type' => 'A0',
                'currency_code' => 'USD',
                'currency_amount' => '1000.00',
                'exchange_rate' => '3.1500',
                'dinar_counter_value' => '3150.00',
                'amount_tnd' => '3150.00',
                'operation_date' => date('Y-m-d'),
                'client_last_name' => 'MARTIN Jean',
                'client_first_name' => 'Jean',
                'client_cin' => 'Passeport'
            ],
            [
                'operation_type' => 'V0',
                'currency_code' => 'EUR',
                'currency_amount' => '500.00',
                'exchange_rate' => '3.4500',
                'dinar_counter_value' => '1725.00',
                'amount_tnd' => '1725.00',
                'operation_date' => date('Y-m-d'),
                'client_last_name' => 'BEN AHMED Mohamed',
                'client_first_name' => 'Mohamed',
                'client_cin' => '12345678'
            ],
            [
                'operation_type' => 'A0',
                'currency_code' => 'EUR',
                'currency_amount' => '800.00',
                'exchange_rate' => '3.4200',
                'dinar_counter_value' => '2736.00',
                'amount_tnd' => '2736.00',
                'operation_date' => date('Y-m-d'),
                'client_last_name' => 'JEMLI Fatma',
                'client_first_name' => 'Fatma',
                'client_cin' => '87654321'
            ],
            [
                'operation_type' => 'V0',
                'currency_code' => 'EUR',
                'currency_amount' => '1000.00',
                'exchange_rate' => '3.4600',
                'dinar_counter_value' => '3460.00',
                'amount_tnd' => '3460.00',
                'operation_date' => date('Y-m-d'),
                'client_last_name' => 'TRABELSI Ahmed',
                'client_first_name' => 'Ahmed',
                'client_cin' => '11223344'
            ],
            [
                'operation_type' => 'A0',
                'currency_code' => 'USD',
                'currency_amount' => '1500.00',
                'exchange_rate' => '3.1650',
                'dinar_counter_value' => '4747.50',
                'amount_tnd' => '4747.50',
                'operation_date' => date('Y-m-d'),
                'client_last_name' => 'SCHMIDT Hans',
                'client_first_name' => 'Hans',
                'client_cin' => 'Passeport'
            ]
        ];
    }
}
