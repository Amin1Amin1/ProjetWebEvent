<?php

namespace App\Repository;

use App\Entity\PlanningEvent;
use App\Enum\PlanningStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PlanningEvent>
 */
class PlanningEventRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PlanningEvent::class);
    }

    public function filterBy(array $filters = [], string $sort = 'dateSession', string $direction = 'ASC'): array
    {
        $allowedSorts = ['dateSession', 'heureDebut', 'placesRestantes'];
        $sort = \in_array($sort, $allowedSorts, true) ? $sort : 'dateSession';
        $direction = 'DESC' === strtoupper($direction) ? 'DESC' : 'ASC';

        $qb = $this->createQueryBuilder('p')
            ->join('p.evenement', 'e')
            ->addSelect('e');

        if (!empty($filters['event'])) {
            $qb->andWhere('p.evenement = :event')->setParameter('event', $filters['event']);
        }

        if (!empty($filters['status']) && \is_string($filters['status'])
            && \in_array($filters['status'], PlanningStatus::validationChoices(), true)) {
            $qb->andWhere('p.etat = :status')->setParameter('status', $filters['status']);
        }

        return $qb->orderBy('p.'.$sort, $direction)->getQuery()->getResult();
    }
}
