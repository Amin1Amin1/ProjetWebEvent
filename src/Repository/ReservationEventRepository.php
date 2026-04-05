<?php

namespace App\Repository;

use App\Entity\Evenement;
use App\Entity\ReservationEvent;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ReservationEvent>
 */
class ReservationEventRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ReservationEvent::class);
    }

    public function findByEventGrouped(): array
    {
        return $this->createQueryBuilder('r')
            ->select('e.id AS eventId, e.titre AS eventTitle, COUNT(r.id) AS totalReservations, SUM(r.quantite) AS totalTickets, SUM(r.totalPaye) AS totalRevenue')
            ->join('r.evenement', 'e')
            ->groupBy('e.id')
            ->orderBy('totalRevenue', 'DESC')
            ->getQuery()
            ->getArrayResult();
    }

    public function countReservedTicketsForEvent(Evenement $evenement): int
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COALESCE(SUM(r.quantite), 0)')
            ->andWhere('r.evenement = :event')
            ->setParameter('event', $evenement)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function sumQuantiteForEventSessionDate(Evenement $evenement, \DateTimeInterface $sessionDate): int
    {
        $day = \DateTimeImmutable::createFromInterface($sessionDate)->setTime(0, 0, 0);
        $next = $day->modify('+1 day');

        return (int) $this->createQueryBuilder('r')
            ->select('COALESCE(SUM(r.quantite), 0)')
            ->andWhere('r.evenement = :event')
            ->andWhere('r.dateSessionChoisie >= :dayStart AND r.dateSessionChoisie < :dayEnd')
            ->setParameter('event', $evenement)
            ->setParameter('dayStart', $day)
            ->setParameter('dayEnd', $next)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countRecentReservations(Evenement $evenement, int $days = 7): int
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->andWhere('r.evenement = :event')
            ->andWhere('r.dateReservation >= :date')
            ->setParameter('event', $evenement)
            ->setParameter('date', new \DateTimeImmutable(sprintf('-%d days', $days)))
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return list<ReservationEvent>
     */
    /**
     * @return array{revenue: float, tickets: int, reservations: int}
     */
    public function getGlobalTotals(): array
    {
        $row = $this->createQueryBuilder('r')
            ->select('COALESCE(SUM(r.totalPaye), 0) AS revenue')
            ->addSelect('COALESCE(SUM(r.quantite), 0) AS tickets')
            ->addSelect('COUNT(r.id) AS res_count')
            ->getQuery()
            ->getSingleResult();

        return [
            'revenue' => (float) ($row['revenue'] ?? 0),
            'tickets' => (int) ($row['tickets'] ?? 0),
            'reservations' => (int) ($row['res_count'] ?? 0),
        ];
    }

    /**
     * @return list<array{category: string, revenue: float, tickets: int, reservations: int}>
     */
    public function aggregateByEventCategory(): array
    {
        $rows = $this->createQueryBuilder('r')
            ->select('e.categorie AS category')
            ->addSelect('COALESCE(SUM(r.totalPaye), 0) AS revenue')
            ->addSelect('COALESCE(SUM(r.quantite), 0) AS tickets')
            ->addSelect('COUNT(r.id) AS reservations')
            ->join('r.evenement', 'e')
            ->groupBy('e.categorie')
            ->orderBy('revenue', 'DESC')
            ->getQuery()
            ->getArrayResult();

        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'category' => (string) ($row['category'] ?? ''),
                'revenue' => (float) ($row['revenue'] ?? 0),
                'tickets' => (int) ($row['tickets'] ?? 0),
                'reservations' => (int) ($row['reservations'] ?? 0),
            ];
        }

        return $out;
    }

    public function findForExport(?int $eventId = null, int $max = 25000): array
    {
        $qb = $this->createQueryBuilder('r')
            ->addSelect('e')
            ->join('r.evenement', 'e')
            ->orderBy('r.dateReservation', 'DESC')
            ->setMaxResults($max);

        if (null !== $eventId && $eventId > 0) {
            $qb->andWhere('e.id = :eid')
                ->setParameter('eid', $eventId);
        }

        return $qb->getQuery()->getResult();
    }
}
