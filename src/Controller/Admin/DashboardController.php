<?php

namespace App\Controller\Admin;

use App\Repository\EvenementRepository;
use App\Service\ReservationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin', name: 'admin_')]
class DashboardController extends AbstractController
{
    #[Route('/', name: 'dashboard')]
    public function index(EvenementRepository $eventRepository, ReservationService $reservationService): Response
    {
        $events = $eventRepository->findBy([], ['dateEvenement' => 'ASC']);
        $reservations = $reservationService->getGlobalStats();

        return $this->render('admin/dashboard.html.twig', [
            'events' => $events,
            'reservation_stats' => $reservations,
        ]);
    }
}
