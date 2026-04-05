<?php

namespace App\Service;

use App\Dto\CheckInStats;
use App\Dto\EventTicketMetrics;
use App\Entity\Evenement;
use App\Repository\CheckInEventRepository;
use App\Repository\ReservationEventRepository;

class TicketMetricsService
{
    public function __construct(
        private readonly PlanningService $planningService,
        private readonly ReservationEventRepository $reservationEventRepository,
        private readonly CheckInEventRepository $checkInEventRepository,
    ) {
    }

    public function buildForEvent(Evenement $evenement): EventTicketMetrics
    {
        $sold = $this->reservationEventRepository->countReservedTicketsForEvent($evenement);
        $entered = $this->checkInEventRepository->totalValidatedForEvent($evenement);
        $pending = max(0, $sold - $entered);
        $planningLeft = $this->planningService->getRemainingSeats($evenement);
        $implied = $planningLeft + $sold;
        $fillRate = $implied > 0
            ? round(100 * ($implied - $planningLeft) / $implied, 2)
            : 0.0;

        return new EventTicketMetrics(
            $planningLeft,
            $sold,
            $entered,
            $pending,
            $implied,
            $fillRate,
            count($evenement->getReservations()),
        );
    }

    public function buildCheckInStats(Evenement $evenement): CheckInStats
    {
        return $this->buildForEvent($evenement)->toCheckInStats();
    }

    /**
     * Une ligne par date de session (planning) : places planning restantes + vendues ce jour = capacité implicite cohérente.
     *
     * @return list<array{date: \DateTimeImmutable, planning_remaining: int, sold_for_date: int, implied_capacity: int}>
     */
    public function buildPerSessionDateBreakdown(Evenement $evenement): array
    {
        $seen = [];
        $rows = [];

        foreach ($evenement->getPlanningEvents() as $session) {
            $ds = $session->getDateSession();
            if (!$ds) {
                continue;
            }

            $key = $ds->format('Y-m-d');
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            $day = \DateTimeImmutable::createFromInterface($ds)->setTime(0, 0, 0);
            $planningRem = $this->planningService->getRemainingSeatsForDate($evenement, $day);
            $sold = $this->reservationEventRepository->sumQuantiteForEventSessionDate($evenement, $day);

            $rows[] = [
                'date' => $day,
                'planning_remaining' => $planningRem,
                'sold_for_date' => $sold,
                'implied_capacity' => $planningRem + $sold,
            ];
        }

        usort($rows, static fn (array $a, array $b): int => $a['date'] <=> $b['date']);

        return $rows;
    }

    /**
     * @return array<string, array{date: \DateTimeImmutable, planning_remaining: int, sold_for_date: int, implied_capacity: int}>
     */
    public function buildSessionBreakdownByDateKey(Evenement $evenement): array
    {
        $indexed = [];
        foreach ($this->buildPerSessionDateBreakdown($evenement) as $row) {
            $indexed[$row['date']->format('Y-m-d')] = $row;
        }

        return $indexed;
    }
}
