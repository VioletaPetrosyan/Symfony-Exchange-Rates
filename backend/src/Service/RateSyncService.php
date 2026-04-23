<?php

namespace App\Service;

use App\Entity\Currency;
use App\Entity\CurrencyRate;
use App\Repository\CurrencyRepository;
use App\Repository\CurrencyRateRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class RateSyncService
{
    public function __construct(
        private readonly CbrXmlParser $cbrXmlParser,
        private readonly CurrencyRepository $currencyRepository,
        private readonly CurrencyRateRepository $currencyRateRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly WidgetCacheService $cacheService,
        private readonly LoggerInterface $logger,
        private readonly string $cbrUrl,
    ) {}

    /**
     * Sync rates for all enabled currencies.
     * @return array{synced: int, date: string}
     */
    public function sync(?\DateTimeImmutable $date = null): array
    {
        $data = $this->cbrXmlParser->fetch($date);
        $rateDate = $data['date'];
        $cbrCurrencies = $data['currencies'];

        $enabledCurrencies = $this->currencyRepository->findEnabledForImport();
        $synced = 0;

        foreach ($enabledCurrencies as $currency) {
            $charCode = $currency->getCharCode();

            if (!isset($cbrCurrencies[$charCode])) {
                $this->logger->warning("Currency {$charCode} not found in CBR response");
                continue;
            }

            $cbrData = $cbrCurrencies[$charCode];
            $this->upsertRate($currency, $rateDate, $cbrData->nominal, $cbrData->value);
            $synced++;
        }

        $this->entityManager->flush();
        $this->cacheService->invalidate();

        $this->logger->info("Synced {$synced} currency rates for {$rateDate->format('Y-m-d')}");

        return [
            'synced' => $synced,
            'date' => $rateDate->format('Y-m-d'),
        ];
    }

    private function upsertRate(
        Currency $currency,
        \DateTimeImmutable $date,
        int $nominal,
        float $value,
    ): void {
        $existing = $this->currencyRateRepository->findByCurrencyAndDate($currency, $date);

        $normalizedValue = $nominal > 0 ? round($value / $nominal, 6) : 0;
        $valueStr = number_format($value, 6, '.', '');
        $normalizedStr = number_format($normalizedValue, 6, '.', '');

        if ($existing !== null) {
            $existing->setNominal($nominal);
            $existing->setValue($valueStr);
            $existing->setNormalizedValue($normalizedStr);
            return;
        }

        $rate = new CurrencyRate();
        $rate->setCurrency($currency);
        $rate->setRateDate($date);
        $rate->setNominal($nominal);
        $rate->setValue($valueStr);
        $rate->setNormalizedValue($normalizedStr);

        $this->entityManager->persist($rate);
    }
}
