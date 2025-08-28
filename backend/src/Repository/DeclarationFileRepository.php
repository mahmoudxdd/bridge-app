<?php

namespace App\Repository;

use App\Entity\DeclarationFile;
use App\Entity\Bureau;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DeclarationFile>
 */
class DeclarationFileRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DeclarationFile::class);
    }

    public function save(DeclarationFile $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(DeclarationFile $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Trouve les fichiers par bureau
     */
    public function findByBureau(Bureau $bureau, int $limit = 50): array
    {
        return $this->createQueryBuilder('df')
            ->andWhere('df.bureau = :bureau')
            ->setParameter('bureau', $bureau)
            ->orderBy('df.uploadedAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les fichiers par utilisateur
     */
    public function findByUser(User $user, int $limit = 50): array
    {
        return $this->createQueryBuilder('df')
            ->andWhere('df.uploadedBy = :user')
            ->setParameter('user', $user)
            ->orderBy('df.uploadedAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les fichiers par statut de validation
     */
    public function findByValidationStatus(string $status, int $limit = 50): array
    {
        return $this->createQueryBuilder('df')
            ->andWhere('df.validationStatus = :status')
            ->setParameter('status', $status)
            ->orderBy('df.uploadedAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les fichiers par période de déclaration
     */
    public function findByDeclarationPeriod(string $period, Bureau $bureau = null): array
    {
        $qb = $this->createQueryBuilder('df')
            ->andWhere('df.declarationPeriod = :period')
            ->setParameter('period', $period);

        if ($bureau) {
            $qb->andWhere('df.bureau = :bureau')
               ->setParameter('bureau', $bureau);
        }

        return $qb->orderBy('df.uploadedAt', 'DESC')
                  ->getQuery()
                  ->getResult();
    }

    /**
     * Trouve les fichiers valides par bureau et période
     */
    public function findValidFilesByBureauAndPeriod(Bureau $bureau, string $period): array
    {
        return $this->createQueryBuilder('df')
            ->andWhere('df.bureau = :bureau')
            ->andWhere('df.declarationPeriod = :period')
            ->andWhere('df.validationStatus = :status')
            ->setParameter('bureau', $bureau)
            ->setParameter('period', $period)
            ->setParameter('status', 'VALID')
            ->orderBy('df.uploadedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Compte les fichiers par statut pour un bureau
     */
    public function countByStatusForBureau(Bureau $bureau): array
    {
        $result = $this->createQueryBuilder('df')
            ->select('df.validationStatus, COUNT(df.id) as count')
            ->andWhere('df.bureau = :bureau')
            ->setParameter('bureau', $bureau)
            ->groupBy('df.validationStatus')
            ->getQuery()
            ->getResult();

        $counts = [
            'PENDING' => 0,
            'VALID' => 0,
            'INVALID' => 0,
            'ERROR' => 0
        ];

        foreach ($result as $row) {
            $counts[$row['validationStatus']] = (int) $row['count'];
        }

        return $counts;
    }

    /**
     * Trouve les fichiers récents avec erreurs
     */
    public function findRecentFilesWithErrors(int $days = 7, int $limit = 20): array
    {
        $date = new \DateTimeImmutable("-{$days} days");

        return $this->createQueryBuilder('df')
            ->andWhere('df.validationStatus IN (:statuses)')
            ->andWhere('df.uploadedAt >= :date')
            ->setParameter('statuses', ['INVALID', 'ERROR'])
            ->setParameter('date', $date)
            ->orderBy('df.uploadedAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Statistiques des fichiers par type
     */
    public function getFileTypeStatistics(Bureau $bureau = null): array
    {
        $qb = $this->createQueryBuilder('df')
            ->select('df.fileType, COUNT(df.id) as count, AVG(df.fileSize) as avgSize')
            ->groupBy('df.fileType');

        if ($bureau) {
            $qb->andWhere('df.bureau = :bureau')
               ->setParameter('bureau', $bureau);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Trouve les doublons potentiels (même bureau, même période, même nom de fichier)
     */
    public function findPotentialDuplicates(DeclarationFile $file): array
    {
        return $this->createQueryBuilder('df')
            ->andWhere('df.bureau = :bureau')
            ->andWhere('df.declarationPeriod = :period')
            ->andWhere('df.filename = :filename')
            ->andWhere('df.id != :id')
            ->setParameter('bureau', $file->getBureau())
            ->setParameter('period', $file->getDeclarationPeriod())
            ->setParameter('filename', $file->getFilename())
            ->setParameter('id', $file->getId() ?? 0)
            ->getQuery()
            ->getResult();
    }
}
