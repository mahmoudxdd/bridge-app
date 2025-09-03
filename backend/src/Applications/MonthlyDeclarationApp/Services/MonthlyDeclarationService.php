<?php

namespace App\Applications\MonthlyDeclarationApp\Services;

use App\Entity\Bureau;
use App\Entity\Operation;
use App\Repository\OperationRepository;
use App\Repository\MonthlyDeclarationRepository;
use Doctrine\ORM\EntityManagerInterface;

class MonthlyDeclarationService
{
    public function __construct(
        private OperationRepository $operationRepository,
        private MonthlyDeclarationRepository $monthlyDeclarationRepository,
        private EntityManagerInterface $entityManager
    ) {}

    /**
     * Get monthly declarations data for a bureau
     */
    public function getMonthlyDeclarationsData(Bureau $bureau): array
    {
        try {
            // Get all operations for the bureau
            $operations = $this->operationRepository->findBy(['bureau' => $bureau], ['operationDate' => 'DESC']);

            // Group by month/year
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

            // Convert to indexed array and sort by date descending
            $result = array_values($monthlyData);
            usort($result, function($a, $b) {
                return ($b['year'] * 100 + $b['month']) - ($a['year'] * 100 + $a['month']);
            });

            // Add submission dates based on status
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
            throw new \Exception('Error in getMonthlyDeclarationsData: ' . $e->getMessage());
        }
    }

    /**
     * Build a monthly declaration object
     */
    public function buildMonthlyDeclaration(Bureau $bureau, int $month, string $year, array $operations): array
    {
        $totalAchats = 0;
        $totalVentes = 0;
        $totalAmountAchats = 0.0;
        $totalAmountVentes = 0.0;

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
            'date_submission' => $status === 'ACCEPTEE' ? date('Y-m-d', strtotime("$year-$month-15")) : null
        ];
    }

    /**
     * Get operations for a specific bureau and month/year
     */
    public function getOperationsForBureau($bureau, $month = null, $year = null): array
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
     * Calculate monthly statistics
     */
    public function calculateMonthlyStats(array $operations): array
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

    /**
     * Get monthly declarations for a bureau with filtering
     */
    public function getMonthlyDeclarationsForBureau(Bureau $bureau, ?string $month = null, ?string $year = null): array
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
     * Get declaration status for a specific bureau and month/year
     */
    public function getDeclarationStatusForMonth($bureau, $month = null, $year = null): string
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
     * Get month name in French
     */
    public function getMonthName(int $month): string
    {
        $months = [
            1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
            5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
            9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'
        ];
        return $months[$month] ?? 'Mois ' . $month;
    }

    /**
     * Get creation date for a month/year
     */
    private function getCreationDate(int $year, int $month): string
    {
        // Generate a realistic creation date (15th day of the month)
        return sprintf('%d-%02d-15', $year, $month);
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
}
