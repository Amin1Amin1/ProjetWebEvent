<?php

namespace App\Controller\Front;

use App\Entity\Evenement;
use App\Entity\ReservationEvent;
use App\Form\ReservationType;
use App\Service\PlanningService;
use App\Service\ReservationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ReservationController extends AbstractController
{
    #[Route('/events/{id}/reservation', name: 'front_reservation_new', requirements: ['id' => '\d+'])]
    public function reserve(Evenement $event, Request $request, ReservationService $reservationService, PlanningService $planningService): Response
    {
        $reservation = new ReservationEvent();
        $form = $this->createForm(ReservationType::class, $reservation, [
            'session_choices' => $planningService->getSessionChoices($event),
        ]);
        $form->handleRequest($request);
        $preview = null;

        if ($form->isSubmitted() && $form->isValid()) {
            $selectedDate = $reservation->getDateSessionChoisie();

            if (!$selectedDate) {
                $form->get('dateSessionChoisie')->addError(new FormError('Choisis une date de reservation.'));
            }

            if ($form->isValid()) {
                $preview = $reservationService->preview($event, $reservation->getQuantite(), $selectedDate);
            }

            if ($preview && $reservation->getQuantite() > $preview['remaining_before']) {
                $form->get('quantite')->addError(new FormError('Le nombre de tickets demande ne doit pas depasser le nombre de tickets restants.'));
            }

            if ($reservation->getQuantite() <= 0) {
                $form->get('quantite')->addError(new FormError('La quantite doit etre superieure a zero.'));
            }

            if ($form->isValid() && $request->request->has('confirm_reservation')) {
                $saved = $reservationService->createReservation($event, $reservation->getQuantite(), $selectedDate);

                $bonus = null;
                try {
                    $bonus = $reservationService->maybeGrantTierOneBonus($saved);
                    if ($bonus) {
                        $request->getSession()->set('confirmation_bonus_reservation_id', $bonus->getId());
                        $this->addFlash('success', 'Achat supérieur à 200 € : un second événement gratuit a été choisi automatiquement pour vous.');
                    }
                } catch (\Throwable) {
                }

                $confirmParams = ['id' => $saved->getId()];
                if ($bonus instanceof ReservationEvent && null !== $bonus->getId()) {
                    $confirmParams['bonus'] = $bonus->getId();
                }

                return $this->redirectToRoute('front_reservation_confirmation', $confirmParams);
            }
        }

        return $this->render('front/reservation/form.html.twig', [
            'event' => $event,
            'form' => $form,
            'preview' => $preview,
        ]);
    }

    #[Route('/reservation/{id}/confirmation', name: 'front_reservation_confirmation', requirements: ['id' => '\d+'])]
    public function confirmation(Request $request, ReservationEvent $reservation, EntityManagerInterface $entityManager): Response
    {
        $session = $request->getSession();
        $bonusId = $session->get('confirmation_bonus_reservation_id');
        $session->remove('confirmation_bonus_reservation_id');
        $bonusFromQuery = $request->query->getInt('bonus');

        $bonusReservation = $this->resolveBonusReservation($entityManager, $bonusId, $bonusFromQuery);

        $eligibleBonusNoStock = null === $bonusReservation
            && $reservation->getTotalPaye() > ReservationService::BIG_PURCHASE_BONUS_THRESHOLD_EUR;

        return $this->render('front/reservation/confirmation.html.twig', [
            'reservation' => $reservation,
            'bonus_reservation' => $bonusReservation,
            'eligible_bonus_no_stock' => $eligibleBonusNoStock,
        ]);
    }

    private function resolveBonusReservation(
        EntityManagerInterface $entityManager,
        mixed $sessionBonusId,
        int $queryBonusId,
    ): ?ReservationEvent {
        foreach ([$sessionBonusId, $queryBonusId > 0 ? $queryBonusId : null] as $rawId) {
            if (null === $rawId || '' === $rawId) {
                continue;
            }
            $candidate = $entityManager->getRepository(ReservationEvent::class)->find((int) $rawId);
            if ($candidate instanceof ReservationEvent
                && str_starts_with($candidate->getCodeTicket(), 'BONUS-')
                && $candidate->getTotalPaye() < 0.01) {
                return $candidate;
            }
        }

        return null;
    }
}
