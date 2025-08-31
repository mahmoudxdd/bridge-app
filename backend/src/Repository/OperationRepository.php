<?php

namespace App\Repository;

use App\Entity\Operation;
use App\Entity\Bureau;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Operation>
 */
class OperationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Operation::class);
    }

    /**
     * Trouve toutes les opérations d'un bureau
     */
    public function findByBureau(Bureau $bureau): array
    {
        return $this->createQueryBuilder('o')
            ->where('o.bureau = :bureau')
            ->setParameter('bureau', $bureau)
            ->orderBy('o.operationDate', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les opérations par bureau et mois
     */
    public function findByBureauAndMonth(Bureau $bureau, int $year, int $month): array
    {
        $startDate = new \DateTime(sprintf('%d-%02d-01', $year, $month));
        $endDate = clone $startDate;
        $endDate->modify('last day of this month')->setTime(23, 59, 59);

        return $this->createQueryBuilder('o')
            ->andWhere('o.bureau = :bureau')
            ->andWhere('o.operationDate >= :startDate')
            ->andWhere('o.operationDate <= :endDate')
            ->setParameter('bureau', $bureau)
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->orderBy('o.operationDate', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les opérations groupées par mois pour un bureau
     */
    public function findMonthlyGroupedByBureau(Bureau $bureau, int $year = null): array
    {
        $qb = $this->createQueryBuilder('o')
            ->select('YEAR(o.operationDate) as year, MONTH(o.operationDate) as month, COUNT(o.id) as total_operations')
            ->addSelect('SUM(CASE WHEN o.operationType LIKE \'A%\' THEN CAST(o.dinarCounterValue AS DECIMAL(15,3)) ELSE 0 END) as total_achats')
            ->addSelect('SUM(CASE WHEN o.operationType LIKE \'V%\' THEN CAST(o.dinarCounterValue AS DECIMAL(15,3)) ELSE 0 END) as total_ventes')
            ->addSelect('COUNT(CASE WHEN o.operationType LIKE \'A%\' THEN 1 END) as count_achats')
            ->addSelect('COUNT(CASE WHEN o.operationType LIKE \'V%\' THEN 1 END) as count_ventes')
            ->andWhere('o.bureau = :bureau')
            ->setParameter('bureau', $bureau)
            ->groupBy('year, month')
            ->orderBy('year', 'DESC')
            ->addOrderBy('month', 'DESC');

        if ($year) {
            $qb->andWhere('YEAR(o.operationDate) = :year')
               ->setParameter('year', $year);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Calcule le solde de caisse pour un bureau à une date donnée
     */
    public function calculateCashBalance(Bureau $bureau, \DateTime $endDate): float
    {
        $result = $this->createQueryBuilder('o')
            ->select('SUM(CASE WHEN o.operationType LIKE \'A%\' THEN -CAST(o.dinarCounterValue AS DECIMAL(15,3)) ELSE CAST(o.dinarCounterValue AS DECIMAL(15,3)) END) as balance')
            ->andWhere('o.bureau = :bureau')
            ->andWhere('o.operationDate <= :endDate')
            ->setParameter('bureau', $bureau)
            ->setParameter('endDate', $endDate)
            ->getQuery()
            ->getSingleScalarResult();

        return (float)($result ?? 0);
    }

    /**
     * Récupère les statistiques pour un mois donné
     */
    public function getMonthlyStats(Bureau $bureau, int $year, int $month): array
    {
        $operations = $this->findByBureauAndMonth($bureau, $year, $month);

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
}
