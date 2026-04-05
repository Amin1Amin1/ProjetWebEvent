<?php

namespace App\Service;

use App\Dto\StrategicRecommendation;
use App\Entity\Evenement;
use App\Enum\RecommendationPriority;

class RecommendationService
{
    public function __construct(
        private readonly PlanningService $planningService,
        private readonly PromotionService $promotionService,
        private readonly ReservationService $reservationService,
    ) {
    }

    public function analyze(Evenement $evenement): array
    {
        $recommendations = [];
        $fillRate = $this->planningService->getFillRate($evenement);
        $remainingSeats = $this->planningService->getRemainingSeats($evenement);
        $daysBeforeEvent = (int) (new \DateTimeImmutable('today'))->diff(\DateTimeImmutable::createFromInterface($evenement->getDateEvenement()))->format('%r%a');
        $activePromotion = $this->promotionService->getBestActivePromotion($evenement);
        $recentReservations = count(array_filter(
            $evenement->getReservations()->toArray(),
            static fn ($reservation) => $reservation->getDateReservation() >= new \DateTimeImmutable('-7 days')
        ));

        if (0 === $remainingSeats && $fillRate >= 100) {
            $recommendations[] = new StrategicRecommendation('NEW_SESSION', 'Ouvrir une nouvelle session', 'L\'evenement est complet. Une session supplementaire permettrait de capter la demande residuelle.', RecommendationPriority::HIGH);
        }

        if ($fillRate >= 85 && $daysBeforeEvent > 7) {
            $recommendations[] = new StrategicRecommendation('INCREASE_PRICE', 'Ajuster legerement le prix', 'Le taux de remplissage est eleve en amont de la date. Une hausse moderee peut augmenter le chiffre d\'affaires.', RecommendationPriority::MEDIUM);
        }

        if ($daysBeforeEvent <= 10 && $fillRate < 50) {
            $recommendations[] = new StrategicRecommendation('ADD_PROMO', 'Ajouter une promotion', 'La date approche avec un remplissage faible. Une offre temporaire pourrait accelerer les conversions.', RecommendationPriority::HIGH);
        }

        if ($fillRate < 45) {
            $recommendations[] = new StrategicRecommendation('EMAIL_RELAUNCH', 'Lancer une relance email', 'Le remplissage reste bas. Une campagne email ciblee peut reactiver l\'audience existante.', RecommendationPriority::MEDIUM);
        }

        if ($activePromotion && $recentReservations <= 2) {
            $recommendations[] = new StrategicRecommendation('MARKETING_STRATEGY', 'Repenser la strategie marketing', 'Une promotion est active mais la conversion reste faible. Le probleme semble venir de la visibilite ou du ciblage.', RecommendationPriority::HIGH);
        }

        if ($fillRate >= 70 && $recentReservations >= 4) {
            $recommendations[] = new StrategicRecommendation('PRICE_TEST', 'Tester une hausse de prix', 'La traction recente est bonne avec un bon remplissage. Un test controle peut optimiser la recette.', RecommendationPriority::MEDIUM);
        }

        if ($daysBeforeEvent <= 7 && $fillRate < 30) {
            $recommendations[] = new StrategicRecommendation('FAILURE_RISK', 'Alerte risque d\'echec', 'Le niveau de demande est trop faible a l\'approche de l\'evenement. Il faut renforcer rapidement l\'activation commerciale.', RecommendationPriority::HIGH);
        }

        if ([] === $recommendations) {
            $recommendations[] = new StrategicRecommendation('NO_ACTION', 'Aucune action requise', 'Les indicateurs actuels sont sains. Le pilotage peut rester en surveillance simple.', RecommendationPriority::LOW);
        }

        usort(
            $recommendations,
            static fn (StrategicRecommendation $left, StrategicRecommendation $right) => $right->priority->weight() <=> $left->priority->weight()
        );

        return $recommendations;
    }
}
