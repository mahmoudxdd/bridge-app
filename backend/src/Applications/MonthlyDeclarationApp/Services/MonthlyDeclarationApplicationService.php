<?php

namespace App\Applications\MonthlyDeclarationApp\Services;

use App\Entity\Bureau;
use App\Entity\User;
use App\Repository\BureauRepository;
use App\Repository\OperationRepository;
use App\Repository\MonthlyDeclarationRepository;
use App\Applications\MonthlyDeclarationApp\Services\MonthlyDeclarationService;
use App\Applications\MonthlyDeclarationApp\Services\DeclarationStatusService;
use App\Applications\MonthlyDeclarationApp\Services\OperationFormattingService;
use App\Service\PdfGenerationService;
use App\Service\DeclarationValidationService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class MonthlyDeclarationApplicationService
{
    public function __construct(
        private readonly BureauRepository $bureauRepository,
        private readonly OperationRepository $operationRepository,
        private readonly MonthlyDeclarationRepository $monthlyDeclarationRepository,
        private readonly MonthlyDeclarationService $monthlyDeclarationService,
        private readonly DeclarationStatusService $declarationStatusService,
        private readonly OperationFormattingService $operationFormattingService,
        private readonly PdfGenerationService $pdfGenerationService,
        private readonly DeclarationValidationService $declarationValidationService,
        private readonly EntityManagerInterface $entityManager,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Récupère le tableau de bord de la banque centrale
     */
    public function getCentralBankDashboard(?string $month, ?string $year): array
    {
        try {
            $year = $year ?? date('Y');
            $bureaux = $this->bureauRepository->findBy(['isActive' => true]);
            $result = [];

            foreach ($bureaux as $bureau) {
                // Get operations for this bureau using the service
                $operations = $this->monthlyDeclarationService->getOperationsForBureau($bureau, $month, $year);

                // Calculate statistics using the service
                $stats = $this->monthlyDeclarationService->calculateMonthlyStats($operations);

                // Format operations for API response
                $operationsDetails = [];
                foreach ($operations as $operation) {
                    $operationsDetails[] = $this->operationFormattingService->formatOperationForApi($operation);
                }

                $bureauData = [
                    'bureau' => [
                        'id' => $bureau->getId(),
                        'code' => $bureau->getCode(),
                        'name' => $bureau->getName(),
                        'license_number' => $bureau->getLicenseNumber(),
                        'address' => $bureau->getAddress(),
                        'city' => $bureau->getCity(),
                        'phone' => $bureau->getPhone(),
                        'email' => $bureau->getEmail(),
                        'manager_name' => $bureau->getManagerName(),
                        'is_active' => $bureau->isActive(),
                        'created_at' => $bureau->getCreatedAt()?->format('Y-m-d H:i:s')
                    ],
                    'statistics' => [
                        'total_operations' => $stats['total_operations'],
                        'total_achats' => $stats['total_achats'],
                        'total_ventes' => $stats['total_ventes'],
                        'montant_total_achats' => $stats['amount_achats'],
                        'montant_total_ventes' => $stats['amount_ventes'],
                        'montant_total' => $stats['amount_achats'] + $stats['amount_ventes']
                    ],
                    'operations' => $operationsDetails,
                    'last_operation_date' => $stats['total_operations'] > 0 ?
                        max(array_map(fn($op) => $op['created_at'] ?? '', $operationsDetails)) : null
                ];

                $result[] = $bureauData;
            }

            // Sort by number of operations descending
            usort($result, function($a, $b) {
                return $b['statistics']['total_operations'] <=> $a['statistics']['total_operations'];
            });

            return [
                'success' => true,
                'data' => $result,
                'filters' => [
                    'month' => $month,
                    'year' => $year
                ],
                'total_bureaux' => count($result)
            ];

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la récupération du tableau de bord', [
                'error' => $e->getMessage(),
                'month' => $month,
                'year' => $year
            ]);

            throw $e;
        }
    }

    /**
     * Récupère les déclarations mensuelles pour un bureau
     */
    public function getMonthlyDeclarationsForBureau(Bureau $bureau, User $user, array $filters = []): array
    {
        // Vérifier les permissions
        if (!$this->canUserAccessBureau($user, $bureau)) {
            throw new \Exception('Accès non autorisé à ce bureau');
        }

        try {
            // Récupérer toutes les déclarations mensuelles existantes pour ce bureau
            $monthlyDeclarations = $this->monthlyDeclarationRepository->findBy(
                ['bureau' => $bureau],
                ['year' => 'DESC', 'month' => 'DESC']
            );

            $formattedDeclarations = [];
            foreach ($monthlyDeclarations as $declaration) {
                $operations = $declaration->getOperations();

                $formattedDeclarations[] = [
                    'id' => $declaration->getId(),
                    'declaration_period' => $declaration->getDeclarationPeriod(),
                    'month' => $declaration->getMonth(),
                    'year' => $declaration->getYear(),
                    'month_name' => $this->getMonthName($declaration->getMonth()),
                    'status' => $declaration->getStatus(),
                    'total_operations' => $declaration->getTotalOperations() ?? count($operations),
                    'total_achats' => $declaration->getTotalAchats() ?? 0,
                    'total_ventes' => $declaration->getTotalVentes() ?? 0,
                    'total_amount_achats' => (float) ($declaration->getTotalAmountAchats() ?? 0),
                    'total_amount_ventes' => (float) ($declaration->getTotalAmountVentes() ?? 0),
                    'date_creation' => $declaration->getDateCreation()?->format('Y-m-d H:i:s'),
                    'date_submission' => $declaration->getDateSubmission()?->format('Y-m-d H:i:s'),
                    'date_validation' => $declaration->getDateValidation()?->format('Y-m-d H:i:s'),
                    'operations_count' => count($operations)
                ];
            }

            return [
                'success' => true,
                'data' => $formattedDeclarations,
                'bureau' => [
                    'id' => $bureau->getId(),
                    'code' => $bureau->getCode(),
                    'name' => $bureau->getName(),
                    'license_number' => $bureau->getLicenseNumber(),
                    'city' => $bureau->getCity()
                ],
                'total_declarations' => count($formattedDeclarations)
            ];

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la récupération des déclarations mensuelles', [
                'error' => $e->getMessage(),
                'bureau_id' => $bureau->getId(),
                'filters' => $filters
            ]);

            throw $e;
        }
    }

    /**
     * Récupère le nom du mois
     */
    private function getMonthName(int $month): string
    {
        $months = [
            1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
            5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
            9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'
        ];

        return $months[$month] ?? 'Mois inconnu';
    }

    /**
     * Génère un PDF de déclaration
     */
    public function generateDeclarationPdf(Bureau $bureau, User $user, array $params = []): array
    {
        // Vérifier les permissions
        if (!$this->canUserAccessBureau($user, $bureau)) {
            throw new \Exception('Accès non autorisé à ce bureau');
        }

        try {
            $id = $params['id'] ?? null;
            $declarationPeriod = $params['declaration_period'] ?? null;

            if ($declarationPeriod) {
                // Parse MM/YYYY format
                if (preg_match('/^(\d{2})\/(\d{4})$/', $declarationPeriod, $matches)) {
                    $month = (int)$matches[1];
                    $year = (int)$matches[2];
                } else {
                    throw new \Exception('Format de période invalide. Utilisez MM/YYYY');
                }
            } else {
                // Default to current month
                $declarationPeriod = date('m/Y');
                $month = (int)date('m');
                $year = (int)date('Y');
            }

            $declarationData = [
                'declaration_period' => $declarationPeriod,
                'bureau_code' => $bureau->getCode(),
                'id' => $id ?? 0,
                'year' => $year,
                'month' => $month
            ];

            // Get actual operations from database for the specified period
            $operationEntities = $this->operationRepository->findByBureauAndMonth($bureau, $year, $month);

            // Convert Operation entities to array format expected by PDF service
            $operations = $this->operationFormattingService->convertOperationsToArray($operationEntities);

            // Generate PDF
            $pdfContent = $this->pdfGenerationService->generateDeclarationPdf(
                $declarationData,
                $operations,
                $bureau
            );

            return [
                'success' => true,
                'pdf_content' => base64_encode($pdfContent),
                'filename' => sprintf('declaration_%s_%s.pdf', $bureau->getCode(), $declarationPeriod),
                'declaration_data' => $declarationData,
                'operations_count' => count($operations)
            ];

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la génération du PDF', [
                'error' => $e->getMessage(),
                'bureau_id' => $bureau->getId(),
                'params' => $params
            ]);

            throw $e;
        }
    }

    /**
     * Récupère les exemples de déclarations
     */
    public function getExampleDeclarations(array $filters = []): array
    {
        try {
            // Get filtering parameters
            $criteria = $this->buildSearchCriteria($filters);

            // Get monthly declarations from database
            $declarations = $this->monthlyDeclarationRepository->findByCriteria($criteria);

            // Convert to BCT format
            $bctDeclarations = [];
            foreach ($declarations as $declaration) {
                $bctDeclaration = $this->monthlyDeclarationService->convertToBctFormat($declaration);
                if ($bctDeclaration) {
                    $bctDeclarations[] = $bctDeclaration;
                }
            }

            return [
                'success' => true,
                'data' => $bctDeclarations,
                'total' => count($bctDeclarations),
                'filters_applied' => $filters
            ];

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la récupération des exemples', [
                'error' => $e->getMessage(),
                'filters' => $filters
            ]);

            throw $e;
        }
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
     * Construit les critères de recherche
     */
    private function buildSearchCriteria(array $filters): array
    {
        $criteria = [];

        if (!empty($filters['bureau_code'])) {
            $criteria['bureau_code'] = $filters['bureau_code'];
        }

        if (!empty($filters['declaration_period'])) {
            $criteria['declaration_period'] = $filters['declaration_period'];
        }

        if (!empty($filters['year'])) {
            $criteria['year'] = (int)$filters['year'];
        }

        if (!empty($filters['month'])) {
            $criteria['month'] = (int)$filters['month'];
        }

        if (!empty($filters['date_from'])) {
            $criteria['date_from'] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $criteria['date_to'] = $filters['date_to'];
        }

        return $criteria;
    }

    /**
     * Validate a declaration and update its status if validation passes
     */
    public function validateDeclaration(int $declarationId): array
    {
        try {
            // Find the declaration
            $declaration = $this->monthlyDeclarationRepository->find($declarationId);
            if (!$declaration) {
                throw new \InvalidArgumentException('Déclaration non trouvée');
            }

            // Check if declaration can be submitted (prevent duplicate submissions)
            if (!$this->declarationStatusService->canSubmitDeclaration($declarationId)) {
                throw new \InvalidArgumentException('Cette déclaration a déjà été soumise et validée. Les déclarations validées ne peuvent pas être resoumises.');
            }

            // Get the bureau and operations for validation
            $bureau = $declaration->getBureau();
            $year = $declaration->getYear();
            $month = $declaration->getMonth();

            // Get operations for this declaration period
            $operations = $this->operationRepository->findByBureauAndMonth($bureau, $year, $month);

            // Format data for validation
            $declarationData = [
                'declaration_period' => $declaration->getDeclarationPeriod(),
                'bureau_code' => $bureau->getCode(),
                'operations' => $this->operationFormattingService->convertOperationsToArray($operations)
            ];

            // Perform validation using the validation service
            $validationResult = $this->declarationValidationService->validateDeclaration($declarationData);

            // Update declaration status based on validation result
            if ($validationResult['is_valid']) {
                // Update status to VALIDE using the status service
                $statusResult = $this->declarationStatusService->updateDeclarationStatus(
                    $declarationId,
                    'VALIDE',
                    $validationResult
                );

                return [
                    'is_valid' => true,
                    'declaration_id' => $declarationId,
                    'status' => 'VALIDE',
                    'validation_result' => $validationResult,
                    'status_update' => $statusResult,
                    'message' => 'Déclaration validée avec succès'
                ];
            } else {
                // Update status to INVALIDE
                $statusResult = $this->declarationStatusService->updateDeclarationStatus(
                    $declarationId,
                    'INVALIDE',
                    $validationResult
                );

                return [
                    'is_valid' => false,
                    'declaration_id' => $declarationId,
                    'status' => 'INVALIDE',
                    'validation_result' => $validationResult,
                    'status_update' => $statusResult,
                    'message' => 'Déclaration invalide - erreurs détectées'
                ];
            }

        } catch (\Exception $e) {
            return [
                'is_valid' => false,
                'message' => 'Erreur lors de la validation: ' . $e->getMessage(),
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Submit declaration to BCT and handle the result
     */
    public function submitDeclarationToBCT(int $declarationId, array $bctValidationResult): array
    {
        try {
            $declaration = $this->monthlyDeclarationRepository->find($declarationId);

            if (!$declaration) {
                throw new \InvalidArgumentException('Déclaration non trouvée');
            }

            // Check if declaration can be submitted (prevent duplicate submissions)
            if (!$this->declarationStatusService->canSubmitDeclaration($declarationId)) {
                throw new \InvalidArgumentException('Cette déclaration a déjà été soumise et validée. Les déclarations validées ne peuvent pas être resoumises.');
            }

            // Process the BCT validation result
            $isValid = $bctValidationResult['is_valid'] ?? false;
            $statusUpdateResult = $this->declarationStatusService->processSubmissionResult($declarationId, $isValid, $bctValidationResult);

            return [
                'success' => true,
                'is_valid' => $isValid,
                'message' => $isValid ? 'Déclaration acceptée avec succès' : 'Déclaration rejetée par la BCT',
                'declaration_id' => $declarationId,
                'new_status' => $isValid ? 'VALIDE' : 'INVALIDE',
                'status_update_result' => $statusUpdateResult,
                'validation_result' => $bctValidationResult
            ];

        } catch (\Exception $e) {
            $this->logger->error('Error submitting declaration to BCT', [
                'declaration_id' => $declarationId,
                'error' => $e->getMessage()
            ]);

            throw $e;
        }
    }

    /**
     * Create or find a monthly declaration for a specific period
     */
    public function createOrFindDeclaration(Bureau $bureau, int $year, int $month): array
    {
        try {
            // Check if declaration already exists for this period
            $existingDeclaration = $this->monthlyDeclarationRepository->findOneBy([
                'bureau' => $bureau,
                'year' => $year,
                'month' => $month
            ]);

            if ($existingDeclaration) {
                return [
                    'success' => true,
                    'declaration' => $existingDeclaration,
                    'is_new' => false,
                    'message' => 'Déclaration existante trouvée'
                ];
            }

            // Create new declaration
            $declaration = new \App\Entity\MonthlyDeclaration();
            $declaration->setDeclarationPeriod(sprintf('%02d/%04d', $month, $year));
            $declaration->setBureauCode($bureau->getCode());
            $declaration->setBureau($bureau);
            $declaration->setMonth($month);
            $declaration->setYear($year);
            $declaration->setStatus('BROUILLON');
            $declaration->setDateCreation(new \DateTimeImmutable());
            $declaration->setCreatedAt(new \DateTimeImmutable());

            // Get operations for this period and calculate totals
            $operations = $this->operationRepository->findByBureauAndMonth($bureau, $year, $month);
            $stats = $this->monthlyDeclarationService->calculateMonthlyStats($operations);

            $declaration->setTotalOperations($stats['total_operations']);
            $declaration->setTotalAchats($stats['total_achats']);
            $declaration->setTotalVentes($stats['total_ventes']);
            $declaration->setTotalAmountAchats($stats['amount_achats']);
            $declaration->setTotalAmountVentes($stats['amount_ventes']);

            $this->entityManager->persist($declaration);
            $this->entityManager->flush();

            return [
                'success' => true,
                'declaration' => $declaration,
                'is_new' => true,
                'message' => 'Nouvelle déclaration créée'
            ];

        } catch (\Exception $e) {
            $this->logger->error('Error creating/finding declaration', [
                'bureau_id' => $bureau->getId(),
                'year' => $year,
                'month' => $month,
                'error' => $e->getMessage()
            ]);

            throw $e;
        }
    }
}
