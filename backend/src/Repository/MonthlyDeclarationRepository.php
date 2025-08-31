<?php

namespace App\Repository;

use App\Entity\MonthlyDeclaration;
use App\Entity\Bureau;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\QueryBuilder;

/**
 * @extends ServiceEntityRepository<MonthlyDeclaration>
 */
class MonthlyDeclarationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MonthlyDeclaration::class);
    }

    /**
     * Find all monthly declarations with operations
     */
    public function findAllWithOperations(): array
    {
        return $this->createQueryBuilder('md')
            ->leftJoin('md.operations', 'o')
            ->leftJoin('md.bureau', 'b')
            ->addSelect('o', 'b')
            ->orderBy('md.year', 'DESC')
            ->addOrderBy('md.month', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find monthly declarations by bureau
     */
    public function findByBureau(Bureau $bureau): array
    {
        return $this->createQueryBuilder('md')
            ->leftJoin('md.operations', 'o')
            ->addSelect('o')
            ->where('md.bureau = :bureau')
            ->setParameter('bureau', $bureau)
            ->orderBy('md.year', 'DESC')
            ->addOrderBy('md.month', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find monthly declaration by bureau and period
     */
    public function findByBureauAndPeriod(Bureau $bureau, int $year, int $month): ?MonthlyDeclaration
    {
        return $this->createQueryBuilder('md')
            ->leftJoin('md.operations', 'o')
            ->addSelect('o')
            ->where('md.bureau = :bureau')
            ->andWhere('md.year = :year')
            ->andWhere('md.month = :month')
            ->setParameter('bureau', $bureau)
            ->setParameter('year', $year)
            ->setParameter('month', $month)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Find monthly declaration by declaration period string
     */
    public function findByDeclarationPeriod(string $declarationPeriod): array
    {
        return $this->createQueryBuilder('md')
            ->leftJoin('md.operations', 'o')
            ->leftJoin('md.bureau', 'b')
            ->addSelect('o', 'b')
            ->where('md.declarationPeriod = :period')
            ->setParameter('period', $declarationPeriod)
            ->orderBy('b.nom', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find declarations with filtering options
     */
    public function findWithFilters(array $filters = []): array
    {
        $qb = $this->createQueryBuilder('md')
            ->leftJoin('md.operations', 'o')
            ->leftJoin('md.bureau', 'b')
            ->addSelect('o', 'b');

        if (!empty($filters['bureau_id'])) {
            $qb->andWhere('md.bureau = :bureau_id')
               ->setParameter('bureau_id', $filters['bureau_id']);
        }

        if (!empty($filters['year'])) {
            $qb->andWhere('md.year = :year')
               ->setParameter('year', $filters['year']);
        }

        if (!empty($filters['month'])) {
            $qb->andWhere('md.month = :month')
               ->setParameter('month', $filters['month']);
        }

        if (!empty($filters['status'])) {
            $qb->andWhere('md.status = :status')
               ->setParameter('status', $filters['status']);
        }

        if (!empty($filters['declaration_period'])) {
            $qb->andWhere('md.declarationPeriod = :declaration_period')
               ->setParameter('declaration_period', $filters['declaration_period']);
        }

        if (!empty($filters['operation_type'])) {
            $qb->andWhere('o.operationType = :operation_type')
               ->setParameter('operation_type', $filters['operation_type']);
        }

        if (!empty($filters['date_from'])) {
            $qb->andWhere('md.dateCreation >= :date_from')
               ->setParameter('date_from', new \DateTimeImmutable($filters['date_from']));
        }

        if (!empty($filters['date_to'])) {
            $qb->andWhere('md.dateCreation <= :date_to')
               ->setParameter('date_to', new \DateTimeImmutable($filters['date_to']));
        }

        return $qb->orderBy('md.year', 'DESC')
                  ->addOrderBy('md.month', 'DESC')
                  ->addOrderBy('b.name', 'ASC')
                  ->getQuery()
                  ->getResult();
    }

    /**
     * Get statistics for monthly declarations
     */
    public function getStatistics(array $filters = []): array
    {
        $qb = $this->createQueryBuilder('md')
            ->select('
                COUNT(md.id) as total_declarations,
                SUM(md.totalOperations) as total_operations,
                SUM(md.totalAchats) as total_achats,
                SUM(md.totalVentes) as total_ventes,
                SUM(md.totalAmountAchats) as total_amount_achats,
                SUM(md.totalAmountVentes) as total_amount_ventes,
                SUM(CASE WHEN md.status = \'BROUILLON\' THEN 1 ELSE 0 END) as brouillon_count,
                SUM(CASE WHEN md.status = \'SOUMISE\' THEN 1 ELSE 0 END) as soumise_count,
                SUM(CASE WHEN md.status = \'VALIDEE\' THEN 1 ELSE 0 END) as validee_count,
                SUM(CASE WHEN md.status = \'REJETEE\' THEN 1 ELSE 0 END) as rejetee_count
            ');

        if (!empty($filters['bureau_id'])) {
            $qb->andWhere('md.bureau = :bureau_id')
               ->setParameter('bureau_id', $filters['bureau_id']);
        }

        if (!empty($filters['year'])) {
            $qb->andWhere('md.year = :year')
               ->setParameter('year', $filters['year']);
        }

        if (!empty($filters['month'])) {
            $qb->andWhere('md.month = :month')
               ->setParameter('month', $filters['month']);
        }

        $result = $qb->getQuery()->getSingleResult();

        return [
            'total_declarations' => (int) $result['total_declarations'],
            'total_operations' => (int) $result['total_operations'],
            'total_achats' => (int) $result['total_achats'],
            'total_ventes' => (int) $result['total_ventes'],
            'total_amount_achats' => (float) $result['total_amount_achats'],
            'total_amount_ventes' => (float) $result['total_amount_ventes'],
            'status_breakdown' => [
                'BROUILLON' => (int) $result['brouillon_count'],
                'SOUMISE' => (int) $result['soumise_count'],
                'VALIDEE' => (int) $result['validee_count'],
                'REJETEE' => (int) $result['rejetee_count']
            ]
        ];
    }

    /**
     * Find example declarations for API testing
     */
    public function findExampleDeclarations(): array
    {
        return $this->createQueryBuilder('md')
            ->leftJoin('md.operations', 'o')
            ->leftJoin('md.bureau', 'b')
            ->addSelect('o', 'b')
            ->where('md.bureauCode = :bureau_code')
            ->setParameter('bureau_code', '1234')
            ->orderBy('md.year', 'DESC')
            ->addOrderBy('md.month', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function save(MonthlyDeclaration $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(MonthlyDeclaration $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
