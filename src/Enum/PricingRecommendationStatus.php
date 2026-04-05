<?php

namespace App\Enum;

enum PricingRecommendationStatus: string
{
    case OPTIMIZE_UP = 'OPTIMIZE_UP';
    case OPTIMIZE_DOWN = 'OPTIMIZE_DOWN';
    case MAINTAIN = 'MAINTAIN';
}
