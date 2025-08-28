<?php

namespace App\Controller;

use App\Entity\Operation;
use App\Entity\Bureau;
use App\Repository\OperationRepository;
use App\Repository\BureauRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/monthly-declarations', name: 'api_monthly_declarations_')]
class MonthlyDeclarationController extends AbstractController
{
    public function __construct(
        private OperationRepository $operationRepository,
        private BureauRepository $bureauRepository,
        private EntityManagerInterface $entityManager
    ) {}



    /**
     * Test endpoint simple pour diagnostiquer les problèmes
     */
    #[Route('/test/{bureauId}', name: 'test', methods: ['GET'])]
    public function testMonthlyDeclarations(int $bureauId): JsonResponse
    {
        try {
            $bureau = $this->bureauRepository->find($bureauId);
            if (!$bureau) {
                return $this->json([
                    'success' => false,
                    'message' => 'Bureau non trouvé'
                ], Response::HTTP_NOT_FOUND);
            }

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
                        'status' => $this->getRandomStatus(),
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
                if (in_array($item['status'], ['SOUMISE', 'VALIDEE', 'REJETEE'])) {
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
                        'status' => $this->getRandomStatus(),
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
                if (in_array($item['status'], ['SOUMISE', 'VALIDEE', 'REJETEE'])) {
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

    private function getRandomStatus(): string
    {
        $statuses = ['BROUILLON', 'SOUMISE', 'VALIDEE', 'REJETEE'];
        return $statuses[array_rand($statuses)];
    }

    private function getCreationDate(int $year, int $month): string
    {
        // Générer une date de création réaliste (15ème jour du mois)
        return sprintf('%d-%02d-15', $year, $month);
    }

    private function getCurrencyName(string $code): string
    {
        $currencies = [
            '840' => 'USD - Dollar Américain',
            '978' => 'EUR - Euro',
            '826' => 'GBP - Livre Sterling',
            '392' => 'JPY - Yen Japonais',
            '756' => 'CHF - Franc Suisse',
            '124' => 'CAD - Dollar Canadien',
            '036' => 'AUD - Dollar Australien'
        ];
        return $currencies[$code] ?? $code;
    }

    private function getOperationTypeLabel(string $type): string
    {
        $types = [
            'A0' => 'ACHAT DIRECT',
            'A1' => 'ACHAT AVEC INTERMEDIAIRE',
            'V0' => 'VENTE DIRECTE',
            'V1' => 'VENTE AVEC INTERMEDIAIRE'
        ];
        return $types[$type] ?? $type;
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





    private function getOperationStatus(Operation $operation): string
    {
        // Logique pour déterminer le statut de l'opération
        return 'VALIDEE';
    }
}
