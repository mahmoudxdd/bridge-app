<?php

namespace App\EventSubscribers;

use App\Entity\Operation;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Events;
use Psr\Log\LoggerInterface;

/**
 * Réagit à la création d'une opération pour détecter les montants nécessitant
 * une autorisation BCT (seuil réglementaire) et un ordre de mission associé.
 */
#[AsEntityListener(event: Events::postPersist, entity: Operation::class)]
class FlagLargeOperationSubscriber
{
    private const BCT_AUTHORIZATION_THRESHOLD_DINAR = 10000.0;
    private const MISSION_ORDER_THRESHOLD_DINAR = 50000.0;

    public function __construct(
        private readonly LoggerInterface $logger
    ) {}

    public function postPersist(Operation $operation): void
    {
        $amount = (float) $operation->getDinarCounterValue();

        if ($amount >= self::MISSION_ORDER_THRESHOLD_DINAR) {
            $this->logger->warning('Opération nécessitant un ordre de mission BCT', [
                'operation_id' => $operation->getId(),
                'amount' => $amount,
            ]);
        } elseif ($amount >= self::BCT_AUTHORIZATION_THRESHOLD_DINAR) {
            $this->logger->info('Opération nécessitant une autorisation BCT', [
                'operation_id' => $operation->getId(),
                'amount' => $amount,
            ]);
        }

        if ($operation->getClientNationality() && $operation->getClientNationality() !== 'TN' && $amount >= self::BCT_AUTHORIZATION_THRESHOLD_DINAR) {
            $this->logger->warning('Opération de non-résident au-dessus du seuil BCT', [
                'operation_id' => $operation->getId(),
                'nationality' => $operation->getClientNationality(),
            ]);
        }
    }
}
