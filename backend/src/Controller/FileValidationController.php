<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\BureauRepository;
use App\Applications\FileValidationApp\Services\FileValidationApplicationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Psr\Log\LoggerInterface;

#[Route('/api/file-validation')]
class FileValidationController extends AbstractController
{
    public function __construct(
        private readonly FileValidationApplicationService $fileValidationService,
        private readonly BureauRepository $bureauRepository,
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

            /** @var User $user */
            $user = $this->getUser();

            // Déléguer à l'application service
            $result = $this->fileValidationService->uploadAndValidateFile(
                $uploadedFile,
                (int)$bureauId,
                $declarationPeriod,
                $user
            );

            return $this->json($result);

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors du traitement du fichier', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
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

            $filters = [
                'status' => $request->query->get('status'),
                'period' => $request->query->get('period'),
                'limit' => $request->query->get('limit', 50)
            ];

            // Déléguer à l'application service
            $result = $this->fileValidationService->getFilesList($bureau, $user, $filters);

            return $this->json($result);

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la récupération des fichiers', [
                'bureau_id' => $bureauId,
                'error' => $e->getMessage()
            ]);

            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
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
            /** @var User $user */
            $user = $this->getUser();

            // Déléguer à l'application service
            $result = $this->fileValidationService->getFileDetails($id, $user);

            return $this->json($result);

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la récupération des détails du fichier', [
                'file_id' => $id,
                'error' => $e->getMessage()
            ]);

            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Récupère les détails de validation d'un fichier
     */
    #[Route('/files/{fileId}/validation-details', name: 'file_validation_details_alt', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function getValidationDetails(int $fileId): JsonResponse
    {
        try {
            /** @var User $user */
            $user = $this->getUser();

            // Déléguer à l'application service (utilise la même méthode que getFileDetails)
            $result = $this->fileValidationService->getFileDetails($fileId, $user);

            // Extraire seulement les détails de validation
            if ($result['success']) {
                $fileData = $result['data'];
                return $this->json([
                    'success' => true,
                    'data' => [
                        'errors' => $fileData['validation_errors'] ?? [],
                        'warnings' => $fileData['validation_warnings'] ?? [],
                        'file' => [
                            'id' => $fileData['id'],
                            'filename' => $fileData['filename'],
                            'validation_status' => $fileData['validation_status'],
                            'declaration_period' => $fileData['declaration_period'],
                            'operations_count' => $fileData['operations_count'],
                            'validated_at' => $fileData['validated_at']
                        ]
                    ]
                ]);
            }

            return $this->json($result);

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la récupération des détails de validation', [
                'fileId' => $fileId,
                'error' => $e->getMessage()
            ]);

            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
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

            // Déléguer à l'application service
            $result = $this->fileValidationService->getFileStatistics($bureau, $user);

            return $this->json($result);

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la récupération des statistiques', [
                'bureau_id' => $bureauId,
                'error' => $e->getMessage()
            ]);

            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }


}
