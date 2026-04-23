<?php

namespace App\Controller;

use App\Service\WidgetService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/widget')]
class WidgetController extends AbstractController
{
    public function __construct(
        private readonly WidgetService $widgetService,
    ) {}

    #[Route('/rates', name: 'api_widget_rates', methods: ['GET'])]
    public function rates(): JsonResponse
    {
        $data = $this->widgetService->getWidgetData();

        return $this->json($data);
    }
}
