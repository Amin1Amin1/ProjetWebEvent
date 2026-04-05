<?php

namespace App\Service;

use App\Dto\ProjectionResult;
use App\Entity\Evenement;
use App\Repository\ReservationEventRepository;

class ProjectionService
{
    public function __construct(
        private readonly PlanningService $planningService,
        private readonly ReservationEventRepository $reservationRepository,
    ) {
    }

    public function simulate(Evenement $evenement, int $days): ProjectionResult
    {
        $remainingSeats = $this->planningService->getRemainingSeats($evenement);
        $fillRate = $this->planningService->getFillRate($evenement);
        $recentReservations = $this->reservationRepository->countRecentReservations($evenement, 7);
        $daysBeforeEvent = max(1, (int) (new \DateTimeImmutable('today'))->diff(\DateTimeImmutable::createFromInterface($evenement->getDateEvenement()))->format('%r%a'));
        $urgencyFactor = max(0.6, min(1.8, $days / $daysBeforeEvent));
        $projectedDemand = (int) round(($recentReservations * ($days / 7)) * $urgencyFactor);
        $estimatedRemaining = max(0, $remainingSeats - $projectedDemand);
        $completionProbability = max(5, min(99, round($fillRate + ($recentReservations * 3) + (($days / max(1, $daysBeforeEvent)) * 20), 2)));
        $estimatedRevenue = round(($projectedDemand * $evenement->getPrix()), 2);

        $message = $completionProbability >= 85
            ? 'Projection tres favorable : l\'evenement a de fortes chances d\'etre complet.'
            : ($completionProbability >= 55
                ? 'Projection intermediaire : la dynamique est correcte mais reste a soutenir.'
                : 'Projection prudente : une action commerciale est recommandee pour stimuler les reservations.');

        return new ProjectionResult($estimatedRemaining, $completionProbability, $estimatedRevenue, $message);
    }
}
