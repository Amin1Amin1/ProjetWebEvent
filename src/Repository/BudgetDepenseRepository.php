<?php

namespace App\Repository;

use App\Entity\BudgetDepense;
use App\Entity\Evenement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<BudgetDepense>
 */
class BudgetDepenseRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BudgetDepense::class);
    }

    public function totalForEvent(Evenement $evenement): float
    {
        return (float) $this->createQueryBuilder('d')
            ->select('COALESCE(SUM(d.montant), 0)')
            ->andWhere('d.evenement = :event')
            ->setParameter('event', $evenement)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
