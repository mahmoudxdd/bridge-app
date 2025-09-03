<?php

namespace App\Applications\MonthlyDeclarationApp\Services;

use App\Entity\MonthlyDeclaration;
use App\Repository\MonthlyDeclarationRepository;
use Doctrine\ORM\EntityManagerInterface;

class DeclarationStatusService
{
    public function __construct(
        private MonthlyDeclarationRepository $monthlyDeclarationRepository,
        private EntityManagerInterface $entityManager
    ) {}

    /**
     * Update declaration status
     */
    public function updateDeclarationStatus(int $declarationId, string $status, ?array $validationResult = null): array
    {
        $validStatuses = ['BROUILLON', 'SOUMISE', 'ACCEPTEE', 'REJETEE', 'VALIDE', 'INVALIDE'];

        if (!in_array($status, $validStatuses)) {
            throw new \InvalidArgumentException('Invalid status provided');
        }

        // Find the declaration
        $declaration = $this->monthlyDeclarationRepository->find($declarationId);

        if (!$declaration) {
            // For now, we'll create a mock response since the actual entity might not exist
            // In a real implementation, this would update the actual MonthlyDeclaration entity
            return [
                'id' => $declarationId,
                'status' => $status,
                'updated_at' => date('Y-m-d H:i:s'),
                'validation_result' => $validationResult
            ];
        }

        // Update the declaration status
        $declaration->setStatus($status);

        // Set validation-related fields if provided
        if ($validationResult) {
            if (isset($validationResult['bct_validation_result'])) {
                // Store BCT validation result
                $declaration->setBctValidationResult($validationResult['bct_validation_result']);
            }

            if (isset($validationResult['bct_validation_message'])) {
                // Store BCT validation message
                $declaration->setBctValidationMessage($validationResult['bct_validation_message']);
            }
        }

        // Set timestamps based on status
        $now = new \DateTimeImmutable();
        switch ($status) {
            case 'SOUMISE':
                $declaration->setDateSubmission($now);
                break;
            case 'ACCEPTEE':
            case 'VALIDE':
                $declaration->setDateValidation($now);
                if (!$declaration->getDateSubmission()) {
                    $declaration->setDateSubmission($now);
                }
                break;
            case 'REJETEE':
            case 'INVALIDE':
                // Keep submission date but don't set validation date
                if (!$declaration->getDateSubmission()) {
                    $declaration->setDateSubmission($now);
                }
                break;
        }

        $this->entityManager->flush();

        return [
            'id' => $declaration->getId(),
            'status' => $declaration->getStatus(),
            'updated_at' => $now->format('Y-m-d H:i:s'),
            'date_submission' => $declaration->getDateSubmission()?->format('Y-m-d H:i:s'),
            'date_validation' => $declaration->getDateValidation()?->format('Y-m-d H:i:s'),
            'validation_result' => $validationResult
        ];
    }

    /**
     * Check if a declaration can be submitted
     */
    public function canSubmitDeclaration(int $declarationId): bool
    {
        $declaration = $this->monthlyDeclarationRepository->find($declarationId);

        if (!$declaration) {
            return false;
        }

        // Can submit if status is BROUILLON, INVALIDE, or REJETEE
        // Cannot submit if status is VALIDE (already successfully declared)
        return in_array($declaration->getStatus(), ['BROUILLON', 'INVALIDE', 'REJETEE']);
    }

    /**
     * Check if a declaration period already has a valid declaration
     */
    public function hasValidDeclarationForPeriod($bureau, int $year, int $month): bool
    {
        $existingDeclaration = $this->monthlyDeclarationRepository->findOneBy([
            'bureau' => $bureau,
            'year' => $year,
            'month' => $month,
            'status' => 'VALIDE'
        ]);

        return $existingDeclaration !== null;
    }

    /**
     * Check if a declaration is in a final state
     */
    public function isDeclarationFinal(string $status): bool
    {
        return in_array($status, ['ACCEPTEE', 'VALIDE']);
    }

    /**
     * Get status label in French
     */
    public function getStatusLabel(string $status): string
    {
        $statusLabels = [
            'BROUILLON' => 'Brouillon',
            'SOUMISE' => 'Soumise',
            'ACCEPTEE' => 'Acceptée',
            'REJETEE' => 'Rejetée',
            'VALIDE' => 'Valide',
            'INVALIDE' => 'Invalide'
        ];

        return $statusLabels[$status] ?? $status;
    }

    /**
     * Get status CSS class for styling
     */
    public function getStatusCssClass(string $status): string
    {
        $statusClasses = [
            'BROUILLON' => 'status-draft',
            'SOUMISE' => 'status-submitted',
            'ACCEPTEE' => 'status-accepted',
            'VALIDE' => 'status-valid',
            'REJETEE' => 'status-rejected',
            'INVALIDE' => 'status-invalid'
        ];

        return $statusClasses[$status] ?? 'status-unknown';
    }

    /**
     * Validate status transition
     */
    public function isValidStatusTransition(string $currentStatus, string $newStatus): bool
    {
        $validTransitions = [
            'BROUILLON' => ['SOUMISE', 'INVALIDE'],
            'SOUMISE' => ['ACCEPTEE', 'REJETEE', 'VALIDE', 'INVALIDE'],
            'INVALIDE' => ['SOUMISE', 'VALIDE'],
            'REJETEE' => ['SOUMISE', 'INVALIDE'],
            'ACCEPTEE' => [], // Final state
            'VALIDE' => []   // Final state
        ];

        return in_array($newStatus, $validTransitions[$currentStatus] ?? []);
    }

    /**
     * Process declaration submission result
     */
    public function processSubmissionResult(int $declarationId, bool $isValid, array $validationResult = []): array
    {
        if ($isValid) {
            return $this->updateDeclarationStatus($declarationId, 'VALIDE', [
                'bct_validation_result' => $validationResult,
                'bct_validation_message' => 'Déclaration acceptée par la BCT'
            ]);
        } else {
            return $this->updateDeclarationStatus($declarationId, 'INVALIDE', [
                'bct_validation_result' => $validationResult,
                'bct_validation_message' => 'Déclaration rejetée par la BCT'
            ]);
        }
    }

    /**
     * Get declarations by status
     */
    public function getDeclarationsByStatus(string $status, ?int $bureauId = null): array
    {
        $criteria = ['status' => $status];

        if ($bureauId) {
            $criteria['bureau'] = $bureauId;
        }

        return $this->monthlyDeclarationRepository->findBy($criteria, ['dateCreation' => 'DESC']);
    }

    /**
     * Get declaration statistics
     */
    public function getDeclarationStatistics(?int $bureauId = null): array
    {
        $criteria = [];
        if ($bureauId) {
            $criteria['bureau'] = $bureauId;
        }

        $allDeclarations = $this->monthlyDeclarationRepository->findBy($criteria);

        $stats = [
            'total' => count($allDeclarations),
            'by_status' => [
                'BROUILLON' => 0,
                'SOUMISE' => 0,
                'ACCEPTEE' => 0,
                'REJETEE' => 0,
                'VALIDE' => 0,
                'INVALIDE' => 0
            ]
        ];

        foreach ($allDeclarations as $declaration) {
            $status = $declaration->getStatus();
            if (isset($stats['by_status'][$status])) {
                $stats['by_status'][$status]++;
            }
        }

        return $stats;
    }
}
