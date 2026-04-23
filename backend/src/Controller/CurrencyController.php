<?php

namespace App\Controller;

use App\Repository\CurrencyRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/currencies')]
class CurrencyController extends AbstractController
{
    public function __construct(
        private readonly CurrencyRepository $currencyRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {}

    #[Route('', name: 'api_currencies_list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $currencies = $this->currencyRepository->findAll();

        $data = array_map(fn($c) => [
            'id' => $c->getId(),
            'code' => $c->getCode(),
            'char_code' => $c->getCharCode(),
            'name' => $c->getName(),
            'nominal' => $c->getNominal(),
            'is_enabled_for_import' => $c->isEnabledForImport(),
            'is_enabled_for_widget' => $c->isEnabledForWidget(),
            'created_at' => $c->getCreatedAt()->format('c'),
            'updated_at' => $c->getUpdatedAt()->format('c'),
        ], $currencies);

        return $this->json($data);
    }

    #[Route('/{id}', name: 'api_currencies_update', methods: ['PATCH'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $currency = $this->currencyRepository->find($id);

        if ($currency === null) {
            return $this->json(['error' => 'Currency not found'], Response::HTTP_NOT_FOUND);
        }

        $payload = json_decode($request->getContent(), true);

        if ($payload === null) {
            return $this->json(['error' => 'Invalid JSON'], Response::HTTP_BAD_REQUEST);
        }

        if (array_key_exists('is_enabled_for_import', $payload)) {
            $currency->setIsEnabledForImport((bool) $payload['is_enabled_for_import']);
        }

        if (array_key_exists('is_enabled_for_widget', $payload)) {
            $currency->setIsEnabledForWidget((bool) $payload['is_enabled_for_widget']);
        }

        $this->entityManager->flush();

        return $this->json([
            'id' => $currency->getId(),
            'code' => $currency->getCode(),
            'char_code' => $currency->getCharCode(),
            'name' => $currency->getName(),
            'nominal' => $currency->getNominal(),
            'is_enabled_for_import' => $currency->isEnabledForImport(),
            'is_enabled_for_widget' => $currency->isEnabledForWidget(),
            'updated_at' => $currency->getUpdatedAt()->format('c'),
        ]);
    }
}
