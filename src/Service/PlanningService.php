<?php

namespace App\Service;

use App\Entity\Evenement;
use App\Entity\PlanningEvent;
use App\Repository\ReservationEventRepository;
use Doctrine\ORM\EntityManagerInterface;

class PlanningService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ReservationEventRepository $reservationEventRepository,
    ) {
    }

    /**
     * Capacite totale sans colonne dediee en base : places restantes (sessions) + billets deja vendus.
     */
    public function getTotalCapacity(Evenement $evenement): int
    {
        return $this->getRemainingSeats($evenement)
            + $this->reservationEventRepository->countReservedTicketsForEvent($evenement);
    }

    public function getRemainingSeats(Evenement $evenement): int
    {
        return array_sum(array_map(
            static fn (PlanningEvent $planning) => $planning->getPlacesRestantes(),
            $evenement->getPlanningEvents()->toArray(),
        ));
    }

    public function getRemainingSeatsForDate(Evenement $evenement, \DateTimeInterface $date): int
    {
        $targetDate = $date->format('Y-m-d');

        return array_sum(array_map(
            static fn (PlanningEvent $planning) => $planning->getDateSession()?->format('Y-m-d') === $targetDate ? $planning->getPlacesRestantes() : 0,
            $evenement->getPlanningEvents()->toArray(),
        ));
    }

    public function getSessionChoices(Evenement $evenement): array
    {
        $choices = [];

        foreach ($evenement->getPlanningEvents() as $session) {
            if (!$session->getDateSession()) {
                continue;
            }

            $value = \DateTimeImmutable::createFromInterface($session->getDateSession());
            $key = $value->format('d/m/Y');
            $choices[$key] = $value;
        }

        return $choices;
    }

    public function getFillRate(Evenement $evenement): float
    {
        $capacity = $this->getTotalCapacity($evenement);
        if (0 === $capacity) {
            return 0.0;
        }

        return round((($capacity - $this->getRemainingSeats($evenement)) / $capacity) * 100, 2);
    }

    public function allocateSeats(Evenement $evenement, int $quantity): void
    {
        $remaining = $quantity;
        $sessions = $evenement->getPlanningEvents()->filter(
            static fn (PlanningEvent $planning) => 'ANNULE' !== strtoupper((string) $planning->getEtat())
        );

        foreach ($sessions as $planning) {
            if ($remaining <= 0) {
                break;
            }

            $available = $planning->getPlacesRestantes();
            if ($available <= 0) {
                continue;
            }

            $allocated = min($available, $remaining);
            $planning->setPlacesRestantes($available - $allocated);
            $this->entityManager->persist($planning);
            $remaining -= $allocated;
        }
    }

    public function allocateSeatsForDate(Evenement $evenement, \DateTimeInterface $date, int $quantity): void
    {
        $remaining = $quantity;
        $targetDate = $date->format('Y-m-d');
        $sessions = $evenement->getPlanningEvents()->filter(
            static fn (PlanningEvent $planning) => 'ANNULE' !== strtoupper((string) $planning->getEtat())
                && $planning->getDateSession()?->format('Y-m-d') === $targetDate
        );

        foreach ($sessions as $planning) {
            if ($remaining <= 0) {
                break;
            }

            $available = $planning->getPlacesRestantes();
            if ($available <= 0) {
                continue;
            }

            $allocated = min($available, $remaining);
            $planning->setPlacesRestantes($available - $allocated);
            $this->entityManager->persist($planning);
            $remaining -= $allocated;
        }
    }

    /**
     * Première session encore ouverte (non annulée, au moins une place) pour bonus / affectations.
     */
    public function getFirstAvailableSessionDate(Evenement $evenement): ?\DateTimeImmutable
    {
        foreach ($evenement->getPlanningEvents() as $planning) {
            if ('ANNULE' === strtoupper((string) $planning->getEtat())) {
                continue;
            }
            if ($planning->getPlacesRestantes() < 1) {
                continue;
            }
            $d = $planning->getDateSession();
            if (!$d) {
                continue;
            }

            return \DateTimeImmutable::createFromInterface($d)->setTime(0, 0, 0);
        }

        return null;
    }
}
