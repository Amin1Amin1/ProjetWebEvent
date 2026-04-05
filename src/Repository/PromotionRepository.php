<?php

namespace App\Repository;

use App\Entity\Promotion;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Promotion>
 */
class PromotionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Promotion::class);
    }

    public function search(array $filters = [], string $sort = 'dateDebut', string $direction = 'DESC'): array
    {
        $allowedSorts = ['dateDebut', 'dateFin', 'reductionPourcentage'];
        $sort = \in_array($sort, $allowedSorts, true) ? $sort : 'dateDebut';
        $direction = 'ASC' === strtoupper($direction) ? 'ASC' : 'DESC';
        $today = new \DateTimeImmutable('today');

        $qb = $this->createQueryBuilder('p')
            ->join('p.evenement', 'e')
            ->addSelect('e');

        if (!empty($filters['event'])) {
            $qb->andWhere('p.evenement = :event')->setParameter('event', $filters['event']);
        }

        if (!empty($filters['q'])) {
            $qb->andWhere('e.titre LIKE :q')->setParameter('q', '%'.$filters['q'].'%');
        }

        if (!empty($filters['status'])) {
            if ('active' === $filters['status']) {
                $qb
                    ->andWhere('p.dateDebut <= :today')
                    ->andWhere('p.dateFin >= :today')
                    ->setParameter('today', $today);
            } elseif ('upcoming' === $filters['status']) {
                $qb
                    ->andWhere('p.dateDebut > :today')
                    ->setParameter('today', $today);
            } elseif ('expired' === $filters['status']) {
                $qb
                    ->andWhere('p.dateFin < :today')
                    ->setParameter('today', $today);
            }
        }

        return $qb->orderBy('p.'.$sort, $direction)->getQuery()->getResult();
    }
}
