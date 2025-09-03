<?php

namespace App\Controller;

use App\Applications\PublicBctApp\Services\PublicBctApplicationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Psr\Log\LoggerInterface;

#[Route('/api/public/bct', name: 'api_public_bct_')]
class PublicBctController extends AbstractController
{
    public function __construct(
        private readonly PublicBctApplicationService $publicBctService,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Get example monthly declarations from database in BCT hierarchical format (Public endpoint)
     */
    #[Route('/examples', name: 'examples', methods: ['GET'])]
    public function getExampleDeclarations(Request $request): JsonResponse
    {
        try {
            // Get filtering parameters
            $filters = [
                'bureau_code' => $request->query->get('bureau_code'),
                'declaration_period' => $request->query->get('declaration_period'),
                'operation_type' => $request->query->get('operation_type'),
                'year' => $request->query->get('year'),
                'month' => $request->query->get('month'),
                'date_from' => $request->query->get('date_from'),
                'date_to' => $request->query->get('date_to')
            ];

            // Remove null filters
            $filters = array_filter($filters, function($value) {
                return $value !== null && $value !== '';
            });

            // Déléguer à l'application service
            $result = $this->publicBctService->getExampleDeclarations($filters);

            return $this->json($result);

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la récupération des déclarations publiques', [
                'error' => $e->getMessage(),
                'filters' => $filters ?? []
            ]);

            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des déclarations: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
