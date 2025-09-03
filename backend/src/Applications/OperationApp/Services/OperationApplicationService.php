<?php

namespace App\Applications\OperationApp\Services;

use App\Entity\Operation;
use App\Entity\Bureau;
use App\Entity\User;
use App\Repository\OperationRepository;
use App\Repository\BureauRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class OperationApplicationService
{
    public function __construct(
        private readonly OperationRepository $operationRepository,
        private readonly BureauRepository $bureauRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Crée une nouvelle opération
     */
    public function createOperation(array $data, User $user): array
    {
        // Validation des données requises
        $requiredFields = ['bureau_id', 'declaration_period', 'operation'];
        foreach ($requiredFields as $field) {
            if (!isset($data[$field])) {
                throw new \Exception("Champ requis manquant: {$field}");
            }
        }

        // Récupérer le bureau
        $bureau = $this->bureauRepository->find($data['bureau_id']);
        if (!$bureau) {
            throw new \Exception('Bureau non trouvé');
        }

        // Vérifier les permissions
        if (!$this->canUserAccessBureau($user, $bureau)) {
            throw new \Exception('Accès non autorisé à ce bureau');
        }

        $operationData = $data['operation'];

        // Validation des données de l'opération
        $requiredOperationFields = [
            'operation_type', 'currency_code', 'currency_amount', 
            'exchange_rate', 'dinar_counter_value', 'operation_date'
        ];

        foreach ($requiredOperationFields as $field) {
            if (!isset($operationData[$field])) {
                throw new \Exception("Champ d'opération requis manquant: {$field}");
            }
        }

        // Validation des types de données
        if (!is_numeric($operationData['currency_amount']) || $operationData['currency_amount'] <= 0) {
            throw new \Exception('Le montant en devise doit être un nombre positif');
        }

        if (!is_numeric($operationData['exchange_rate']) || $operationData['exchange_rate'] <= 0) {
            throw new \Exception('Le taux de change doit être un nombre positif');
        }

        if (!is_numeric($operationData['dinar_counter_value']) || $operationData['dinar_counter_value'] <= 0) {
            throw new \Exception('La contre-valeur en dinars doit être un nombre positif');
        }

        // Créer l'opération
        $operation = new Operation();
        $operation->setBureau($bureau);
        $operation->setOperationType($operationData['operation_type']);
        $operation->setCurrencyCode($operationData['currency_code']);
        $operation->setCurrencyAmount($operationData['currency_amount']);
        $operation->setExchangeRate($operationData['exchange_rate']);
        $operation->setDinarCounterValue($operationData['dinar_counter_value']);

        // Convertir la date du format BCT
        $operationDate = $this->parseBctDate($operationData['operation_date']);
        $operation->setOperationDate($operationDate);

        // Définir la période de déclaration
        $operation->setDeclarationPeriod($data['declaration_period']);

        // Générer les dénominations de devises automatiquement
        $denominations = $this->generateCurrencyDenominations($operationData['currency_amount']);
        $operation->setCurrencyDenominations($denominations);

        // Sauvegarder en base
        $this->entityManager->persist($operation);
        $this->entityManager->flush();

        $this->logger->info('Nouvelle opération créée', [
            'operation_id' => $operation->getId(),
            'bureau_id' => $bureau->getId(),
            'user_id' => $user->getId(),
            'operation_type' => $operation->getOperationType(),
            'currency_amount' => $operation->getCurrencyAmount()
        ]);

        return [
            'success' => true,
            'message' => 'Opération créée avec succès',
            'operation_id' => $operation->getId()
        ];
    }

    /**
     * Récupère les opérations pour un bureau et une période
     */
    public function getOperationsForBureauAndPeriod(Bureau $bureau, int $year, int $month, User $user): array
    {
        // Vérifier les permissions
        if (!$this->canUserAccessBureau($user, $bureau)) {
            throw new \Exception('Accès non autorisé à ce bureau');
        }

        $operations = $this->operationRepository->findByBureauAndMonth($bureau, $year, $month);

        return array_map(function (Operation $operation) {
            return $this->formatOperationForResponse($operation);
        }, $operations);
    }

    /**
     * Met à jour une opération existante
     */
    public function updateOperation(int $operationId, array $data, User $user): array
    {
        $operation = $this->operationRepository->find($operationId);
        if (!$operation) {
            throw new \Exception('Opération non trouvée');
        }

        // Vérifier les permissions
        if (!$this->canUserAccessBureau($user, $operation->getBureau())) {
            throw new \Exception('Accès non autorisé à cette opération');
        }

        // Mettre à jour les champs modifiables
        $updatableFields = [
            'operation_type', 'currency_code', 'currency_amount',
            'exchange_rate', 'dinar_counter_value', 'operation_date'
        ];

        foreach ($updatableFields as $field) {
            if (isset($data[$field])) {
                $setter = 'set' . ucfirst(str_replace('_', '', ucwords($field, '_')));
                if (method_exists($operation, $setter)) {
                    if ($field === 'operation_date') {
                        $operation->$setter($this->parseBctDate($data[$field]));
                    } else {
                        $operation->$setter($data[$field]);
                    }
                }
            }
        }

        // Recalculer les dénominations si le montant a changé
        if (isset($data['currency_amount'])) {
            $denominations = $this->generateCurrencyDenominations($data['currency_amount']);
            $operation->setCurrencyDenominations($denominations);
        }

        $this->entityManager->flush();

        $this->logger->info('Opération mise à jour', [
            'operation_id' => $operation->getId(),
            'user_id' => $user->getId()
        ]);

        return [
            'success' => true,
            'message' => 'Opération mise à jour avec succès',
            'operation' => $this->formatOperationForResponse($operation)
        ];
    }

    /**
     * Supprime une opération
     */
    public function deleteOperation(int $operationId, User $user): array
    {
        $operation = $this->operationRepository->find($operationId);
        if (!$operation) {
            throw new \Exception('Opération non trouvée');
        }

        // Vérifier les permissions
        if (!$this->canUserAccessBureau($user, $operation->getBureau())) {
            throw new \Exception('Accès non autorisé à cette opération');
        }

        $this->entityManager->remove($operation);
        $this->entityManager->flush();

        $this->logger->info('Opération supprimée', [
            'operation_id' => $operationId,
            'user_id' => $user->getId()
        ]);

        return [
            'success' => true,
            'message' => 'Opération supprimée avec succès'
        ];
    }

    /**
     * Parse une date au format BCT (JJMMAAAA)
     */
    private function parseBctDate(string $bctDate): \DateTime
    {
        if (strlen($bctDate) !== 8) {
            throw new \Exception('Format de date invalide. Attendu: JJMMAAAA');
        }

        $day = substr($bctDate, 0, 2);
        $month = substr($bctDate, 2, 2);
        $year = substr($bctDate, 4, 4);

        $date = \DateTime::createFromFormat('d/m/Y', "$day/$month/$year");
        if (!$date) {
            throw new \Exception('Date invalide');
        }

        return $date;
    }

    /**
     * Génère les dénominations de devises
     */
    private function generateCurrencyDenominations(float $amount): array
    {
        // Logique simplifiée pour générer les dénominations
        // À adapter selon les besoins spécifiques
        return [
            'bills_500' => 0,
            'bills_200' => 0,
            'bills_100' => intval($amount / 100),
            'bills_50' => 0,
            'bills_20' => 0,
            'bills_10' => 0,
            'bills_5' => 0,
            'coins_2' => 0,
            'coins_1' => 0,
            'coins_0_5' => 0
        ];
    }

    /**
     * Vérifie si un utilisateur peut accéder à un bureau
     */
    private function canUserAccessBureau(User $user, Bureau $bureau): bool
    {
        // Admin central peut accéder à tous les bureaux
        if (in_array('ROLE_CENTRAL_BANK_ADMIN', $user->getRoles())) {
            return true;
        }

        // Admin de bureau peut accéder à son bureau
        if (in_array('ROLE_BUREAU_ADMIN', $user->getRoles())) {
            return $user->getBureau() && $user->getBureau()->getId() === $bureau->getId();
        }

        // Utilisateur normal peut accéder à son bureau
        return $user->getBureau() && $user->getBureau()->getId() === $bureau->getId();
    }

    /**
     * Formate une opération pour la réponse
     */
    private function formatOperationForResponse(Operation $operation): array
    {
        return [
            'id' => $operation->getId(),
            'operation_type' => $operation->getOperationType(),
            'currency_code' => $operation->getCurrencyCode(),
            'currency_amount' => $operation->getCurrencyAmount(),
            'exchange_rate' => $operation->getExchangeRate(),
            'dinar_counter_value' => $operation->getDinarCounterValue(),
            'operation_date' => $operation->getOperationDate()->format('d/m/Y'),
            'declaration_period' => $operation->getDeclarationPeriod(),
            'currency_denominations' => $operation->getCurrencyDenominations(),
            'created_at' => $operation->getCreatedAt()->format('Y-m-d H:i:s')
        ];
    }
}
