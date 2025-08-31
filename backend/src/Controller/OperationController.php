<?php

namespace App\Controller;

use App\Entity\Operation;
use App\Entity\Bureau;
use App\Repository\BureauRepository;
use App\Repository\OperationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/operations', name: 'api_operations_')]
class OperationController extends AbstractController
{
    public function __construct(
        private OperationRepository $operationRepository,
        private BureauRepository $bureauRepository,
        private EntityManagerInterface $entityManager
    ) {}

    /**
     * Créer une nouvelle opération
     */
    #[Route('/create', name: 'create', methods: ['POST'])]
    public function createOperation(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);

            if (!$data) {
                return $this->json([
                    'success' => false,
                    'message' => 'Données JSON invalides'
                ], Response::HTTP_BAD_REQUEST);
            }

            // Validation des données requises
            $requiredFields = ['bureau_id', 'declaration_period', 'operation'];
            foreach ($requiredFields as $field) {
                if (!isset($data[$field])) {
                    return $this->json([
                        'success' => false,
                        'message' => "Champ requis manquant: {$field}"
                    ], Response::HTTP_BAD_REQUEST);
                }
            }

            $operationData = $data['operation'];

            // Validation des champs obligatoires selon BCT 2025
            $requiredOperationFields = [
                'operation_type', 'operation_date', 'currency_code',
                'currency_amount', 'currency_denominations', 'cashier_id'
            ];

            foreach ($requiredOperationFields as $field) {
                if (!isset($operationData[$field]) || empty($operationData[$field])) {
                    return $this->json([
                        'success' => false,
                        'message' => "Champ d'opération requis manquant: {$field}"
                    ], Response::HTTP_BAD_REQUEST);
                }
            }

            // Validation conditionnelle selon le type d'opération BCT 2025
            $operationType = $operationData['operation_type'];

            // Pour A0 et V0: champs client et taux obligatoires
            if (in_array($operationType, ['A0', 'V0'])) {
                $conditionalFields = [
                    'exchange_rate', 'dinar_counter_value', 'operation_nature_code_av',
                    'operation_nature_code_bp', 'client_identifier_type',
                    'client_identifier_code', 'client_last_name'
                ];

                foreach ($conditionalFields as $field) {
                    if (!isset($operationData[$field]) || empty($operationData[$field])) {
                        return $this->json([
                            'success' => false,
                            'message' => "Champ requis pour {$operationType}: {$field}"
                        ], Response::HTTP_BAD_REQUEST);
                    }
                }
            }

            // Récupérer le bureau
            $bureau = $this->bureauRepository->find($data['bureau_id']);
            if (!$bureau) {
                return $this->json([
                    'success' => false,
                    'message' => 'Bureau non trouvé'
                ], Response::HTTP_NOT_FOUND);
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

            $operation->setCashierId('CASH001'); // ID caissier par défaut
            $operation->setClientIdentifierType($operationData['client_identifier_type']);
            $operation->setClientIdentifierCode($operationData['client_identifier_code']);
            $operation->setClientLastName($operationData['client_last_name']);
            $operation->setClientFirstName($operationData['client_first_name'] ?? '');
            $operation->setClientNationality('TN'); // Nationalité par défaut
            $operation->setCountryOfOriginCode('788'); // Code pays Tunisie par défaut
            $operation->setOperationNatureCodeAv($operationData['operation_nature_code_av'] ?? '1');
            $operation->setOperationNatureCodeBp($operationData['operation_nature_code_bp'] ?? '0510');

            // Générer les dénominations de devises automatiquement
            $denominations = $this->generateCurrencyDenominations($operationData['currency_amount']);
            $operation->setCurrencyDenominations($denominations);

            // Sauvegarder en base
            $this->entityManager->persist($operation);
            $this->entityManager->flush();

            return $this->json([
                'success' => true,
                'message' => 'Opération créée avec succès',
                'operation_id' => $operation->getId()
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la création de l\'opération: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Convertir une date du format ISO vers le format BCT
     */
    private function parseBctDate(string $dateString): \DateTimeImmutable
    {
        // Si c'est déjà au format BCT (ddmmyyyyhhmmss)
        if (strlen($dateString) === 14 && is_numeric($dateString)) {
            $day = substr($dateString, 0, 2);
            $month = substr($dateString, 2, 2);
            $year = substr($dateString, 4, 4);
            $hour = substr($dateString, 8, 2);
            $minute = substr($dateString, 10, 2);
            $second = substr($dateString, 12, 2);

            return new \DateTimeImmutable("{$year}-{$month}-{$day} {$hour}:{$minute}:{$second}");
        }

        // Sinon, essayer de parser comme date ISO
        try {
            return new \DateTimeImmutable($dateString);
        } catch (\Exception $e) {
            // Par défaut, utiliser la date actuelle
            return new \DateTimeImmutable();
        }
    }

    /**
     * Générer automatiquement les dénominations de devises
     */
    private function generateCurrencyDenominations(string $amount): string
    {
        $numAmount = (float)$amount;

        // Exemple simple de répartition en coupures
        $denominations = [];

        if ($numAmount >= 500) {
            $count500 = intval($numAmount / 500);
            $denominations[] = "500*{$count500}";
            $numAmount -= $count500 * 500;
        }

        if ($numAmount >= 200) {
            $count200 = intval($numAmount / 200);
            $denominations[] = "200*{$count200}";
            $numAmount -= $count200 * 200;
        }

        if ($numAmount >= 100) {
            $count100 = intval($numAmount / 100);
            $denominations[] = "100*{$count100}";
            $numAmount -= $count100 * 100;
        }

        if ($numAmount > 0) {
            $denominations[] = "50*" . ceil($numAmount / 50);
        }

        return implode('+', $denominations) ?: '100*1';
    }
}
