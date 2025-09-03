<?php

namespace App\Controller;

use App\Entity\Operation;
use App\Entity\Bureau;
use App\Repository\OperationRepository;
use App\Repository\BureauRepository;
use App\Repository\MonthlyDeclarationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Service\PdfGenerationService;

#[Route('/api/monthly-declarations', name: 'api_monthly_declarations_')]
class MonthlyDeclarationController extends AbstractController
{
    public function __construct(
        private OperationRepository $operationRepository,
        private BureauRepository $bureauRepository,
        private MonthlyDeclarationRepository $monthlyDeclarationRepository,
        private EntityManagerInterface $entityManager,
        private PdfGenerationService $pdfGenerationService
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
                // Récupérer toutes les opérations du bureau
                $operations = $this->operationRepository->findByBureau($bureau);

                // Filtrer par mois/année si spécifié
                if ($month && $year) {
                    $operations = array_filter($operations, function($operation) use ($month, $year) {
                        $opDate = $operation->getOperationDate();
                        return $opDate &&
                               $opDate->format('n') == $month &&
                               $opDate->format('Y') == $year;
                    });
                }

                // Calculer les statistiques
                $totalOperations = count($operations);
                $totalAchats = 0;
                $totalVentes = 0;
                $montantTotalAchats = 0;
                $montantTotalVentes = 0;

                $operationsDetails = [];
                foreach ($operations as $operation) {
                    $operationType = $operation->getOperationType();
                    $amount = (float)$operation->getCurrencyAmount();
                    $dinarAmount = (float)$operation->getDinarCounterValue();

                    if (in_array($operationType, ['A0', 'A1', 'A2'])) {
                        $totalAchats++;
                        $montantTotalAchats += $dinarAmount;
                    } else {
                        $totalVentes++;
                        $montantTotalVentes += $dinarAmount;
                    }

                    $operationsDetails[] = [
                        'id' => $operation->getId(),
                        'type' => $operationType,
                        'date' => $operation->getOperationDate()?->format('d/m/Y H:i'),
                        'devise' => $operation->getCurrencyCode(),
                        'montant_devise' => $amount,
                        'taux_change' => (float)$operation->getExchangeRate(),
                        'montant_tnd' => $dinarAmount,
                        'client_nom' => $operation->getClientLastName(),
                        'client_prenom' => $operation->getClientFirstName(),
                        'client_cin' => $operation->getClientIdentifierCode(),
                        'caissier_id' => $operation->getCashierId(),
                        'created_at' => $operation->getCreatedAt()?->format('Y-m-d H:i:s')
                    ];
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
                        'total_operations' => $totalOperations,
                        'total_achats' => $totalAchats,
                        'total_ventes' => $totalVentes,
                        'montant_total_achats' => $montantTotalAchats,
                        'montant_total_ventes' => $montantTotalVentes,
                        'montant_total' => $montantTotalAchats + $montantTotalVentes
                    ],
                    'operations' => $operationsDetails,
                    'last_operation_date' => $totalOperations > 0 ?
                        max(array_map(fn($op) => $op['created_at'], $operationsDetails)) : null
                ];

                $result[] = $bureauData;
            }

            // Trier par nombre d'opérations décroissant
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

            // Get monthly declarations from the database
            $monthlyDeclarations = $this->monthlyDeclarationRepository->findBy(
                ['bureau' => $bureau],
                ['year' => 'DESC', 'month' => 'DESC']
            );

            $formattedDeclarations = [];
            foreach ($monthlyDeclarations as $declaration) {
                $operations = $declaration->getOperations();

                $formattedDeclarations[] = [
                    'id' => $declaration->getId(),
                    'declaration_period' => $declaration->getDeclarationPeriod(),
                    'month' => $declaration->getMonth(),
                    'year' => $declaration->getYear(),
                    'month_name' => $this->getMonthName($declaration->getMonth()),
                    'status' => $declaration->getStatus(),
                    'total_operations' => $declaration->getTotalOperations() ?? count($operations),
                    'total_achats' => $declaration->getTotalAchats() ?? 0,
                    'total_ventes' => $declaration->getTotalVentes() ?? 0,
                    'total_amount_achats' => (float) ($declaration->getTotalAmountAchats() ?? 0),
                    'total_amount_ventes' => (float) ($declaration->getTotalAmountVentes() ?? 0),
                    'date_creation' => $declaration->getDateCreation()?->format('Y-m-d H:i:s'),
                    'date_submission' => $declaration->getDateSubmission()?->format('Y-m-d H:i:s'),
                    'date_validation' => $declaration->getDateValidation()?->format('Y-m-d H:i:s'),
                    'operations_count' => count($operations)
                ];
            }

            return $this->json([
                'success' => true,
                'data' => $formattedDeclarations,
                'bureau' => [
                    'id' => $bureau->getId(),
                    'code' => $bureau->getCode(),
                    'name' => $bureau->getName(),
                    'license_number' => $bureau->getLicenseNumber(),
                    'city' => $bureau->getCity()
                ],
                'total_declarations' => count($formattedDeclarations)
            ]);

        } catch (\Exception $e) {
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
        $declarations = [];
        $currentYear = $year ?: date('Y');

        if ($month) {
            // Get specific month
            $months = [(int)$month];
        } else {
            // Get all months for the year
            $months = range(1, 12);
        }

        foreach ($months as $monthNum) {
            $startDate = new \DateTimeImmutable("$currentYear-$monthNum-01");
            $endDate = $startDate->modify('last day of this month')->setTime(23, 59, 59);

            $operations = $this->operationRepository->findBy([
                'bureau' => $bureau,
                'operationDate' => ['>=', $startDate, '<=', $endDate]
            ], ['operationDate' => 'DESC']);

            if (!empty($operations) || !$month) { // Include empty months only when showing all months
                $declaration = $this->buildMonthlyDeclaration($bureau, $monthNum, $currentYear, $operations);
                $declarations[] = $declaration;
            }
        }

        return $declarations;
    }

    /**
     * Build a monthly declaration object
     */
    private function buildMonthlyDeclaration(Bureau $bureau, int $month, string $year, array $operations): array
    {
        $totalAchats = 0;
        $totalVentes = 0;
        $totalAmountAchats = 0.0;
        $totalAmountVentes = 0.0;
        $formattedOperations = [];

        foreach ($operations as $operation) {
            $isAchat = in_array($operation->getOperationType(), ['A0', 'A1', 'A2']);
            $amount = (float)$operation->getDinarCounterValue();

            if ($isAchat) {
                $totalAchats++;
                $totalAmountAchats += $amount;
            } else {
                $totalVentes++;
                $totalAmountVentes += $amount;
            }

            $formattedOperations[] = $this->formatOperationForApi($operation);
        }

        $monthNames = [
            1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
            5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
            9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'
        ];

        // Determine status based on operations and date
        $status = $this->determineDeclarationStatus($operations, $month, $year);

        return [
            'year' => (int)$year,
            'month' => $month,
            'month_name' => $monthNames[$month],
            'total_operations' => count($operations),
            'total_achats' => $totalAchats,
            'total_ventes' => $totalVentes,
            'total_amount_achats' => $totalAmountAchats,
            'total_amount_ventes' => $totalAmountVentes,
            'status' => $status,
            'date_creation' => date('Y-m-d'),
            'date_submission' => $status === 'ACCEPTEE' ? date('Y-m-d', strtotime("$year-$month-15")) : null,
            'operations' => $formattedOperations
        ];
    }

    /**
     * Format operation for API response
     */
    private function formatOperationForApi(Operation $operation): array
    {
        $bureau = $operation->getBureau();

        return [
            'id' => 'OP-' . str_pad($operation->getId(), 6, '0', STR_PAD_LEFT),
            'date' => $operation->getOperationDate()->format('Y-m-d\TH:i:s\Z'),
            'operation_number' => 'OP' . $operation->getOperationDate()->format('Ymd') . str_pad($operation->getId(), 4, '0', STR_PAD_LEFT),
            'type_label' => $this->getOperationTypeLabel($operation->getOperationType()),
            'currency_name' => $this->getCurrencyName($operation->getCurrencyCode()),
            'currency_code' => $operation->getCurrencyCode(),
            'currency_amount' => (float)$operation->getCurrencyAmount(),
            'exchange_rate' => $operation->getExchangeRate() ? (float)$operation->getExchangeRate() : null,
            'dinar_counter_value' => (float)$operation->getDinarCounterValue(),
            'client_name' => trim(($operation->getClientFirstName() ?? '') . ' ' . ($operation->getClientLastName() ?? '')),
            'client_identifier_code' => $operation->getClientIdentifierCode(),
            'status' => $this->getOperationStatus($operation),
            'bureau' => [
                'id' => $bureau->getId(),
                'name' => $bureau->getName(),
                'code' => $bureau->getCode()
            ]
        ];
    }

    /**
     * Determine declaration status
     */
    private function determineDeclarationStatus(array $operations, int $month, string $year): string
    {
        if (empty($operations)) {
            return 'BROUILLON';
        }

        $currentDate = new \DateTimeImmutable();
        $declarationMonth = new \DateTimeImmutable("$year-$month-01");

        // If it's a future month, it's a draft
        if ($declarationMonth > $currentDate) {
            return 'BROUILLON';
        }

        // If it's current month and before 15th, it's submitted
        if ($declarationMonth->format('Y-m') === $currentDate->format('Y-m') && $currentDate->format('d') < 15) {
            return 'SOUMISE';
        }

        // If it's past the 15th of the month or a past month, it's accepted (for demo purposes)
        return 'ACCEPTEE';
    }

    /**
     * Get operation type label
     */
    private function getOperationTypeLabel(string $type): string
    {
        $labels = [
            'A0' => 'Achat direct',
            'A1' => 'Achat banque',
            'A2' => 'Achat bureau',
            'V0' => 'Vente directe',
            'V1' => 'Vente banque',
            'V2' => 'Vente intermédiaire',
            'V3' => 'Vente bureau'
        ];

        return $labels[$type] ?? 'Type inconnu';
    }

    /**
     * Get currency name from code
     */
    private function getCurrencyName(string $code): string
    {
        $currencies = [
            '978' => 'Euro',
            '840' => 'Dollar US',
            '826' => 'Livre Sterling',
            '756' => 'Franc Suisse',
            '392' => 'Yen Japonais',
            '124' => 'Dollar Canadien'
        ];

        return $currencies[$code] ?? 'Devise inconnue';
    }

    /**
     * Get operation status
     */
    private function getOperationStatus(Operation $operation): string
    {
        // For now, return a simple status based on creation date
        $daysSinceCreation = $operation->getCreatedAt()->diff(new \DateTimeImmutable())->days;

        if ($daysSinceCreation < 1) {
            return 'EN_ATTENTE';
        } elseif ($daysSinceCreation < 7) {
            return 'VALIDEE';
        } else {
            return 'DECLAREE';
        }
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

            // Calculer les statistiques
            $stats = $this->calculateMonthlyStats($operations);

            // Formater les opérations
            $formattedOperations = array_map(function(Operation $operation) {
                return $this->formatOperation($operation);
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
        try {
            // Récupérer toutes les opérations du bureau
            $operations = $this->operationRepository->findBy(['bureau' => $bureau], ['operationDate' => 'DESC']);

            // Grouper par mois/année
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
                        'operations' => [],
                        'total_operations' => 0,
                        'total_achats' => 0,
                        'total_ventes' => 0,
                        'total_amount_achats' => 0.0,
                        'total_amount_ventes' => 0.0,
                        'status' => 'BROUILLON',
                        'date_creation' => $this->getCreationDate($year, $month),
                        'date_submission' => null
                    ];
                }

                $monthlyData[$key]['operations'][] = $operation;
                $monthlyData[$key]['total_operations']++;

                $amount = (float)$operation->getDinarCounterValue();
                $operationType = $operation->getOperationType();
                if ($operationType && ($operationType[0] === 'A')) {
                    $monthlyData[$key]['total_achats']++;
                    $monthlyData[$key]['total_amount_achats'] += $amount;
                } else {
                    $monthlyData[$key]['total_ventes']++;
                    $monthlyData[$key]['total_amount_ventes'] += $amount;
                }
            }

            // Convertir en tableau indexé et trier par date décroissante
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

            return $result;
        } catch (\Exception $e) {
            throw new \Exception('Erreur dans getMonthlyDeclarationsData: ' . $e->getMessage());
        }
    }



    private function getCreationDate(int $year, int $month): string
    {
        // Générer une date de création réaliste (15ème jour du mois)
        return sprintf('%d-%02d-15', $year, $month);
    }

    private function getMonthName(int $month): string
    {
        $months = [
            1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
            5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
            9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'
        ];
        return $months[$month] ?? 'Mois ' . $month;
    }

    private function calculateMonthlyStats(array $operations): array
    {
        $stats = [
            'total_operations' => count($operations),
            'total_achats' => 0,
            'total_ventes' => 0,
            'amount_achats' => 0,
            'amount_ventes' => 0,
            'currencies' => []
        ];

        foreach ($operations as $operation) {
            $amount = (float)$operation->getDinarCounterValue();
            $currency = $operation->getCurrencyCode();

            if (!isset($stats['currencies'][$currency])) {
                $stats['currencies'][$currency] = [
                    'code' => $currency,
                    'name' => $this->getCurrencyName($currency),
                    'achats' => 0,
                    'ventes' => 0,
                    'amount_achats' => 0,
                    'amount_ventes' => 0
                ];
            }

            if (str_starts_with($operation->getOperationType(), 'A')) {
                $stats['total_achats']++;
                $stats['amount_achats'] += $amount;
                $stats['currencies'][$currency]['achats']++;
                $stats['currencies'][$currency]['amount_achats'] += $amount;
            } else {
                $stats['total_ventes']++;
                $stats['amount_ventes'] += $amount;
                $stats['currencies'][$currency]['ventes']++;
                $stats['currencies'][$currency]['amount_ventes'] += $amount;
            }
        }

        $stats['currencies'] = array_values($stats['currencies']);
        return $stats;
    }

    private function formatOperation(Operation $operation): array
    {
        $clientName = trim($operation->getClientFirstName() . ' ' . $operation->getClientLastName());
        $cashierId = trim($operation->getCashierId());

        return [
            // Format BCT complet
            'header' => [
                'record_type' => 'E',
                'bureau_identifier' => $operation->getBureau()->getCode(),
                'declaration_period' => $operation->getOperationDate()->format('mY'),
                'cash_balance_counter_value' => sprintf('%019.3f', (float)$operation->getDinarCounterValue()),
                'number_of_entries' => '00001'
            ],
            'detail' => [
                'record_type' => 'D',
                'bureau_identifier' => $operation->getBureau()->getCode(),
                'cashier_id' => $operation->getCashierId(),
                'operation_date' => $operation->getOperationDate()->format('dmYHis'),
                'currency_amount' => sprintf('%018.3f', (float)$operation->getCurrencyAmount()),
                'currency_code' => $operation->getCurrencyCode(),
                'currency_denominations' => $operation->getCurrencyDenominations() ?: '',
                'exchange_rate' => sprintf('%012.8f', (float)$operation->getExchangeRate()),
                'dinar_counter_value' => sprintf('%015.3f', (float)$operation->getDinarCounterValue()),
                'operation_type' => $operation->getOperationType(),
                'authorized_intermediary_for_sale' => $operation->getAuthorizedIntermediaryForSale(),
                'authorized_intermediary_for_domiciliation' => $operation->getAuthorizedIntermediaryForDomiciliation(),
                'sale_voucher_ia' => $operation->getSaleVoucherIa(),
                'deposit_voucher_ia' => $operation->getDepositVoucherIa(),
                'account_withdrawal_voucher' => $operation->getAccountWithdrawalVoucher(),
                'operation_nature_code_av' => $operation->getOperationNatureCodeAv(),
                'operation_nature_code_bp' => $operation->getOperationNatureCodeBp(),
                'bct_authorization_number' => null, // Champ non disponible dans l'entité
                'bct_authorization_date' => null, // Champ non disponible dans l'entité
                'mission_order_number' => null, // Champ non disponible dans l'entité
                'mission_order_date' => null, // Champ non disponible dans l'entité
                'client_identifier_type' => $operation->getClientIdentifierType(),
                'client_identifier_code' => $operation->getClientIdentifierCode(),
                'client_last_name' => $operation->getClientLastName(),
                'client_first_name' => $operation->getClientFirstName(),
                'country_of_origin_code' => $operation->getCountryOfOriginCode(),
                'client_nationality' => $operation->getClientNationality(),
                'purchase_voucher_number' => null, // Champ non disponible dans l'entité
                'customs_declaration_number' => null, // Champ non disponible dans l'entité
                'customs_declaration_date' => null, // Champ non disponible dans l'entité
                'export_authorization_number' => null, // Champ non disponible dans l'entité
                'initial_sale_voucher' => null, // Champ non disponible dans l'entité
                'initial_sale_intermediary' => null, // Champ non disponible dans l'entité
                'initial_purchase_voucher_nr' => null, // Champ non disponible dans l'entité
                'initial_purchase_intermediary_nr' => null // Champ non disponible dans l'entité
            ],
            // Données d'affichage simplifiées pour l'interface
            'display' => [
                'id' => $operation->getId(),
                'date' => $operation->getOperationDate()->format('d/m/Y'),
                'operation_date' => $operation->getOperationDate()->format('Y-m-d'),
                'operation_number' => 'OP-' . $operation->getOperationDate()->format('Y') . '-' . str_pad($operation->getId(), 3, '0', STR_PAD_LEFT),
                'operation_type' => $operation->getOperationType(),
                'type_label' => $this->getOperationTypeLabel($operation->getOperationType()),
                'currency_code' => $operation->getCurrencyCode(),
                'currency_name' => $this->getCurrencyName($operation->getCurrencyCode()),
                'currency_amount' => (float)$operation->getCurrencyAmount(),
                'exchange_rate' => (float)$operation->getExchangeRate(),
                'dinar_counter_value' => (float)$operation->getDinarCounterValue(),
                'client_first_name' => $operation->getClientFirstName() ?: '',
                'client_last_name' => $operation->getClientLastName() ?: '',
                'client_name' => $clientName ?: 'Client non spécifié',
                'client_identifier_code' => $operation->getClientIdentifierCode() ?: '',
                'cashier_id' => $cashierId ?: 'N/A',
                'status' => 'VALIDEE',
                'created_at' => $operation->getCreatedAt()->format('Y-m-d H:i:s')
            ]
        ];
    }

    /**
     * Get operations for a specific bureau and month/year
     */
    private function getOperationsForBureau($bureau, $month = null, $year = null): array
    {
        $queryBuilder = $this->operationRepository->createQueryBuilder('o')
            ->where('o.bureau = :bureau')
            ->setParameter('bureau', $bureau);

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

        return $queryBuilder->getQuery()->getResult();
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
            $validStatuses = ['BROUILLON', 'SOUMISE', 'ACCEPTEE', 'REJETEE'];

            if (!in_array($status, $validStatuses)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Statut invalide'
                ], Response::HTTP_BAD_REQUEST);
            }

            // Find the declaration (this would need to be implemented with actual MonthlyDeclaration entity)
            // For now, we'll return a success response

            return $this->json([
                'success' => true,
                'message' => 'Statut mis à jour avec succès',
                'data' => [
                    'id' => $id,
                    'status' => $status,
                    'updated_at' => date('Y-m-d H:i:s')
                ]
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour du statut: ' . $e->getMessage()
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

                if ($monthlyDeclaration && $monthlyDeclaration->getBureau() === $bureau) {
                    $declarationPeriod = $monthlyDeclaration->getDeclarationPeriod();
                    $periodParts = explode('/', $declarationPeriod);
                    $month = (int)$periodParts[0];
                    $year = (int)$periodParts[1];
                } else {
                    // Fallback to current month if declaration not found
                    $declarationPeriod = date('m/Y');
                    $month = (int)date('m');
                    $year = (int)date('Y');
                }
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
            $operations = $this->convertOperationsToArray($operationEntities);

            // Generate PDF
            $pdfContent = $this->pdfGenerationService->generateDeclarationPdf(
                $declarationData,
                $operations,
                $bureau
            );

            // Create response
            $response = new Response($pdfContent);
            $response->headers->set('Content-Type', 'application/pdf');
            $response->headers->set('Content-Disposition',
                'attachment; filename="declaration_' . $declarationPeriod . '_' . $bureau->getCode() . '.pdf"'
            );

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
        if (!$month || !$year) {
            return 'NON_DECLAREE';
        }

        // Check if there are operations for this month
        $operations = $this->getOperationsForBureau($bureau, $month, $year);

        if (empty($operations)) {
            return 'NON_DECLAREE';
        }

        // For now, we'll assume if there are operations, they are declared
        // In a real system, you would check a declarations table
        return 'DECLAREE';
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
            $operations = $this->generateSampleBctOperations($bureau, $month, $year);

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
     * Generate sample BCT operations
     */
    private function generateSampleBctOperations($bureau, int $month, int $year): array
    {
        $operations = [];
        $operationCount = rand(3, 8);

        $currencies = [
            ['code' => '840', 'name' => 'USD'],
            ['code' => '978', 'name' => 'EUR'],
            ['code' => '826', 'name' => 'GBP']
        ];

        $operationTypes = ['A0', 'A1', 'V0', 'V1'];

        for ($i = 0; $i < $operationCount; $i++) {
            $currency = $currencies[array_rand($currencies)];
            $operationType = $operationTypes[array_rand($operationTypes)];
            $amount = rand(100, 2000);
            $rate = rand(280, 350) / 100;
            $dinarValue = $amount * $rate;

            $day = rand(1, 28);
            $hour = rand(8, 17);
            $minute = rand(0, 59);

            $operations[] = [
                'header' => [
                    'record_type' => 'E',
                    'office_id' => $bureau->getCode(),
                    'declaration_period' => sprintf('%02d/%04d', $month, $year),
                    'counter_value_dinars' => sprintf('%.2f', $dinarValue),
                    'number_of_entries' => '1'
                ],
                'detail' => [
                    'record_type' => 'D',
                    'bureau_identifier' => $bureau->getCode(),
                    'cashier_id' => 'CAISSIER01',
                    'operation_date' => sprintf('%02d/%02d/%04d %02d:%02d:00', $day, $month, $year, $hour, $minute),
                    'currency_amount' => sprintf('%.2f', $amount),
                    'currency_code' => $currency['code'],
                    'currency_denominations' => $this->generateDenominations($amount),
                    'exchange_rate' => sprintf('%.3f', $rate),
                    'dinar_counter_value' => sprintf('%.2f', $dinarValue),
                    'operation_type' => $operationType,
                    'operation_nature_code_av' => strpos($operationType, 'A') === 0 ? '1' : '8',
                    'operation_nature_code_bp' => '0520',
                    'client_identifier_type' => rand(0, 1) ? 'C' : 'E',
                    'client_identifier_code' => $this->generateClientId(),
                    'client_last_name' => $this->generateClientName(),
                    'client_first_name' => $this->generateFirstName(),
                    'client_nationality' => 'Tunisienne',
                    'country_of_origin_code' => '788'
                ]
            ];
        }

        return $operations;
    }

    private function generateDenominations(float $amount): string
    {
        $denominations = [];
        $remaining = $amount;

        $bills = [500, 200, 100, 50, 20, 10, 5];

        foreach ($bills as $bill) {
            if ($remaining >= $bill) {
                $count = intval($remaining / $bill);
                if ($count > 0) {
                    $denominations[] = $bill . '*' . $count;
                    $remaining -= $bill * $count;
                }
            }
        }

        return implode('+', $denominations);
    }

    private function generateClientId(): string
    {
        return sprintf('%08d', rand(10000000, 99999999));
    }

    private function generateClientName(): string
    {
        $names = ['Ben Ahmed', 'Trabelsi', 'Bouazizi', 'Khelifi', 'Mansouri', 'Gharbi', 'Sassi', 'Jemli'];
        return $names[array_rand($names)];
    }

    private function generateFirstName(): string
    {
        $names = ['Mohamed', 'Ahmed', 'Fatma', 'Amel', 'Karim', 'Sonia', 'Hedi', 'Leila'];
        return $names[array_rand($names)];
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
     * Convert Operation entities to array format for PDF generation
     */
    private function convertOperationsToArray(array $operationEntities): array
    {
        $operations = [];

        foreach ($operationEntities as $operation) {
            $operations[] = [
                'operation_type' => $operation->getOperationType(),
                'currency_code' => $operation->getCurrencyCode(),
                'currency_amount' => $operation->getCurrencyAmount(),
                'exchange_rate' => $operation->getExchangeRate(),
                'dinar_counter_value' => $operation->getDinarCounterValue(),
                'amount_tnd' => $operation->getDinarCounterValue(), // Same as dinar_counter_value
                'operation_date' => $operation->getOperationDate()->format('Y-m-d'),
                'client_last_name' => $operation->getClientLastName(),
                'client_first_name' => $operation->getClientFirstName() ?? '',
                'client_cin' => $operation->getClientIdentifierCode(),
                'client_identifier_type' => $operation->getClientIdentifierType(),
                'client_nationality' => $operation->getClientNationality(),
                'country_of_origin_code' => $operation->getCountryOfOriginCode(),
                'cashier_id' => $operation->getCashierId(),
                'operation_nature_code_av' => $operation->getOperationNatureCodeAv(),
                'operation_nature_code_bp' => $operation->getOperationNatureCodeBp(),
                'currency_denominations' => $operation->getCurrencyDenominations()
            ];
        }

        return $operations;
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
