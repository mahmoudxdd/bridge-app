<?php

namespace App\Controller;

use App\Entity\User;
use App\Applications\OperationApp\Services\OperationApplicationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Psr\Log\LoggerInterface;

#[Route('/api/operations', name: 'api_operations_')]
class OperationController extends AbstractController
{
    public function __construct(
        private readonly OperationApplicationService $operationApplicationService,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Créer une nouvelle opération
     */
    #[Route('/create', name: 'create', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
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

            /** @var User $user */
            $user = $this->getUser();

            // Déléguer à l'application service
            $result = $this->operationApplicationService->createOperation($data, $user);

            return $this->json($result, Response::HTTP_CREATED);

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la création de l\'opération', [
                'error' => $e->getMessage(),
                'user_id' => $this->getUser()?->getId()
            ]);

            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
