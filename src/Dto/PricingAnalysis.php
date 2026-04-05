<?php

namespace App\Dto;

use App\Enum\PricingRecommendationStatus;

final readonly class PricingAnalysis
{
    public function __construct(
        public float $recommendedPrice,
        public string $confidenceLevel,
        public string $reasoning,
        public float $estimatedRevenueImpact,
        public PricingRecommendationStatus $status,
    ) {
    }
}
