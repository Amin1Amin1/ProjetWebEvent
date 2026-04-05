<?php

namespace App\Service;

use App\Dto\CheckInStats;
use App\Entity\CheckInEvent;
use App\Entity\Evenement;
use App\Entity\ReservationEvent;
use App\Enum\CheckInStatus;
use App\Repository\CheckInEventRepository;
use App\Repository\ReservationEventRepository;
use Doctrine\ORM\EntityManagerInterface;

class CheckInService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ReservationEventRepository $reservationRepository,
        private readonly CheckInEventRepository $checkInRepository,
        private readonly TicketMetricsService $ticketMetricsService,
    ) {
    }

    public function process(Evenement $evenement, ?ReservationEvent $reservation, int $quantity, string $agent, ?string $note): CheckInEvent
    {
        $checkIn = (new CheckInEvent())
            ->setEvenement($evenement)
            ->setReservation($reservation)
            ->setAgent($agent)
            ->setNote($note)
            ->setQuantiteCheckIn($quantity);

        if (!$reservation || $reservation->getEvenement()?->getId() !== $evenement->getId()) {
            $checkIn->setStatut(CheckInStatus::INVALIDE)
                ->setCodeTicket('RES-UNKNOWN');

            $this->entityManager->persist($checkIn);
            $this->entityManager->flush();

            return $checkIn;
        }

        $alreadyCheckedIn = $this->countCheckedInTicketsForReservation($reservation);
        $remaining = max(0, $reservation->getQuantite() - $alreadyCheckedIn);

        if (0 === $remaining) {
            $checkIn->setStatut(CheckInStatus::DEJA_UTILISE)
                ->setCodeTicket($reservation->getCodeTicket())
                ->setQuantiteCheckIn(0);

            $this->entityManager->persist($checkIn);
            $this->entityManager->flush();

            return $checkIn;
        }

        $validatedQuantity = min($remaining, $quantity);

        if ($validatedQuantity < $quantity) {
            $note = trim(($note ? $note.' ' : '').sprintf('Quantite ajustee automatiquement a %d.', $validatedQuantity));
            $checkIn->setNote($note);
        }

        $checkIn
            ->setStatut(CheckInStatus::VALIDE)
            ->setCodeTicket($reservation->getCodeTicket())
            ->setQuantiteCheckIn($validatedQuantity);

        $this->entityManager->persist($checkIn);
        $this->entityManager->flush();

        return $checkIn;
    }

    public function buildStats(Evenement $evenement): CheckInStats
    {
        return $this->ticketMetricsService->buildCheckInStats($evenement);
    }

    private function countCheckedInTicketsForReservation(ReservationEvent $reservation): int
    {
        return (int) array_sum(array_map(
            static fn (CheckInEvent $checkIn) => CheckInStatus::VALIDE === $checkIn->getStatut() ? $checkIn->getQuantiteCheckIn() : 0,
            $this->checkInRepository->findBy(['reservation' => $reservation], ['dateCheckIn' => 'DESC']),
        ));
    }
}
