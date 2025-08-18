<?php

namespace App\Repository;

use App\Entity\Bureau;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Bureau>
 */
class BureauRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Bureau::class);
    }

    public function findByCode(string $code): ?Bureau
    {
        return $this->findOneBy(['code' => strtoupper($code)]);
    }

    public function findByLicenseNumber(string $licenseNumber): ?Bureau
    {
        return $this->findOneBy(['licenseNumber' => $licenseNumber]);
    }

    public function findActiveBureaux(): array
    {
        return $this->createQueryBuilder('b')
            ->where('b.isActive = :active')
            ->setParameter('active', true)
            ->orderBy('b.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findByCity(string $city): array
    {
        return $this->createQueryBuilder('b')
            ->where('b.city = :city')
            ->andWhere('b.isActive = :active')
            ->setParameter('city', $city)
            ->setParameter('active', true)
            ->orderBy('b.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findExpiredLicenses(): array
    {
        $now = new \DateTimeImmutable();
        
        return $this->createQueryBuilder('b')
            ->where('b.licenseExpiryDate < :now')
            ->andWhere('b.isActive = :active')
            ->setParameter('now', $now)
            ->setParameter('active', true)
            ->orderBy('b.licenseExpiryDate', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findExpiringLicenses(int $days = 30): array
    {
        $now = new \DateTimeImmutable();
        $futureDate = $now->modify("+{$days} days");
        
        return $this->createQueryBuilder('b')
            ->where('b.licenseExpiryDate BETWEEN :now AND :futureDate')
            ->andWhere('b.isActive = :active')
            ->setParameter('now', $now)
            ->setParameter('futureDate', $futureDate)
            ->setParameter('active', true)
            ->orderBy('b.licenseExpiryDate', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function countActiveBureaux(): int
    {
        return $this->createQueryBuilder('b')
            ->select('COUNT(b.id)')
            ->where('b.isActive = :active')
            ->setParameter('active', true)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function findRecentlyCreated(int $days = 30): array
    {
        $date = new \DateTimeImmutable("-{$days} days");
        
        return $this->createQueryBuilder('b')
            ->where('b.createdAt >= :date')
            ->orderBy('b.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function searchByName(string $searchTerm): array
    {
        return $this->createQueryBuilder('b')
            ->where('b.name LIKE :searchTerm OR b.code LIKE :searchTerm')
            ->andWhere('b.isActive = :active')
            ->setParameter('searchTerm', '%' . $searchTerm . '%')
            ->setParameter('active', true)
            ->orderBy('b.name', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
