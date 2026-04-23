<?php

namespace App\Service;

use App\Entity\Currency;
use App\Entity\Setting;
use App\Repository\CurrencyRepository;
use App\Repository\SettingRepository;
use Doctrine\ORM\EntityManagerInterface;

class DatabaseSeeder
{
    private const DEFAULT_CURRENCIES = [
        ['code' => 'R01235', 'charCode' => 'USD', 'name' => 'Доллар США', 'nominal' => 1],
        ['code' => 'R01239', 'charCode' => 'EUR', 'name' => 'Евро', 'nominal' => 1],
        ['code' => 'R01035', 'charCode' => 'GBP', 'name' => 'Фунт стерлингов Соединенного королевства', 'nominal' => 1],
        ['code' => 'R01375', 'charCode' => 'CNY', 'name' => 'Китайский юань', 'nominal' => 1],
        ['code' => 'R01820', 'charCode' => 'JPY', 'name' => 'Японских иен', 'nominal' => 100],
        ['code' => 'R01335', 'charCode' => 'KZT', 'name' => 'Казахстанских тенге', 'nominal' => 100],
        ['code' => 'R01090B', 'charCode' => 'BYN', 'name' => 'Белорусский рубль', 'nominal' => 1],
        ['code' => 'R01700J', 'charCode' => 'TRY', 'name' => 'Турецких лир', 'nominal' => 10],
    ];

    private const DEFAULT_SETTINGS = [
        'widget_refresh_interval' => '60',
    ];

    public function __construct(
        private readonly CurrencyRepository $currencyRepository,
        private readonly SettingRepository $settingRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function seed(): array
    {
        $results = ['currencies' => 0, 'settings' => 0];

        foreach (self::DEFAULT_CURRENCIES as $currencyData) {
            $existing = $this->currencyRepository->findOneBy(['charCode' => $currencyData['charCode']]);
            if ($existing !== null) {
                continue;
            }

            $currency = new Currency();
            $currency->setCode($currencyData['code']);
            $currency->setCharCode($currencyData['charCode']);
            $currency->setName($currencyData['name']);
            $currency->setNominal($currencyData['nominal']);
            $currency->setIsEnabledForImport(true);
            $currency->setIsEnabledForWidget(true);

            $this->entityManager->persist($currency);
            $results['currencies']++;
        }

        foreach (self::DEFAULT_SETTINGS as $key => $value) {
            $existing = $this->settingRepository->findByKey($key);
            if ($existing !== null) {
                continue;
            }

            $setting = new Setting();
            $setting->setKey($key);
            $setting->setValue($value);

            $this->entityManager->persist($setting);
            $results['settings']++;
        }

        $this->entityManager->flush();

        return $results;
    }
}
