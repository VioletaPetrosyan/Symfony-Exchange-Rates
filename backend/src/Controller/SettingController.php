<?php

namespace App\Controller;

use App\Repository\SettingRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/settings')]
class SettingController extends AbstractController
{
    public function __construct(
        private readonly SettingRepository $settingRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {}

    #[Route('', name: 'api_settings_list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $settings = $this->settingRepository->findAll();

        $data = [];
        foreach ($settings as $setting) {
            $data[$setting->getKey()] = $setting->getValue();
        }

        return $this->json($data);
    }

    #[Route('', name: 'api_settings_update', methods: ['PATCH'])]
    public function update(Request $request): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);

        if ($payload === null || !is_array($payload)) {
            return $this->json(['error' => 'Invalid JSON'], Response::HTTP_BAD_REQUEST);
        }

        $allowedKeys = ['widget_refresh_interval'];
        $updated = [];

        foreach ($payload as $key => $value) {
            if (!in_array($key, $allowedKeys, true)) {
                continue;
            }

            $setting = $this->settingRepository->findByKey($key);
            if ($setting === null) {
                continue;
            }

            $setting->setValue((string) $value);
            $updated[$key] = $value;
        }

        $this->entityManager->flush();

        return $this->json(['updated' => $updated]);
    }
}
