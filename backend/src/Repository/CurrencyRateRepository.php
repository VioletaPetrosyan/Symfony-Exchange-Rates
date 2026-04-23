<?php

namespace App\Repository;

use App\Entity\Currency;
use App\Entity\CurrencyRate;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CurrencyRate>
 */
class CurrencyRateRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CurrencyRate::class);
    }

    public function findByCurrencyAndDate(Currency $currency, \DateTimeImmutable $date): ?CurrencyRate
    {
        return $this->createQueryBuilder('r')
            ->where('r.currency = :currency')
            ->andWhere('r.rateDate = :date')
            ->setParameter('currency', $currency)
            ->setParameter('date', $date)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Find rates for widget currencies on a specific date.
     * @return CurrencyRate[]
     */
    public function findWidgetRatesForDate(\DateTimeImmutable $date): array
    {
        return $this->createQueryBuilder('r')
            ->join('r.currency', 'c')
            ->where('r.rateDate = :date')
            ->andWhere('c.isEnabledForWidget = :enabled')
            ->setParameter('date', $date)
            ->setParameter('enabled', true)
            ->getQuery()
            ->getResult();
    }

    /**
     * Find rates for given currencies on a specific date, indexed by currency ID.
     * @param int[] $currencyIds
     * @return array<int, CurrencyRate>
     */
    public function findRatesForCurrenciesOnDate(array $currencyIds, \DateTimeImmutable $date): array
    {
        $rates = $this->createQueryBuilder('r')
            ->where('r.rateDate = :date')
            ->andWhere('r.currency IN (:ids)')
            ->setParameter('date', $date)
            ->setParameter('ids', $currencyIds)
            ->getQuery()
            ->getResult();

        $indexed = [];
        foreach ($rates as $rate) {
            $indexed[$rate->getCurrency()->getId()] = $rate;
        }

        return $indexed;
    }
}
