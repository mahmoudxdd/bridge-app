<?php

namespace App\Applications\OperationApp\Actions;

use App\Entity\Bureau;
use App\Entity\Operation;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Action de renouvellement de licence d'un bureau
 */
class RenewBureauLicenseAction
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly LoggerInterface $logger
    ) {}

    public function execute(Bureau $bureau, \DateTimeImmutable $newExpiryDate): Bureau
    {
        $today = new \DateTimeImmutable();

        // 1. Renouvellement de la licence et réactivation éventuelle du bureau
        $previousExpiry = $bureau->getLicenseExpiryDate();
        $bureau->setLicenseExpiryDate($newExpiryDate);

        if (!$bureau->isActive()) {
            $bureau->setIsActive(true);
            $this->logger->info('Bureau réactivé suite au renouvellement de licence', [
                'bureau_id' => $bureau->getId(),
            ]);
        }

        // 2. Calcul des pénalités de retard, une règle métier distincte du renouvellement lui-même
        $daysLate = ($previousExpiry !== null && $previousExpiry < $today)
            ? $today->diff($previousExpiry)->days
            : 0;

        if ($daysLate > 90) {
            $feeDinar = 500.0;
        } elseif ($daysLate > 30) {
            $feeDinar = 200.0;
        } else {
            $feeDinar = 0.0;
        }

        // 3. Création d'une opération d'audit pour la pénalité, encore une préoccupation à part
        if ($feeDinar > 0) {
            $auditOperation = new Operation();
            $auditOperation->setBureau($bureau);
            $auditOperation->setOperationType('F');
            $auditOperation->setCurrencyCode('TND');
            $auditOperation->setCurrencyAmount($feeDinar);
            $auditOperation->setExchangeRate(1.0);
            $auditOperation->setDinarCounterValue($feeDinar);
            $auditOperation->setOperationDate($today);
            $auditOperation->setCashierId('SYSTEM');
            $auditOperation->setClientIdentifierType('B');
            $auditOperation->setClientIdentifierCode((string) $bureau->getId());
            $auditOperation->setClientLastName($bureau->getName());
            $auditOperation->setClientNationality('TN');
            $auditOperation->setCountryOfOriginCode('TN');

            $this->entityManager->persist($auditOperation);
            $this->logger->info('Pénalité de retard appliquée', [
                'bureau_id' => $bureau->getId(),
                'days_late' => $daysLate,
                'fee_dinar' => $feeDinar,
            ]);
        }

        $this->entityManager->flush();

        return $bureau;
    }
}
