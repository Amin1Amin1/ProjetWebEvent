<?php

namespace App\Service;

use App\Entity\Evenement;
use App\Entity\Promotion;

class PromotionService
{
    public function getBestPromotionForBooking(Evenement $evenement): ?Promotion
    {
        $bestPromotion = null;

        foreach ($this->resolvePromotionDates($evenement) as $date) {
            $promotion = $this->getBestActivePromotion($evenement, $date);

            if (!$promotion) {
                continue;
            }

            if (null === $bestPromotion || $promotion->getReductionPourcentage() > $bestPromotion->getReductionPourcentage()) {
                $bestPromotion = $promotion;
            }
        }

        return $bestPromotion;
    }

    public function getBestActivePromotion(Evenement $evenement, ?\DateTimeInterface $at = null): ?Promotion
    {
        $at ??= new \DateTimeImmutable();
        $bestPromotion = null;

        foreach ($evenement->getPromotions() as $promotion) {
            if (!$promotion->isActiveAt($at)) {
                continue;
            }

            if (null === $bestPromotion || $promotion->getReductionPourcentage() > $bestPromotion->getReductionPourcentage()) {
                $bestPromotion = $promotion;
            }
        }

        return $bestPromotion;
    }

    public function calculateFinalUnitPrice(float $basePrice, ?Promotion $promotion): float
    {
        $discount = $promotion?->getReductionPourcentage() ?? 0;

        return round($basePrice * ((100 - $discount) / 100), 2);
    }

    /**
     * @return list<\DateTimeInterface>
     */
    private function resolvePromotionDates(Evenement $evenement): array
    {
        $dates = [];

        if ($evenement->getDateEvenement()) {
            $dates[] = $evenement->getDateEvenement();
        }

        foreach ($evenement->getPlanningEvents() as $session) {
            if ($session->getDateSession()) {
                $dates[] = $session->getDateSession();
            }
        }

        if ([] === $dates) {
            $dates[] = new \DateTimeImmutable();
        }

        return $dates;
    }
}
