<?php

namespace App\Service;

use App\Entity\Evenement;
use App\Repository\EvenementRepository;
use App\Repository\ReservationEventRepository;

/**
 * Métier avancé : synthèses multi-événements (pas d’IA) pour le pilotage.
 */
final class AdvancedMetierService
{
    public function __construct(
        private readonly ReservationEventRepository $reservationRepository,
        private readonly EvenementRepository $evenementRepository,
        private readonly PlanningService $planningService,
        private readonly PromotionService $promotionService,
    ) {
    }

    /**
     * @return array{
     *     global: array{revenue: float, tickets: int, reservations: int},
     *     by_category: list<array{category: string, revenue: float, tickets: int, reservations: int}>,
     *     top_events: list<array<string, mixed>>,
     *     at_risk: list<array{event: Evenement, fill_rate: float, jours_avant: int, places_restantes: int, prix: float, promo: bool}>,
     *     upcoming_count: int
     * }
     */
    public function buildDashboard(): array
    {
        $today = new \DateTimeImmutable('today');
        $global = $this->reservationRepository->getGlobalTotals();
        $byCategory = $this->reservationRepository->aggregateByEventCategory();
        $topEvents = $this->reservationRepository->findByEventGrouped();

        $upcoming = $this->evenementRepository->createQueryBuilder('e')
            ->where('e.dateEvenement >= :d')
            ->setParameter('d', $today)
            ->orderBy('e.dateEvenement', 'ASC')
            ->getQuery()
            ->getResult();

        $atRisk = [];
        foreach ($upcoming as $event) {
            if (!$event instanceof Evenement) {
                continue;
            }
            $fill = $this->planningService->getFillRate($event);
            $jours = max(0, (int) $today->diff(\DateTimeImmutable::createFromInterface($event->getDateEvenement()))->format('%r%a'));
            if ($fill < 50.0 && $jours <= 30) {
                $atRisk[] = [
                    'event' => $event,
                    'fill_rate' => $fill,
                    'jours_avant' => $jours,
                    'places_restantes' => $this->planningService->getRemainingSeats($event),
                    'prix' => $event->getPrix(),
                    'promo' => null !== $this->promotionService->getBestActivePromotion($event),
                ];
            }
        }

        usort($atRisk, static function (array $a, array $b): int {
            return $a['jours_avant'] <=> $b['jours_avant'];
        });

        return [
            'global' => $global,
            'by_category' => $byCategory,
            'top_events' => $topEvents,
            'at_risk' => array_slice($atRisk, 0, 12),
            'upcoming_count' => \count($upcoming),
        ];
    }
}
