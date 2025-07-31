<?php

namespace App\Controller;

use App\Service\DeclarationValidationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Response;

#[Route('/api/declaration')]
class DeclarationValidationController extends AbstractController
{
    private DeclarationValidationService $validationService;

    public function __construct(DeclarationValidationService $validationService)
    {
        $this->validationService = $validationService;
    }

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

            // Valider la déclaration
            $validationResult = $this->validationService->validateDeclaration($data);

            return new JsonResponse($validationResult);

        } catch (\Exception $e) {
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

            // Vérifier l'extension du fichier
            if ($uploadedFile->getClientOriginalExtension() !== 'json') {
                return new JsonResponse([
                    'is_valid' => false,
                    'errors' => [
                        [
                            'field' => 'file_extension',
                            'message' => 'Le fichier doit être au format JSON.'
                        ]
                    ]
                ], Response::HTTP_BAD_REQUEST);
            }

            // Lire le contenu du fichier
            $content = file_get_contents($uploadedFile->getPathname());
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

            // Valider la déclaration
            $validationResult = $this->validationService->validateDeclaration($data);

            return new JsonResponse($validationResult);

        } catch (\Exception $e) {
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
