<?php

namespace App\Controller;

use App\Applications\DeclarationValidationApp\Services\DeclarationValidationApplicationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Response;
use Psr\Log\LoggerInterface;

#[Route('/api/declaration')]
class DeclarationValidationController extends AbstractController
{
    public function __construct(
        private readonly DeclarationValidationApplicationService $declarationValidationService,
        private readonly LoggerInterface $logger
    ) {}

    #[Route('/validate', name: 'declaration_validate', methods: ['POST'])]
    public function validateDeclaration(Request $request): JsonResponse
    {
        try {
            // Récupérer le contenu JSON
            $content = $request->getContent();

            if (empty($content)) {
                return new JsonResponse([
                    'is_valid' => false,
                    'errors' => [
                        [
                            'field' => 'request_body',
                            'message' => 'Le corps de la requête est vide.'
                        ]
                    ]
                ], Response::HTTP_BAD_REQUEST);
            }

            // Décoder le JSON
            $data = json_decode($content, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                return new JsonResponse([
                    'is_valid' => false,
                    'errors' => [
                        [
                            'field' => 'json_format',
                            'message' => 'Format JSON invalide: ' . json_last_error_msg()
                        ]
                    ]
                ], Response::HTTP_BAD_REQUEST);
            }

            // Déléguer à l'application service
            $validationResult = $this->declarationValidationService->validateDeclarationData($data);

            return new JsonResponse($validationResult);

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la validation de déclaration', [
                'error' => $e->getMessage()
            ]);

            return new JsonResponse([
                'is_valid' => false,
                'errors' => [
                    [
                        'field' => 'system_error',
                        'message' => 'Erreur système: ' . $e->getMessage()
                    ]
                ]
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/validate-file', name: 'declaration_validate_file', methods: ['POST'])]
    public function validateDeclarationFile(Request $request): JsonResponse
    {
        try {
            $uploadedFile = $request->files->get('declaration_file');

            if (!$uploadedFile) {
                return new JsonResponse([
                    'is_valid' => false,
                    'errors' => [
                        [
                            'field' => 'file',
                            'message' => 'Aucun fichier fourni.'
                        ]
                    ]
                ], Response::HTTP_BAD_REQUEST);
            }

            // Déléguer à l'application service
            $validationResult = $this->declarationValidationService->validateDeclarationFile($uploadedFile);

            return new JsonResponse($validationResult);

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la validation du fichier de déclaration', [
                'error' => $e->getMessage(),
                'filename' => $uploadedFile?->getClientOriginalName()
            ]);

            return new JsonResponse([
                'is_valid' => false,
                'errors' => [
                    [
                        'field' => 'system_error',
                        'message' => 'Erreur système: ' . $e->getMessage()
                    ]
                ]
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
