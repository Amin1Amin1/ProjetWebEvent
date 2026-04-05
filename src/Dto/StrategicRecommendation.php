<?php

namespace App\Dto;

use App\Enum\RecommendationPriority;

final readonly class StrategicRecommendation
{
    public function __construct(
        public string $code,
        public string $title,
        public string $description,
        public RecommendationPriority $priority,
    ) {
    }
}
