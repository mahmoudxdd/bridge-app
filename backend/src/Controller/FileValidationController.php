<?php

namespace App\Controller;

use App\Entity\DeclarationFile;
use App\Entity\Bureau;
use App\Entity\User;
use App\Repository\DeclarationFileRepository;
use App\Repository\BureauRepository;
use App\Applications\FileValidationApp\Services\BctFileValidationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

#[Route('/api/file-validation')]
class FileValidationController extends AbstractController
{
    public function __construct(
        private readonly BctFileValidationService $validationService,
        private readonly DeclarationFileRepository $fileRepository,
        private readonly BureauRepository $bureauRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Upload et validation d'un fichier de déclaration
     */
    #[Route('/upload', name: 'file_validation_upload', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function uploadFile(Request $request): JsonResponse
    {
        try {
            /** @var UploadedFile $uploadedFile */
            $uploadedFile = $request->files->get('file');
            $bureauId = $request->request->get('bureau_id');
            $declarationPeriod = $request->request->get('declaration_period');

            // Validation des paramètres
            if (!$uploadedFile) {
                return $this->json([
                    'success' => false,
                    'message' => 'Aucun fichier fourni'
                ], Response::HTTP_BAD_REQUEST);
            }

            if (!$bureauId) {
                return $this->json([
                    'success' => false,
                    'message' => 'Bureau non spécifié'
                ], Response::HTTP_BAD_REQUEST);
            }

            // Vérifier le bureau
            $bureau = $this->bureauRepository->find($bureauId);
            if (!$bureau) {
                return $this->json([
                    'success' => false,
                    'message' => 'Bureau non trouvé'
                ], Response::HTTP_NOT_FOUND);
            }

            // Vérifier les permissions
            /** @var User $user */
            $user = $this->getUser();
            if (!$this->canUserAccessBureau($user, $bureau)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Accès non autorisé à ce bureau'
                ], Response::HTTP_FORBIDDEN);
            }

            // Validation du fichier
            $fileValidation = $this->validateUploadedFile($uploadedFile);
            if (!$fileValidation['valid']) {
                return $this->json([
                    'success' => false,
                    'message' => $fileValidation['message']
                ], Response::HTTP_BAD_REQUEST);
            }

            // Sauvegarder le fichier
            $savedFilePath = $this->saveUploadedFile($uploadedFile);
            if (!$savedFilePath) {
                return $this->json([
                    'success' => false,
                    'message' => 'Erreur lors de la sauvegarde du fichier'
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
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

            return $this->json([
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
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors du traitement du fichier', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->json([
                'success' => false,
                'message' => 'Erreur interne du serveur'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Récupère la liste des fichiers pour un bureau
     */
    #[Route('/files/{bureauId}', name: 'file_validation_list', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function getFilesList(int $bureauId, Request $request): JsonResponse
    {
        try {
            $bureau = $this->bureauRepository->find($bureauId);
            if (!$bureau) {
                return $this->json([
                    'success' => false,
                    'message' => 'Bureau non trouvé'
                ], Response::HTTP_NOT_FOUND);
            }

            /** @var User $user */
            $user = $this->getUser();
            if (!$this->canUserAccessBureau($user, $bureau)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Accès non autorisé à ce bureau'
                ], Response::HTTP_FORBIDDEN);
            }

            $status = $request->query->get('status');
            $period = $request->query->get('period');
            $limit = min((int) $request->query->get('limit', 50), 100);

            if ($status) {
                $files = $this->fileRepository->findByValidationStatus($status, $limit);
            } elseif ($period) {
                $files = $this->fileRepository->findByDeclarationPeriod($period, $bureau);
            } else {
                $files = $this->fileRepository->findByBureau($bureau, $limit);
            }

            $filesData = array_map(function (DeclarationFile $file) {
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
            }, $files);

            return $this->json([
                'success' => true,
                'data' => $filesData,
                'total' => count($filesData)
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la récupération des fichiers', [
                'bureau_id' => $bureauId,
                'error' => $e->getMessage()
            ]);

            return $this->json([
                'success' => false,
                'message' => 'Erreur interne du serveur'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Récupère les détails d'un fichier spécifique
     */
    #[Route('/file/{id}', name: 'file_validation_details', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function getFileDetails(int $id): JsonResponse
    {
        try {
            $file = $this->fileRepository->find($id);
            if (!$file) {
                return $this->json([
                    'success' => false,
                    'message' => 'Fichier non trouvé'
                ], Response::HTTP_NOT_FOUND);
            }

            /** @var User $user */
            $user = $this->getUser();
            if (!$this->canUserAccessBureau($user, $file->getBureau())) {
                return $this->json([
                    'success' => false,
                    'message' => 'Accès non autorisé'
                ], Response::HTTP_FORBIDDEN);
            }

            return $this->json([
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
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la récupération des détails du fichier', [
                'file_id' => $id,
                'error' => $e->getMessage()
            ]);

            return $this->json([
                'success' => false,
                'message' => 'Erreur interne du serveur'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Récupère les détails de validation d'un fichier
     */
    #[Route('/files/{fileId}/validation-details', name: 'file_validation_details', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function getValidationDetails(int $fileId): JsonResponse
    {
        try {
            $file = $this->declarationFileRepository->find($fileId);
            if (!$file) {
                return $this->json([
                    'success' => false,
                    'message' => 'Fichier non trouvé'
                ], Response::HTTP_NOT_FOUND);
            }

            /** @var User $user */
            $user = $this->getUser();
            if (!$this->canUserAccessBureau($user, $file->getBureau())) {
                return $this->json([
                    'success' => false,
                    'message' => 'Accès non autorisé'
                ], Response::HTTP_FORBIDDEN);
            }

            // Récupérer les erreurs et avertissements de validation
            $errors = [];
            $warnings = [];

            // Si le fichier a des erreurs de validation stockées
            if ($file->getValidationErrors()) {
                $validationData = json_decode($file->getValidationErrors(), true);
                if (isset($validationData['errors'])) {
                    $errors = $validationData['errors'];
                }
                if (isset($validationData['warnings'])) {
                    $warnings = $validationData['warnings'];
                }
            }

            return $this->json([
                'success' => true,
                'data' => [
                    'errors' => $errors,
                    'warnings' => $warnings,
                    'file' => [
                        'id' => $file->getId(),
                        'filename' => $file->getFilename(),
                        'validation_status' => $file->getValidationStatus(),
                        'declaration_period' => $file->getDeclarationPeriod(),
                        'operations_count' => $file->getOperationsCount(),
                        'validated_at' => $file->getValidatedAt()?->format('Y-m-d H:i:s')
                    ]
                ]
            ], Response::HTTP_OK);

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la récupération des détails de validation', [
                'fileId' => $fileId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des détails de validation'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Statistiques des fichiers pour un bureau
     */
    #[Route('/stats/{bureauId}', name: 'file_validation_stats', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function getStats(int $bureauId): JsonResponse
    {
        try {
            $bureau = $this->bureauRepository->find($bureauId);
            if (!$bureau) {
                return $this->json([
                    'success' => false,
                    'message' => 'Bureau non trouvé'
                ], Response::HTTP_NOT_FOUND);
            }

            /** @var User $user */
            $user = $this->getUser();
            if (!$this->canUserAccessBureau($user, $bureau)) {
                return $this->json([
                    'success' => false,
                    'message' => 'Accès non autorisé'
                ], Response::HTTP_FORBIDDEN);
            }

            $statusCounts = $this->fileRepository->countByStatusForBureau($bureau);
            $typeStats = $this->fileRepository->getFileTypeStatistics($bureau);
            $recentErrors = $this->fileRepository->findRecentFilesWithErrors(7, 10);

            return $this->json([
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
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la récupération des statistiques', [
                'bureau_id' => $bureauId,
                'error' => $e->getMessage()
            ]);

            return $this->json([
                'success' => false,
                'message' => 'Erreur interne du serveur'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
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
            $uploadDir = $this->getParameter('kernel.project_dir') . '/var/uploads/declarations';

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
}
