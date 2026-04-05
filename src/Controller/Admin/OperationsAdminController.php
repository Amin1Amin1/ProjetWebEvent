<?php

namespace App\Controller\Admin;

use App\Entity\BudgetDepense;
use App\Entity\Evenement;
use App\Entity\PricingRecommendation;
use App\Entity\ReservationEvent;
use App\Form\BudgetDepenseType;
use App\Form\CheckInType;
use App\Form\MarketingPitchType;
use App\Form\PricingAnalysisType;
use App\Form\SimulationType;
use App\Service\BudgetService;
use App\Service\CheckInService;
use App\Service\TicketMetricsService;
use App\Service\PricingService;
use App\Service\ProjectionService;
use App\Service\RecommendationService;
use App\Repository\EvenementRepository;
use App\Service\MarketingPitchService;
use App\Service\ReservationExportService;
use App\Service\ReservationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin', name: 'admin_ops_')]
class OperationsAdminController extends AbstractController
{
    #[Route('/reservations', name: 'reservations')]
    public function reservations(ReservationService $reservationService): Response
    {
        return $this->render('admin/reservation/index.html.twig', [
            'stats' => $reservationService->getGlobalStats(),
        ]);
    }

    #[Route('/check-in', name: 'checkin')]
    public function checkIn(
        Request $request,
        CheckInService $checkInService,
        EvenementRepository $eventRepository,
        TicketMetricsService $ticketMetricsService,
    ): Response
    {
        $initial = ['quantite' => 1];
        $eventId = $request->query->getInt('event');
        if ($eventId > 0) {
            $ev = $eventRepository->find($eventId);
            if ($ev instanceof Evenement) {
                $initial['evenement'] = $ev;
            }
        }

        $form = $this->createForm(CheckInType::class, $initial);
        $form->handleRequest($request);

        $selectedEvent = null;
        $result = null;
        $stats = null;
        $ticketMetrics = null;

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $selectedEvent = $data['evenement'];
            $reservation = $data['reservation'] ?? null;
            $result = $checkInService->process(
                $selectedEvent,
                $reservation instanceof ReservationEvent ? $reservation : null,
                (int) $data['quantite'],
                (string) $data['agent'],
                isset($data['note']) ? (string) $data['note'] : null,
            );
            $stats = $checkInService->buildStats($selectedEvent);
            $ticketMetrics = $ticketMetricsService->buildForEvent($selectedEvent);
            $this->addFlash('success', 'Opération de check-in enregistrée.');
        }

        return $this->render('admin/checkin/index.html.twig', [
            'form' => $form,
            'result' => $result,
            'selected_event' => $selectedEvent,
            'stats' => $stats,
            'ticket_metrics' => $ticketMetrics,
        ]);
    }

    #[Route('/events/{id}/budget', name: 'budget', requirements: ['id' => '\d+'])]
    public function budget(Evenement $event, Request $request, EntityManagerInterface $entityManager, BudgetService $budgetService): Response
    {
        $expense = (new BudgetDepense())->setEvenement($event);
        $form = $this->createForm(BudgetDepenseType::class, $expense);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($expense);
            $entityManager->flush();
            $this->addFlash('success', 'Depense ajoutee.');

            return $this->redirectToRoute('admin_ops_budget', ['id' => $event->getId()]);
        }

        return $this->render('admin/budget/index.html.twig', [
            'event' => $event,
            'overview' => $budgetService->buildOverview($event),
            'form' => $form,
        ]);
    }

    #[Route('/events/{id}/recommendations', name: 'recommendations', requirements: ['id' => '\d+'])]
    public function recommendations(Evenement $event, RecommendationService $recommendationService): Response
    {
        return $this->render('admin/recommendation/index.html.twig', [
            'event' => $event,
            'recommendations' => $recommendationService->analyze($event),
        ]);
    }

    #[Route('/simulation', name: 'simulation')]
    public function simulation(Request $request, ProjectionService $projectionService): Response
    {
        $form = $this->createForm(SimulationType::class);
        $form->handleRequest($request);
        $result = null;

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $result = $projectionService->simulate($data['evenement'], $data['jours']);
        }

        return $this->render('admin/projection/index.html.twig', [
            'form' => $form,
            'result' => $result,
        ]);
    }

    #[Route('/pricing', name: 'pricing')]
    public function pricing(
        Request $request,
        PricingService $pricingService,
        EvenementRepository $evenementRepository,
    ): Response {
        $initial = [];
        $preselectId = $request->query->getInt('event');
        if ($preselectId > 0) {
            $ev = $evenementRepository->find($preselectId);
            if ($ev instanceof Evenement) {
                $initial['evenement'] = $ev;
            }
        }

        $form = $this->createForm(PricingAnalysisType::class, $initial);
        $form->handleRequest($request);
        $recommendation = null;

        if ($form->isSubmitted() && $form->isValid()) {
            $recommendation = $pricingService->analyze($form->getData()['evenement']);
        }

        $events = $evenementRepository->createQueryBuilder('e')
            ->orderBy('e.dateEvenement', 'ASC')
            ->addOrderBy('e.titre', 'ASC')
            ->getQuery()
            ->getResult();

        return $this->render('admin/pricing/index.html.twig', [
            'form' => $form,
            'recommendation' => $recommendation,
            'catalog_signals' => $pricingService->buildCatalogPricingSignals($events),
        ]);
    }

    #[Route('/pricing/{id}/apply', name: 'pricing_apply', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function applyPricing(
        Request $request,
        PricingRecommendation $recommendation,
        PricingService $pricingService,
    ): Response {
        $tokenId = (string) $recommendation->getId();
        if (!$this->isCsrfTokenValid('pricing_apply_'.$tokenId, (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Session expirée ou jeton invalide. Réessayez depuis la page Pricing.');

            return $this->redirectToRoute('admin_ops_pricing');
        }

        if (null !== $recommendation->getAppliedAt()) {
            $this->addFlash('warning', 'Cette recommandation a déjà été appliquée.');

            return $this->redirectToRoute('admin_ops_pricing', [
                'event' => $recommendation->getSnapshot()?->getEvenement()?->getId() ?? 0,
            ]);
        }

        $pricingService->applyRecommendation($recommendation);
        $this->addFlash('success', 'Prix de l’événement mis à jour selon la recommandation.');

        return $this->redirectToRoute('admin_event_show', ['id' => $recommendation->getSnapshot()?->getEvenement()?->getId()]);
    }

    #[Route('/export/reservations.csv', name: 'export_reservations_csv', methods: ['GET'])]
    public function exportReservationsCsv(Request $request, ReservationExportService $reservationExportService): Response
    {
        $eventId = $request->query->getInt('event');

        return $reservationExportService->buildCsvStreamResponse($eventId > 0 ? $eventId : null);
    }

    #[Route('/pitch-marketing', name: 'pitch_marketing')]
    public function pitchMarketing(Request $request, MarketingPitchService $marketingPitchService): Response
    {
        $form = $this->createForm(MarketingPitchType::class);
        $form->handleRequest($request);
        $result = null;

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $result = $marketingPitchService->generate(
                $data['evenement'],
                (string) $data['ton'],
                (string) $data['canal'],
                (string) ($data['consigne'] ?? ''),
            );
        }

        return $this->render('admin/marketing_pitch/index.html.twig', [
            'form' => $form,
            'result' => $result,
        ]);
    }
}
