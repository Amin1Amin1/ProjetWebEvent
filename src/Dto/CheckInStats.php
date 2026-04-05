<?php

namespace App\Dto;

final readonly class CheckInStats
{
    public function __construct(
        public int $totalReservations,
        public int $totalTicketsReserves,
        public int $totalTicketsEntres,
        public int $totalTicketsRestants,
        public float $tauxPresence,
    ) {
    }
}
