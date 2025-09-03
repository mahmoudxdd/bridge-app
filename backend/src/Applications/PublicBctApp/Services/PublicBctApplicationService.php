<?php

namespace App\Applications\PublicBctApp\Services;

use App\Repository\MonthlyDeclarationRepository;
use App\Repository\OperationRepository;
use App\Repository\BureauRepository;
use App\Applications\MonthlyDeclarationApp\Services\MonthlyDeclarationService;
use Psr\Log\LoggerInterface;

class PublicBctApplicationService
{
    public function __construct(
        private readonly MonthlyDeclarationRepository $monthlyDeclarationRepository,
        private readonly OperationRepository $operationRepository,
        private readonly BureauRepository $bureauRepository,
        private readonly MonthlyDeclarationService $monthlyDeclarationService,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Récupère les exemples de déclarations mensuelles au format BCT hiérarchique
     */
    public function getExampleDeclarations(array $filters = []): array
    {
        try {
            $this->logger->info('Récupération des exemples de déclarations', [
                'filters' => $filters
            ]);

            // Construire les critères de recherche
            $criteria = $this->buildSearchCriteria($filters);

            // Récupérer les déclarations depuis la base de données
            $declarations = $this->monthlyDeclarationRepository->findByCriteria($criteria);

            // Convertir au format BCT hiérarchique
            $bctDeclarations = [];
            foreach ($declarations as $declaration) {
                $bctDeclaration = $this->monthlyDeclarationService->convertToBctFormat($declaration);
                if ($bctDeclaration) {
                    $bctDeclarations[] = $bctDeclaration;
                }
            }

            $this->logger->info('Exemples de déclarations récupérés', [
                'count' => count($bctDeclarations),
                'filters_applied' => $filters
            ]);

            return [
                'success' => true,
                'data' => $bctDeclarations,
                'total' => count($bctDeclarations),
                'filters_applied' => $filters
            ];

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la récupération des exemples', [
                'error' => $e->getMessage(),
                'filters' => $filters
            ]);

            return [
                'success' => false,
                'error' => 'Erreur lors de la récupération des exemples: ' . $e->getMessage(),
                'data' => []
            ];
        }
    }

    /**
     * Récupère les statistiques publiques des déclarations
     */
    public function getPublicStatistics(): array
    {
        try {
            // Statistiques générales
            $totalDeclarations = $this->monthlyDeclarationRepository->count([]);
            $totalBureaux = $this->bureauRepository->count([]);
            $totalOperations = $this->operationRepository->count([]);

            // Statistiques par période (derniers 12 mois)
            $monthlyStats = $this->getMonthlyStatistics();

            // Statistiques par type d'opération
            $operationTypeStats = $this->getOperationTypeStatistics();

            // Statistiques par devise
            $currencyStats = $this->getCurrencyStatistics();

            return [
                'success' => true,
                'data' => [
                    'overview' => [
                        'total_declarations' => $totalDeclarations,
                        'total_bureaux' => $totalBureaux,
                        'total_operations' => $totalOperations,
                        'last_updated' => (new \DateTime())->format('Y-m-d H:i:s')
                    ],
                    'monthly_statistics' => $monthlyStats,
                    'operation_type_statistics' => $operationTypeStats,
                    'currency_statistics' => $currencyStats
                ]
            ];

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la récupération des statistiques publiques', [
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'error' => 'Erreur lors de la récupération des statistiques'
            ];
        }
    }

    /**
     * Récupère les référentiels publics
     */
    public function getPublicReferentials(): array
    {
        try {
            return [
                'success' => true,
                'data' => [
                    'operation_types' => [
                        'ACHAT' => 'Achat de devises',
                        'VENTE' => 'Vente de devises',
                        'CHANGE' => 'Change de devises'
                    ],
                    'currency_codes' => [
                        'EUR' => 'Euro',
                        'USD' => 'Dollar américain',
                        'GBP' => 'Livre sterling',
                        'CHF' => 'Franc suisse',
                        'JPY' => 'Yen japonais',
                        'CAD' => 'Dollar canadien',
                        'AUD' => 'Dollar australien'
                    ],
                    'bureaux_codes' => $this->getBureauxCodes(),
                    'declaration_periods' => $this->getAvailableDeclarationPeriods()
                ]
            ];

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la récupération des référentiels publics', [
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'error' => 'Erreur lors de la récupération des référentiels'
            ];
        }
    }

    /**
     * Construit les critères de recherche à partir des filtres
     */
    private function buildSearchCriteria(array $filters): array
    {
        $criteria = [];

        if (!empty($filters['bureau_code'])) {
            $criteria['bureau_code'] = $filters['bureau_code'];
        }

        if (!empty($filters['declaration_period'])) {
            $criteria['declaration_period'] = $filters['declaration_period'];
        }

        if (!empty($filters['year'])) {
            $criteria['year'] = (int)$filters['year'];
        }

        if (!empty($filters['month'])) {
            $criteria['month'] = (int)$filters['month'];
        }

        if (!empty($filters['date_from'])) {
            $criteria['date_from'] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $criteria['date_to'] = $filters['date_to'];
        }

        return $criteria;
    }

    /**
     * Récupère les statistiques mensuelles
     */
    private function getMonthlyStatistics(): array
    {
        $stats = [];
        $currentDate = new \DateTime();
        
        for ($i = 11; $i >= 0; $i--) {
            $date = clone $currentDate;
            $date->modify("-{$i} months");
            
            $year = (int)$date->format('Y');
            $month = (int)$date->format('m');
            
            $declarationsCount = $this->monthlyDeclarationRepository->countByMonth($year, $month);
            $operationsCount = $this->operationRepository->countByMonth($year, $month);
            
            $stats[] = [
                'period' => $date->format('Y-m'),
                'year' => $year,
                'month' => $month,
                'declarations_count' => $declarationsCount,
                'operations_count' => $operationsCount
            ];
        }

        return $stats;
    }

    /**
     * Récupère les statistiques par type d'opération
     */
    private function getOperationTypeStatistics(): array
    {
        return $this->operationRepository->getOperationTypeStatistics();
    }

    /**
     * Récupère les statistiques par devise
     */
    private function getCurrencyStatistics(): array
    {
        return $this->operationRepository->getCurrencyStatistics();
    }

    /**
     * Récupère les codes des bureaux
     */
    private function getBureauxCodes(): array
    {
        $bureaux = $this->bureauRepository->findAll();
        $codes = [];
        
        foreach ($bureaux as $bureau) {
            $codes[$bureau->getCode()] = $bureau->getName();
        }

        return $codes;
    }

    /**
     * Récupère les périodes de déclaration disponibles
     */
    private function getAvailableDeclarationPeriods(): array
    {
        return $this->monthlyDeclarationRepository->getAvailableDeclarationPeriods();
    }
}
