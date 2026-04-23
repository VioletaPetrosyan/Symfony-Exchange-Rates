<?php

namespace App\Repository;

use App\Entity\Currency;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Currency>
 */
class CurrencyRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Currency::class);
    }

    /** @return Currency[] */
    public function findEnabledForImport(): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.isEnabledForImport = :enabled')
            ->setParameter('enabled', true)
            ->getQuery()
            ->getResult();
    }

    /** @return Currency[] */
    public function findEnabledForWidget(): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.isEnabledForWidget = :enabled')
            ->setParameter('enabled', true)
            ->getQuery()
            ->getResult();
    }

    public function findByCharCode(string $charCode): ?Currency
    {
        return $this->findOneBy(['charCode' => $charCode]);
    }
}
