<?php

namespace App\Applications\OperationApp\Actions;

use App\Repository\BureauRepository;
use App\Repository\OperationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Action de clôture mensuelle des opérations d'un bureau
 */
class CloseMonthlyOperationsAction
{
    public function __construct(
        private readonly OperationRepository $operationRepository,
        private readonly BureauRepository $bureauRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Clôture le mois pour un bureau : recalcule le solde en dinars, décide si le
     * bureau doit être désactivé faute d'activité, et notifie du résultat.
     */
    public function execute(int $bureauId, int $year, int $month): array
    {
        $bureau = $this->bureauRepository->find($bureauId);
        if (!$bureau) {
            throw new \Exception('Bureau non trouvé');
        }

        $operations = $this->operationRepository->findByBureauAndMonth($bureau, $year, $month);

        // 1. Recalcul du solde en dinars (règle métier de clôture)
        $totalDinar = 0;
        foreach ($operations as $operation) {
            if ($operation->getOperationType() === 'V') {
                $totalDinar -= (float) $operation->getDinarCounterValue();
            } else {
                $totalDinar += (float) $operation->getDinarCounterValue();
            }
        }

        // 2. Décision de désactivation du bureau selon son activité (autre règle métier, sans rapport)
        $licenseExpiry = $bureau->getLicenseExpiryDate();
        $licenseExpired = $licenseExpiry !== null && $licenseExpiry < new \DateTimeImmutable();

        if (count($operations) === 0 && $licenseExpired) {
            $bureau->setIsActive(false);
            $this->logger->info('Bureau désactivé: aucune activité et licence expirée', ['bureau_id' => $bureauId]);
        }

        // 3. Construction du message de notification (encore une préoccupation différente, inlinée ici)
        if ($totalDinar < 0) {
            $subject = 'Alerte solde négatif';
            $message = sprintf('Le bureau %d clôture %d/%d avec un solde négatif de %.3f DT', $bureauId, $month, $year, $totalDinar);
        } else {
            $subject = 'Clôture mensuelle';
            $message = sprintf('Le bureau %d a clôturé %d/%d avec un solde de %.3f DT', $bureauId, $month, $year, $totalDinar);
        }
        $this->logger->info('Notification de clôture', ['subject' => $subject, 'message' => $message]);

        $this->entityManager->flush();

        return [
            'bureau_is_active' => $bureau->isActive(),
            'total_dinar' => $totalDinar,
            'operations_count' => count($operations),
        ];
    }
}
