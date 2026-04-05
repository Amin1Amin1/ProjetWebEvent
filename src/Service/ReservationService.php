<?php

namespace App\Service;

use App\Entity\Evenement;
use App\Entity\ReservationEvent;
use App\Repository\EvenementRepository;
use App\Repository\ReservationEventRepository;
use Doctrine\DBAL\Exception;
use Doctrine\ORM\EntityManagerInterface;

class ReservationService
{
    public const BIG_PURCHASE_BONUS_THRESHOLD_EUR = 200.0;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly PromotionService $promotionService,
        private readonly PlanningService $planningService,
        private readonly ReservationEventRepository $reservationRepository,
        private readonly EvenementRepository $evenementRepository,
    ) {
    }

    public function preview(Evenement $evenement, int $quantity, ?\DateTimeInterface $sessionDate = null): array
    {
        $promotion = $sessionDate
            ? $this->promotionService->getBestActivePromotion($evenement, $sessionDate)
            : $this->promotionService->getBestPromotionForBooking($evenement);
        $basePrice = $evenement->getPrix();
        $finalUnitPrice = $this->promotionService->calculateFinalUnitPrice($basePrice, $promotion);
        $remainingBefore = $sessionDate
            ? $this->planningService->getRemainingSeatsForDate($evenement, $sessionDate)
            : $this->planningService->getRemainingSeats($evenement);

        $ticketsAlreadySoldSession = $sessionDate
            ? $this->reservationRepository->sumQuantiteForEventSessionDate($evenement, $sessionDate)
            : 0;
        $sessionImpliedCapacity = $remainingBefore + $ticketsAlreadySoldSession;

        return [
            'remaining_before' => $remainingBefore,
            'tickets_already_sold_session' => $ticketsAlreadySoldSession,
            'session_implied_capacity' => $sessionImpliedCapacity,
            'requested_quantity' => $quantity,
            'base_unit_price' => $basePrice,
            'discount' => $promotion?->getReductionPourcentage() ?? 0,
            'final_unit_price' => $finalUnitPrice,
            'total' => round($finalUnitPrice * $quantity, 2),
            'remaining_after' => max(0, $remainingBefore - $quantity),
            'promotion' => $promotion,
            'session_date' => $sessionDate,
        ];
    }

    public function createReservation(Evenement $evenement, int $quantity, ?\DateTimeInterface $sessionDate = null): ReservationEvent
    {
        if (!$sessionDate) {
            throw new \InvalidArgumentException('La date de reservation est obligatoire.');
        }

        $preview = $this->preview($evenement, $quantity, $sessionDate);

        if ($quantity <= 0) {
            throw new \InvalidArgumentException('La quantite doit etre superieure a zero.');
        }

        if ($quantity > $preview['remaining_before']) {
            throw new \InvalidArgumentException('Le nombre de tickets demande depasse le nombre de tickets restants.');
        }

        $reservation = (new ReservationEvent())
            ->setEvenement($evenement)
            ->setDateSessionChoisie($sessionDate)
            ->setQuantite($quantity)
            ->setPrixUnitaireBase($preview['base_unit_price'])
            ->setReductionAppliquee($preview['discount'])
            ->setPrixUnitaireFinal($preview['final_unit_price'])
            ->setTotalPaye($preview['total']);

        $this->entityManager->persist($reservation);
        $this->entityManager->flush();

        $reservation->setCodeTicket('RES-'.$reservation->getId());
        $this->planningService->allocateSeatsForDate($evenement, $sessionDate, $quantity);
        $this->entityManager->flush();

        return $reservation;
    }

    /**
     * Si le montant payé dépasse 200 EUR : une place gratuite sur un événement choisi automatiquement.
     * Priorité aux offres palier T1 (gratuites) ; sinon tirage au sort parmi les autres événements avec places (hors achat principal).
     */
    public function maybeGrantTierOneBonus(ReservationEvent $paidReservation): ?ReservationEvent
    {
        $event = $paidReservation->getEvenement();
        if (!$event || null === $event->getId()) {
            return null;
        }

        if ($paidReservation->getTotalPaye() <= self::BIG_PURCHASE_BONUS_THRESHOLD_EUR) {
            return null;
        }

        $excludeId = $event->getId();
        $candidates = $this->evenementRepository->findTierOneFreeEventsWithAvailability($excludeId);
        if ([] === $candidates) {
            $candidates = $this->evenementRepository->findEventsEligibleForRouletteExcluding($excludeId);
        }

        if ([] === $candidates) {
            return null;
        }

        $pick = $candidates[random_int(0, count($candidates) - 1)];
        $sessionDate = $this->planningService->getFirstAvailableSessionDate($pick);
        if (!$sessionDate) {
            return null;
        }

        return $this->createComplimentaryReservation($pick, $sessionDate, 1);
    }

    public function createComplimentaryReservation(Evenement $evenement, \DateTimeInterface $sessionDate, int $quantity = 1): ReservationEvent
    {
        $remaining = $this->planningService->getRemainingSeatsForDate($evenement, $sessionDate);
        if ($quantity <= 0 || $quantity > $remaining) {
            throw new \InvalidArgumentException('Places insuffisantes pour la reservation gratuite.');
        }

        $reservation = (new ReservationEvent())
            ->setEvenement($evenement)
            ->setDateSessionChoisie($sessionDate)
            ->setQuantite($quantity)
            ->setPrixUnitaireBase(0.0)
            ->setReductionAppliquee(0.0)
            ->setPrixUnitaireFinal(0.0)
            ->setTotalPaye(0.0);

        $this->entityManager->persist($reservation);
        $this->entityManager->flush();

        $reservation->setCodeTicket('BONUS-'.$reservation->getId());
        $this->planningService->allocateSeatsForDate($evenement, $sessionDate, $quantity);
        $this->entityManager->flush();

        return $reservation;
    }

    public function getGlobalStats(): array
    {
        try {
            $grouped = $this->reservationRepository->findByEventGrouped();
        } catch (Exception) {
            $grouped = [];
        }

        return [
            'total_tickets' => (int) array_sum(array_column($grouped, 'totalTickets')),
            'total_reservations' => (int) array_sum(array_column($grouped, 'totalReservations')),
            'total_events' => count($grouped),
            'total_revenues' => (float) array_sum(array_column($grouped, 'totalRevenue')),
            'grouped' => $grouped,
        ];
    }
}
