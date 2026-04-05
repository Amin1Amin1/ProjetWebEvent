<?php

namespace App\Repository;

use App\Entity\Evenement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Evenement>
 */
class EvenementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Evenement::class);
    }

    public function searchAndSort(array $filters = [], string $sort = 'dateEvenement', string $direction = 'ASC'): array
    {
        $filters = $this->normalizeSearchFilters($filters);

        $allowedSorts = ['dateEvenement', 'prix', 'titre'];
        $sort = \in_array($sort, $allowedSorts, true) ? $sort : 'dateEvenement';
        $direction = 'DESC' === strtoupper($direction) ? 'DESC' : 'ASC';

        $qb = $this->createQueryBuilder('e');

        if (!empty($filters['q'])) {
            $qb->andWhere('e.titre LIKE :q OR e.description LIKE :q')
                ->setParameter('q', '%'.$filters['q'].'%');
        }

        if (!empty($filters['category'])) {
            $qb->andWhere('e.categorie = :category')
                ->setParameter('category', $filters['category']);
        }

        if (!empty($filters['date'])) {
            $qb->andWhere('e.dateEvenement = :date')
                ->setParameter('date', $filters['date']);
        }

        if (isset($filters['maxPrice']) && '' !== $filters['maxPrice']) {
            $qb->andWhere('e.prix <= :maxPrice')
                ->setParameter('maxPrice', $filters['maxPrice']);
        }

        return $qb
            ->orderBy('e.'.$sort, $direction)
            ->getQuery()
            ->getResult();
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array<string, mixed>
     */
    private function normalizeSearchFilters(array $filters): array
    {
        if (!empty($filters['q']) && \is_string($filters['q'])) {
            $filters['q'] = mb_substr(trim($filters['q']), 0, 200);
        }

        if (!empty($filters['category']) && \is_string($filters['category'])) {
            $filters['category'] = mb_substr(trim($filters['category']), 0, 50);
            $allowed = $this->findDistinctCategories();
            if ('' === $filters['category'] || !\in_array($filters['category'], $allowed, true)) {
                unset($filters['category']);
            }
        }

        if (!empty($filters['date']) && \is_string($filters['date'])) {
            $d = \DateTimeImmutable::createFromFormat('Y-m-d', $filters['date']);
            if (!$d instanceof \DateTimeImmutable || $d->format('Y-m-d') !== $filters['date']) {
                unset($filters['date']);
            }
        }

        if (isset($filters['maxPrice']) && '' !== $filters['maxPrice']) {
            if (!is_numeric($filters['maxPrice'])) {
                unset($filters['maxPrice']);
            } else {
                $filters['maxPrice'] = min((float) $filters['maxPrice'], 999999.99);
            }
        }

        return $filters;
    }

    /**
     * Événements avec places au planning, hors un id (ex. bonus > 200 €).
     *
     * @return list<Evenement>
     */
    public function findEventsEligibleForRouletteExcluding(int $excludeEventId): array
    {
        $list = $this->createQueryBuilder('e')
            ->join('e.planningEvents', 'p')
            ->andWhere('p.placesRestantes > 0')
            ->andWhere('UPPER(p.etat) != :annule')
            ->andWhere('e.id != :excl')
            ->setParameter('annule', 'ANNULE')
            ->setParameter('excl', $excludeEventId)
            ->getQuery()
            ->getResult();

        return $this->uniqueEventsById($list);
    }

    /**
     * Événements catégorie T1, prix 0, avec au moins une session encore disponible.
     *
     * @return list<Evenement>
     */
    public function findTierOneFreeEventsWithAvailability(int $excludeEventId): array
    {
        $list = $this->createQueryBuilder('e')
            ->join('e.planningEvents', 'p')
            ->andWhere('e.categorie = :t1')
            ->andWhere('e.prix = 0')
            ->andWhere('p.placesRestantes > 0')
            ->andWhere('UPPER(p.etat) != :annule')
            ->andWhere('e.id != :excl')
            ->setParameter('t1', 'T1')
            ->setParameter('annule', 'ANNULE')
            ->setParameter('excl', $excludeEventId)
            ->getQuery()
            ->getResult();

        return $this->uniqueEventsById($list);
    }

    /**
     * @param list<mixed> $list
     *
     * @return list<Evenement>
     */
    private function uniqueEventsById(array $list): array
    {
        $unique = [];
        foreach ($list as $ev) {
            if ($ev instanceof Evenement && null !== $ev->getId()) {
                $unique[$ev->getId()] = $ev;
            }
        }

        return array_values($unique);
    }

    /**
     * Recommandation catalogue : même catégorie prioritaire, puis proximité de prix (sans nouvelle table).
     *
     * @return list<Evenement>
     */
    public function findSimilarToEvent(Evenement $event, int $limit = 4): array
    {
        $selfId = $event->getId();
        if (null === $selfId) {
            return [];
        }

        $candidates = $this->createQueryBuilder('e')
            ->where('e.id != :self')
            ->setParameter('self', $selfId)
            ->orderBy('e.dateEvenement', 'ASC')
            ->setMaxResults(120)
            ->getQuery()
            ->getResult();

        $cat = (string) ($event->getCategorie() ?? '');
        $refPrice = $event->getPrix();

        $score = static function (Evenement $e) use ($cat, $refPrice): float {
            $s = 0.0;
            if ('' !== $cat && $e->getCategorie() === $cat) {
                $s += 100.0;
            }
            $s -= abs($e->getPrix() - $refPrice);

            return $s;
        };

        usort($candidates, static fn (Evenement $a, Evenement $b): int => $score($b) <=> $score($a));

        return \array_slice($candidates, 0, $limit);
    }

    /**
     * @return list<Evenement>
     */
    public function findConciergeCatalog(int $max = 100): array
    {
        return $this->createQueryBuilder('e')
            ->orderBy('e.dateEvenement', 'ASC')
            ->setMaxResults($max)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<string>
     */
    public function findDistinctCategories(): array
    {
        $rows = $this->createQueryBuilder('e')
            ->select('e.categorie')
            ->distinct()
            ->andWhere('e.categorie IS NOT NULL')
            ->andWhere('e.categorie != :empty')
            ->setParameter('empty', '')
            ->orderBy('e.categorie', 'ASC')
            ->getQuery()
            ->getScalarResult();

        $out = [];
        foreach ($rows as $row) {
            $c = $row['categorie'] ?? null;
            if (\is_string($c) && '' !== $c) {
                $out[] = $c;
            }
        }

        return array_values(array_unique($out));
    }
}
