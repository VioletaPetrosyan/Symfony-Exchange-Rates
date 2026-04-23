<?php

namespace App\Controller;

use App\Service\RateSyncService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class RateSyncController extends AbstractController
{
    public function __construct(
        private readonly RateSyncService $rateSyncService,
    ) {}

    #[Route('/api/rates/sync', name: 'api_rates_sync', methods: ['POST'])]
    public function sync(): JsonResponse
    {
        try {
            $result = $this->rateSyncService->sync();

            return $this->json([
                'success' => true,
                'synced' => $result['synced'],
                'date' => $result['date'],
            ]);
        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
