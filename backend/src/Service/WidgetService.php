<?php

namespace App\Service;

use App\DTO\WidgetRateData;
use App\Repository\CurrencyRateRepository;
use App\Repository\CurrencyRepository;
use App\Repository\SettingRepository;

class WidgetService
{
    public function __construct(
        private readonly CurrencyRepository $currencyRepository,
        private readonly CurrencyRateRepository $currencyRateRepository,
        private readonly SettingRepository $settingRepository,
        private readonly WidgetCacheService $cacheService,
    ) {}

    /**
     * @return array{rates: array<array<string, mixed>>, refresh_interval: int}
     */
    public function getWidgetData(): array
    {
        $cached = $this->cacheService->get();
        if ($cached !== null) {
            return $cached;
        }

        $data = $this->buildWidgetData();
        $this->cacheService->set($data);

        return $data;
    }

    /**
     * @return array{rates: array<array<string, mixed>>, refresh_interval: int}
     */
    private function buildWidgetData(): array
    {
        $today = new \DateTimeImmutable('today');
        $yesterday = $today->modify('-1 day');

        $widgetCurrencies = $this->currencyRepository->findEnabledForWidget();
        if (empty($widgetCurrencies)) {
            return ['rates' => [], 'refresh_interval' => $this->getRefreshInterval()];
        }

        $currencyIds = array_map(fn($c) => $c->getId(), $widgetCurrencies);

        $todayRates = $this->currencyRateRepository->findRatesForCurrenciesOnDate($currencyIds, $today);
        $yesterdayRates = $this->currencyRateRepository->findRatesForCurrenciesOnDate($currencyIds, $yesterday);

        $rates = [];
        foreach ($widgetCurrencies as $currency) {
            $currentRate = $todayRates[$currency->getId()] ?? null;
            if ($currentRate === null) {
                continue;
            }

            $previousRate = $yesterdayRates[$currency->getId()] ?? null;
            $previousNormalized = $previousRate?->getNormalizedValue();

            $currentNormalized = (float) $currentRate->getNormalizedValue();
            $prevNormalized = $previousNormalized !== null ? (float) $previousNormalized : null;

            $difference = null;
            $differencePercent = null;
            $trend = 'same';

            if ($prevNormalized !== null) {
                $diff = $currentNormalized - $prevNormalized;
                $difference = number_format($diff, 6, '.', '');
                $differencePercent = $prevNormalized != 0
                    ? number_format(($diff / $prevNormalized) * 100, 4, '.', '')
                    : '0.0000';

                if ($diff > 0.000001) {
                    $trend = 'up';
                } elseif ($diff < -0.000001) {
                    $trend = 'down';
                }
            }

            $rates[] = new WidgetRateData(
                code: $currency->getCharCode(),
                name: $currency->getName(),
                nominal: $currentRate->getNominal(),
                value: $currentRate->getValue(),
                normalizedValue: $currentRate->getNormalizedValue(),
                previousDayValue: $previousNormalized,
                difference: $difference,
                differencePercent: $differencePercent,
                trend: $trend,
                updatedAt: $currentRate->getUpdatedAt()->format('c'),
            );
        }

        return [
            'rates' => array_map(fn(WidgetRateData $r) => $r->toArray(), $rates),
            'refresh_interval' => $this->getRefreshInterval(),
        ];
    }

    private function getRefreshInterval(): int
    {
        $val = $this->settingRepository->getValueByKey('widget_refresh_interval', '60');

        return max(5, (int) $val);
    }
}
