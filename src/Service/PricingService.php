<?php

namespace App\Service;

use App\Dto\PricingAnalysis;
use App\Entity\Evenement;
use App\Entity\PricingRecommendation;
use App\Entity\PricingSnapshot;
use App\Enum\PricingRecommendationStatus;
use App\Repository\ReservationEventRepository;
use Doctrine\ORM\EntityManagerInterface;

class PricingService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly PlanningService $planningService,
        private readonly PromotionService $promotionService,
        private readonly ReservationEventRepository $reservationRepository,
    ) {
    }

    public function analyze(Evenement $evenement): PricingRecommendation
    {
        $currentPrice = $evenement->getPrix();
        $fillRate = $this->planningService->getFillRate($evenement);
        $daysBeforeEvent = max(0, (int) (new \DateTimeImmutable('today'))->diff(\DateTimeImmutable::createFromInterface($evenement->getDateEvenement()))->format('%r%a'));
        $recentReservations = $this->reservationRepository->countRecentReservations($evenement, 7);
        $activePromotion = null !== $this->promotionService->getBestActivePromotion($evenement);
        $remainingSeats = $this->planningService->getRemainingSeats($evenement);
        $reservedTickets = $this->reservationRepository->countReservedTicketsForEvent($evenement);

        $analysis = $this->buildAnalysis($currentPrice, $fillRate, $daysBeforeEvent, $recentReservations, $activePromotion);

        $snapshot = (new PricingSnapshot())
            ->setEvenement($evenement)
            ->setCurrentPrice($currentPrice)
            ->setFillRate($fillRate)
            ->setDaysBeforeEvent($daysBeforeEvent)
            ->setRecentReservations($recentReservations)
            ->setActivePromotion($activePromotion)
            ->setRemainingSeats($remainingSeats)
            ->setReservedTickets($reservedTickets);

        $recommendation = (new PricingRecommendation())
            ->setSnapshot($snapshot)
            ->setRecommendedPrice($analysis->recommendedPrice)
            ->setConfidenceLevel($analysis->confidenceLevel)
            ->setReasoning($analysis->reasoning)
            ->setEstimatedRevenueImpact($analysis->estimatedRevenueImpact)
            ->setStatus($analysis->status);

        $this->entityManager->persist($snapshot);
        $this->entityManager->persist($recommendation);
        $this->entityManager->flush();

        return $recommendation;
    }

    public function applyRecommendation(PricingRecommendation $recommendation): void
    {
        $event = $recommendation->getSnapshot()?->getEvenement();
        if (!$event) {
            return;
        }

        $event->setPrix($recommendation->getRecommendedPrice());
        $recommendation->setAppliedAt(new \DateTimeImmutable());
        $this->entityManager->flush();
    }

    private function buildAnalysis(float $currentPrice, float $fillRate, int $daysBeforeEvent, int $recentReservations, bool $activePromotion): PricingAnalysis
    {
        $recommendedPrice = $currentPrice;
        $reasoning = 'Le prix actuel reste pertinent au vu des signaux observes.';
        $confidence = 'MEDIUM';
        $status = PricingRecommendationStatus::MAINTAIN;

        if ($fillRate >= 80 && $daysBeforeEvent > 10 && $recentReservations >= 4) {
            $recommendedPrice = round($currentPrice * 1.08, 2);
            $reasoning = 'Le remplissage est deja solide avec une traction recente saine. Une hausse moderee peut optimiser le revenu sans casser la demande.';
            $confidence = 'HIGH';
            $status = PricingRecommendationStatus::OPTIMIZE_UP;
        } elseif ($fillRate < 45 && $daysBeforeEvent <= 14 && !$activePromotion) {
            $recommendedPrice = round($currentPrice * 0.9, 2);
            $reasoning = 'La proximite de la date et le faible remplissage suggerent une baisse tactique pour relancer les ventes.';
            $confidence = 'HIGH';
            $status = PricingRecommendationStatus::OPTIMIZE_DOWN;
        } elseif ($activePromotion && $recentReservations <= 2) {
            $recommendedPrice = round($currentPrice * 0.95, 2);
            $reasoning = 'La promotion active ne convertit pas assez. Une reduction du prix facial peut rendre l\'offre plus lisible.';
            $confidence = 'MEDIUM';
            $status = PricingRecommendationStatus::OPTIMIZE_DOWN;
        } elseif ($fillRate >= 65 && $recentReservations >= 3) {
            $recommendedPrice = round($currentPrice * 1.04, 2);
            $reasoning = 'Les indicateurs sont positifs. Un ajustement leger vers le haut est defendable.';
            $confidence = 'MEDIUM';
            $status = PricingRecommendationStatus::OPTIMIZE_UP;
        }

        $estimatedImpact = round(($recommendedPrice - $currentPrice) * max(1, $recentReservations), 2);

        return new PricingAnalysis($recommendedPrice, $confidence, $reasoning, $estimatedImpact, $status);
    }

    /**
     * Aperçu des signaux utilisés par l’analyse tarifaire (catalogue admin).
     *
     * @param iterable<Evenement> $events
     *
     * @return list<array{
     *     event: Evenement,
     *     prix: float,
     *     fill_rate: float,
     *     jours_avant: int,
     *     resa_7j: int,
     *     promo_active: bool,
     *     places_restantes: int
     * }>
     */
    public function buildCatalogPricingSignals(iterable $events): array
    {
        $today = new \DateTimeImmutable('today');
        $rows = [];

        foreach ($events as $event) {
            if (!$event instanceof Evenement) {
                continue;
            }

            $dateEvt = \DateTimeImmutable::createFromInterface($event->getDateEvenement());
            $rows[] = [
                'event' => $event,
                'prix' => $event->getPrix(),
                'fill_rate' => $this->planningService->getFillRate($event),
                'jours_avant' => max(0, (int) $today->diff($dateEvt)->format('%r%a')),
                'resa_7j' => $this->reservationRepository->countRecentReservations($event, 7),
                'promo_active' => null !== $this->promotionService->getBestActivePromotion($event),
                'places_restantes' => $this->planningService->getRemainingSeats($event),
            ];
        }

        return $rows;
    }
}
