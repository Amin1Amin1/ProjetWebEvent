<?php

namespace App\Controller\Front;

use App\Entity\Evenement;
use App\Form\EstimationType;
use App\Repository\EvenementRepository;
use App\Service\PlanningService;
use App\Service\ReservationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class EstimationController extends AbstractController
{
    #[Route('/estimation', name: 'front_estimation', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        EvenementRepository $evenementRepository,
        PlanningService $planningService,
        ReservationService $reservationService,
    ): Response {
        $selectedEvent = null;

        if ($request->isMethod('POST')) {
            $submitted = $request->request->all()['estimation'] ?? [];
            $eid = isset($submitted['evenement']) ? (int) $submitted['evenement'] : 0;
            if ($eid > 0) {
                $selectedEvent = $evenementRepository->find($eid);
            }
        }

        if (!$selectedEvent instanceof Evenement) {
            $qid = $request->query->getInt('evenement');
            if ($qid > 0) {
                $selectedEvent = $evenementRepository->find($qid);
            }
        }

        $sessionChoices = $selectedEvent instanceof Evenement
            ? $planningService->getSessionChoices($selectedEvent)
            : [];

        $initial = ['quantite' => 1];
        if ($selectedEvent instanceof Evenement) {
            $initial['evenement'] = $selectedEvent;
        }

        $form = $this->createForm(EstimationType::class, $initial, [
            'session_choices' => $sessionChoices,
        ]);
        $form->handleRequest($request);

        $estimation = null;

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $event = $data['evenement'] ?? null;
            $date = $data['dateSessionChoisie'] ?? null;
            $qty = (int) ($data['quantite'] ?? 0);

            if (!$event instanceof Evenement) {
                $form->get('evenement')->addError(new FormError('Sélectionnez un événement.'));
            } elseif (!$date) {
                $form->get('dateSessionChoisie')->addError(new FormError('Choisissez une date de session.'));
            } elseif ($qty <= 0) {
                $form->get('quantite')->addError(new FormError('La quantité doit être supérieure à zéro.'));
            } else {
                $preview = $reservationService->preview($event, $qty, $date);
                if ($qty > $preview['remaining_before']) {
                    $form->get('quantite')->addError(new FormError(
                        'Le nombre de billets dépasse les places restantes pour cette session.'
                    ));
                } else {
                    $estimation = $this->enrichEstimationView($preview);
                }
            }
        }

        return $this->render('front/estimation/index.html.twig', [
            'form' => $form,
            'estimation' => $estimation,
            'selected_event' => $selectedEvent,
        ]);
    }

    /**
     * Champs dérivés pour l’affichage (économies, taux de remplissage, alertes).
     *
     * @param array<string, mixed> $preview
     *
     * @return array<string, mixed>
     */
    private function enrichEstimationView(array $preview): array
    {
        $qty = (int) $preview['requested_quantity'];
        $subtotalCatalog = round((float) $preview['base_unit_price'] * $qty, 2);
        $total = (float) $preview['total'];
        $savings = round($subtotalCatalog - $total, 2);

        $cap = (int) $preview['session_implied_capacity'];
        $sold = (int) $preview['tickets_already_sold_session'];
        $occupancyAfterPct = $cap > 0
            ? round(100 * ($sold + $qty) / $cap, 1)
            : null;

        $remainingAfter = (int) $preview['remaining_after'];
        $remainingBefore = (int) $preview['remaining_before'];

        return array_merge($preview, [
            'subtotal_catalog' => $subtotalCatalog,
            'savings_eur' => max(0.0, $savings),
            'occupancy_after_pct' => $occupancyAfterPct,
            'is_session_full_after' => 0 === $remainingAfter && $remainingBefore > 0,
            'is_last_seats' => $remainingBefore > 0 && $remainingBefore <= 8,
            'eligible_purchase_bonus' => $total > ReservationService::BIG_PURCHASE_BONUS_THRESHOLD_EUR,
        ]);
    }
}
