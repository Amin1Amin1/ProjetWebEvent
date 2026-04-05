<?php

namespace App\Controller\Front;

use App\Entity\Evenement;
use App\Repository\EvenementRepository;
use App\Service\EventService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class EventController extends AbstractController
{
    #[Route('/', name: 'front_home')]
    #[Route('/events', name: 'front_event_index')]
    public function index(Request $request, EventService $eventService, EvenementRepository $evenementRepository): Response
    {
        $categoriesList = $evenementRepository->findDistinctCategories();

        $categoryRaw = $request->query->get('category');
        $category = '';
        if (\is_string($categoryRaw)) {
            $t = mb_substr(trim($categoryRaw), 0, 50);
            if (\in_array($t, $categoriesList, true)) {
                $category = $t;
            }
        }

        $filters = [
            'q' => $request->query->get('q'),
            'category' => $category,
        ];

        $orderParam = $request->query->get('order');
        if (\is_string($orderParam) && 1 === preg_match('/^(dateEvenement|prix|titre)_(ASC|DESC)$/', $orderParam, $m)) {
            $sort = $m[1];
            $direction = $m[2];
        } else {
            $sort = (string) $request->query->get('sort', 'dateEvenement');
            $direction = (string) $request->query->get('direction', 'ASC');
        }

        $allowedSorts = ['dateEvenement', 'prix', 'titre'];
        if (!\in_array($sort, $allowedSorts, true)) {
            $sort = 'dateEvenement';
        }

        $events = $eventService->search($filters, $sort, $direction);

        $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';

        $q = \is_string($filters['q']) ? trim($filters['q']) : '';
        $filtersActive = '' !== $q || '' !== $category;

        return $this->render('front/event/index.html.twig', [
            'events' => $events,
            'search_q' => $q,
            'search_category' => $category,
            'sort' => $sort,
            'direction' => $direction,
            'order_value' => $sort.'_'.$direction,
            'categories' => $categoriesList,
            'filters_active' => $filtersActive,
        ]);
    }

    #[Route('/events/{id}', name: 'front_event_show', requirements: ['id' => '\d+'])]
    public function show(Evenement $event, EventService $eventService): Response
    {
        return $this->render('front/event/show.html.twig', [
            'detail' => $eventService->buildDetail($event),
        ]);
    }
}
