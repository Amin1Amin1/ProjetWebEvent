<?php

namespace App\Dto;

final readonly class ProjectionResult
{
    public function __construct(
        public int $estimatedRemainingSeats,
        public float $completionProbability,
        public float $estimatedFutureRevenue,
        public string $analysisMessage,
    ) {
    }
}
