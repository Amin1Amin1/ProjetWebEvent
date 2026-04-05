<?php

namespace App\Repository;

use App\Entity\CheckInEvent;
use App\Entity\Evenement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CheckInEvent>
 */
class CheckInEventRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CheckInEvent::class);
    }

    public function totalValidatedForEvent(Evenement $evenement): int
    {
        return (int) $this->createQueryBuilder('c')
            ->select('COALESCE(SUM(c.quantiteCheckIn), 0)')
            ->andWhere('c.evenement = :event')
            ->andWhere('c.statut = :status')
            ->setParameter('event', $evenement)
            ->setParameter('status', 'VALIDE')
            ->getQuery()
            ->getSingleScalarResult();
    }
}
