<?php

namespace App\Applications\FileValidationApp\Services;

use App\Entity\DeclarationFile;
use App\Entity\Bureau;
use App\Entity\User;
use App\Repository\DeclarationFileRepository;
use App\Repository\BureauRepository;
use App\Applications\FileValidationApp\Services\BctFileValidationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Psr\Log\LoggerInterface;

class FileValidationApplicationService
{
    public function __construct(
        private readonly BctFileValidationService $validationService,
        private readonly DeclarationFileRepository $fileRepository,
        private readonly BureauRepository $bureauRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly LoggerInterface $logger,
        private readonly string $uploadDirectory
    ) {}

    /**
     * Upload et validation d'un fichier de déclaration
     */
    public function uploadAndValidateFile(
        UploadedFile $uploadedFile,
        int $bureauId,
        ?string $declarationPeriod,
        User $user
    ): array {
        try {
            // Vérifier le bureau
            $bureau = $this->bureauRepository->find($bureauId);
            if (!$bureau) {
                throw new \Exception('Bureau non trouvé');
            }

            // Vérifier les permissions
            if (!$this->canUserAccessBureau($user, $bureau)) {
                throw new \Exception('Accès non autorisé à ce bureau');
            }

            // Validation du fichier
            $fileValidation = $this->validateUploadedFile($uploadedFile);
            if (!$fileValidation['valid']) {
                throw new \Exception($fileValidation['message']);
            }

            // Sauvegarder le fichier
            $savedFilePath = $this->saveUploadedFile($uploadedFile);
            if (!$savedFilePath) {
                throw new \Exception('Erreur lors de la sauvegarde du fichier');
            }

            // Créer l'entité DeclarationFile
            $declarationFile = new DeclarationFile();
            $declarationFile->setFilename($uploadedFile->getClientOriginalName())
                           ->setFileType(strtoupper($uploadedFile->getClientOriginalExtension()))
                           ->setFileSize($uploadedFile->getSize())
                           ->setFilePath($savedFilePath)
                           ->setBureau($bureau)
                           ->setUploadedBy($user);

            if ($declarationPeriod) {
                $declarationFile->setDeclarationPeriod($declarationPeriod);
            }

            // Validation BCT
            $validationResult = $this->validationService->validateFile($declarationFile);

            // Mettre à jour le statut selon le résultat
            if ($validationResult->isValid()) {
                $declarationFile->setValidationStatus('VALID');
            } else {
                $declarationFile->setValidationStatus('INVALID');
            }

            $declarationFile->setValidationErrors($this->formatErrors($validationResult->getErrors()))
                           ->setValidationWarnings($this->formatErrors($validationResult->getWarnings()))
                           ->markAsValidated();

            // Sauvegarder en base
            $this->entityManager->persist($declarationFile);
            $this->entityManager->flush();

            $this->logger->info('Fichier de déclaration traité', [
                'file_id' => $declarationFile->getId(),
                'filename' => $declarationFile->getFilename(),
                'bureau_id' => $bureau->getId(),
                'user_id' => $user->getId(),
                'validation_status' => $declarationFile->getValidationStatus(),
                'errors_count' => count($validationResult->getErrors()),
                'warnings_count' => count($validationResult->getWarnings())
            ]);

            return [
                'success' => true,
                'message' => 'Fichier traité avec succès',
                'data' => [
                    'file_id' => $declarationFile->getId(),
                    'filename' => $declarationFile->getFilename(),
                    'validation_status' => $declarationFile->getValidationStatus(),
                    'is_valid' => $validationResult->isValid(),
                    'errors_count' => count($validationResult->getErrors()),
                    'warnings_count' => count($validationResult->getWarnings()),
                    'operations_count' => $declarationFile->getOperationsCount(),
                    'total_amount' => $declarationFile->getTotalAmount(),
                    'uploaded_at' => $declarationFile->getUploadedAt()->format('Y-m-d H:i:s'),
                    'validation_details' => [
                        'errors' => $this->formatErrors($validationResult->getErrors()),
                        'warnings' => $this->formatErrors($validationResult->getWarnings())
                    ]
                ]
            ];

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors du traitement du fichier', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            throw $e;
        }
    }

    /**
     * Récupère la liste des fichiers pour un bureau
     */
    public function getFilesList(Bureau $bureau, User $user, array $filters = []): array
    {
        // Vérifier les permissions
        if (!$this->canUserAccessBureau($user, $bureau)) {
            throw new \Exception('Accès non autorisé à ce bureau');
        }

        $status = $filters['status'] ?? null;
        $period = $filters['period'] ?? null;
        $limit = min((int)($filters['limit'] ?? 50), 100);

        if ($status) {
            $files = $this->fileRepository->findByValidationStatus($status, $limit);
        } elseif ($period) {
            $files = $this->fileRepository->findByDeclarationPeriod($period, $bureau);
        } else {
            $files = $this->fileRepository->findByBureau($bureau, $limit);
        }

        $filesData = array_map(function (DeclarationFile $file) {
            return $this->formatFileForResponse($file);
        }, $files);

        return [
            'success' => true,
            'data' => $filesData,
            'total' => count($filesData)
        ];
    }

    /**
     * Récupère les détails d'un fichier spécifique
     */
    public function getFileDetails(int $fileId, User $user): array
    {
        $file = $this->fileRepository->find($fileId);
        if (!$file) {
            throw new \Exception('Fichier non trouvé');
        }

        if (!$this->canUserAccessBureau($user, $file->getBureau())) {
            throw new \Exception('Accès non autorisé');
        }

        return [
            'success' => true,
            'data' => [
                'id' => $file->getId(),
                'filename' => $file->getFilename(),
                'file_type' => $file->getFileType(),
                'file_size' => $file->getFileSize(),
                'validation_status' => $file->getValidationStatus(),
                'declaration_period' => $file->getDeclarationPeriod(),
                'operations_count' => $file->getOperationsCount(),
                'total_amount' => $file->getTotalAmount(),
                'uploaded_at' => $file->getUploadedAt()->format('Y-m-d H:i:s'),
                'validated_at' => $file->getValidatedAt()?->format('Y-m-d H:i:s'),
                'uploaded_by' => $file->getUploadedBy()->getUsername(),
                'bureau' => [
                    'id' => $file->getBureau()->getId(),
                    'name' => $file->getBureau()->getName(),
                    'code' => $file->getBureau()->getCode()
                ],
                'validation_errors' => $file->getValidationErrors(),
                'validation_warnings' => $file->getValidationWarnings(),
                'extracted_data' => $file->getExtractedData()
            ]
        ];
    }

    /**
     * Récupère les statistiques des fichiers pour un bureau
     */
    public function getFileStatistics(Bureau $bureau, User $user): array
    {
        if (!$this->canUserAccessBureau($user, $bureau)) {
            throw new \Exception('Accès non autorisé');
        }

        $statusCounts = $this->fileRepository->countByStatusForBureau($bureau);
        $typeStats = $this->fileRepository->getFileTypeStatistics($bureau);
        $recentErrors = $this->fileRepository->findRecentFilesWithErrors(7, 10);

        return [
            'success' => true,
            'data' => [
                'status_counts' => $statusCounts,
                'file_type_stats' => $typeStats,
                'recent_errors' => array_map(function (DeclarationFile $file) {
                    return [
                        'id' => $file->getId(),
                        'filename' => $file->getFilename(),
                        'validation_status' => $file->getValidationStatus(),
                        'uploaded_at' => $file->getUploadedAt()->format('Y-m-d H:i:s'),
                        'errors_count' => count($file->getValidationErrors() ?? [])
                    ];
                }, $recentErrors),
                'total_files' => array_sum($statusCounts)
            ]
        ];
    }

    /**
     * Valide un fichier uploadé
     */
    private function validateUploadedFile(UploadedFile $file): array
    {
        // Vérifier la taille (max 50MB)
        if ($file->getSize() > 50 * 1024 * 1024) {
            return ['valid' => false, 'message' => 'Fichier trop volumineux (max 50MB)'];
        }

        // Vérifier l'extension
        $allowedExtensions = ['pdf', 'csv', 'json', 'txt'];
        $extension = strtolower($file->getClientOriginalExtension());

        if (!in_array($extension, $allowedExtensions)) {
            return ['valid' => false, 'message' => 'Type de fichier non supporté'];
        }

        // Vérifier le MIME type
        $allowedMimeTypes = [
            'application/pdf',
            'text/csv',
            'application/json',
            'text/plain',
            'application/vnd.ms-excel'
        ];

        if (!in_array($file->getMimeType(), $allowedMimeTypes)) {
            return ['valid' => false, 'message' => 'Type MIME non autorisé'];
        }

        return ['valid' => true];
    }

    /**
     * Sauvegarde le fichier uploadé
     */
    private function saveUploadedFile(UploadedFile $file): ?string
    {
        try {
            $uploadDir = $this->uploadDirectory . '/declarations';

            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $filename = uniqid() . '_' . $file->getClientOriginalName();
            $file->move($uploadDir, $filename);

            return $uploadDir . '/' . $filename;

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la sauvegarde du fichier', [
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Vérifie si l'utilisateur peut accéder au bureau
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
     * Formate les erreurs pour la réponse JSON
     */
    private function formatErrors(array $errors): array
    {
        return array_map(function ($error) {
            return $error->toArray();
        }, $errors);
    }

    /**
     * Formate un fichier pour la réponse
     */
    private function formatFileForResponse(DeclarationFile $file): array
    {
        return [
            'id' => $file->getId(),
            'filename' => $file->getFilename(),
            'file_type' => $file->getFileType(),
            'file_size' => $file->getFileSize(),
            'validation_status' => $file->getValidationStatus(),
            'declaration_period' => $file->getDeclarationPeriod(),
            'operations_count' => $file->getOperationsCount(),
            'total_amount' => $file->getTotalAmount(),
            'uploaded_at' => $file->getUploadedAt()->format('Y-m-d H:i:s'),
            'validated_at' => $file->getValidatedAt()?->format('Y-m-d H:i:s'),
            'uploaded_by' => $file->getUploadedBy()->getUsername(),
            'has_errors' => $file->hasErrors(),
            'has_warnings' => $file->hasWarnings(),
            'errors_count' => count($file->getValidationErrors() ?? []),
            'warnings_count' => count($file->getValidationWarnings() ?? [])
        ];
    }
}
