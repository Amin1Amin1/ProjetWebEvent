<?php

namespace App\Service;

use App\Dto\BudgetOverview;
use App\Dto\CheckInStats;
use App\Entity\Evenement;
use App\Repository\EvenementRepository;
use Doctrine\DBAL\Exception;

class EventService
{
    public function __construct(
        private readonly EvenementRepository $eventRepository,
        private readonly PlanningService $planningService,
        private readonly BudgetService $budgetService,
        private readonly PromotionService $promotionService,
        private readonly TicketMetricsService $ticketMetricsService,
    ) {
    }

    public function search(array $filters = [], string $sort = 'dateEvenement', string $direction = 'ASC'): array
    {
        return $this->eventRepository->searchAndSort($filters, $sort, $direction);
    }

    public function buildDetail(Evenement $evenement): array
    {
        try {
            $budget = $this->budgetService->buildOverview($evenement);
        } catch (Exception) {
            $budget = new BudgetOverview(
                $evenement->getBudgetPrevisionnel(),
                0.0,
                0.0,
                $evenement->getBudgetPrevisionnel(),
                null,
                null,
                false,
                'Budget indisponible avec la base actuelle'
            );
        }

        try {
            $ticketMetrics = $this->ticketMetricsService->buildForEvent($evenement);
            $checkInStats = $ticketMetrics->toCheckInStats();
        } catch (Exception) {
            $ticketMetrics = null;
            $checkInStats = new CheckInStats(0, 0, 0, 0, 0.0);
        }

        try {
            $sessionBreakdown = $this->ticketMetricsService->buildSessionBreakdownByDateKey($evenement);
        } catch (Exception) {
            $sessionBreakdown = [];
        }

        return [
            'event' => $evenement,
            'capacity' => $ticketMetrics?->impliedCapacity ?? $this->planningService->getTotalCapacity($evenement),
            'remaining' => $ticketMetrics?->planningPlacesRemaining ?? $this->planningService->getRemainingSeats($evenement),
            'fill_rate' => $ticketMetrics?->planningFillRatePercent ?? $this->planningService->getFillRate($evenement),
            'budget' => $budget,
            'checkin_stats' => $checkInStats,
            'ticket_metrics' => $ticketMetrics,
            'session_breakdown' => $sessionBreakdown,
            'best_promotion' => $this->promotionService->getBestPromotionForBooking($evenement),
            'similar_events' => $this->eventRepository->findSimilarToEvent($evenement, 4),
        ];
    }
}
