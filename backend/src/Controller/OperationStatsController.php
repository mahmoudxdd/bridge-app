<?php

namespace App\Controller;

use App\Entity\Operation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/operation-stats', name: 'api_operation_stats_')]
class OperationStatsController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager
    ) {}

    /**
     * Retourne les opérations d'un bureau avec un total en dinars calculé à la volée
     */
    #[Route('/by-bureau/{bureauId}', name: 'by_bureau', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function getStatsByBureau(int $bureauId, Request $request): JsonResponse
    {
        $currencyFilter = $request->query->get('currency');

        $qb = $this->entityManager->createQueryBuilder();
        $qb->select('o')
            ->from(Operation::class, 'o')
            ->where('o.bureau = :bureauId')
            ->setParameter('bureauId', $bureauId);

        if ($currencyFilter) {
            $qb->andWhere('o.currencyCode = :currency')
                ->setParameter('currency', $currencyFilter);
        }

        $operations = $qb->getQuery()->getResult();

        $totalDinar = 0;
        $totalByType = [];
        foreach ($operations as $operation) {
            $countervalue = (float) $operation->getDinarCounterValue();
            $totalDinar += $countervalue;

            $type = $operation->getOperationType();
            if (!isset($totalByType[$type])) {
                $totalByType[$type] = 0;
            }
            $totalByType[$type] += $countervalue;
        }

        return $this->json([
            'total_dinar_countervalue' => $totalDinar,
            'total_by_operation_type' => $totalByType,
            'operations' => $operations,
        ]);
    }
}
