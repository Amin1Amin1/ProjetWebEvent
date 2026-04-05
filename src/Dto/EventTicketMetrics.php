<?php

namespace App\Dto;

final readonly class EventTicketMetrics
{
    public function __construct(
        public int $planningPlacesRemaining,
        public int $ticketsSold,
        public int $ticketsCheckedInValidated,
        public int $ticketsPendingEntry,
        public int $impliedCapacity,
        public float $planningFillRatePercent,
        public int $totalReservationsCount,
    ) {
    }

    public function toCheckInStats(): CheckInStats
    {
        $rate = $this->ticketsSold > 0
            ? round(100 * $this->ticketsCheckedInValidated / $this->ticketsSold, 2)
            : 0.0;

        return new CheckInStats(
            $this->totalReservationsCount,
            $this->ticketsSold,
            $this->ticketsCheckedInValidated,
            $this->ticketsPendingEntry,
            $rate,
        );
    }
}
