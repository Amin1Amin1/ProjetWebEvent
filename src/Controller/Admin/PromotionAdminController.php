<?php

namespace App\Controller\Admin;

use App\Entity\Evenement;
use App\Entity\Promotion;
use App\Form\PromotionType;
use App\Repository\EvenementRepository;
use App\Repository\PromotionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/promotions', name: 'admin_promotion_')]
class PromotionAdminController extends AbstractController
{
    #[Route('/', name: 'index')]
    public function index(Request $request, PromotionRepository $repository, EvenementRepository $eventRepository): Response
    {
        $event = null;
        $eventId = $request->query->getInt('event');
        if ($eventId > 0) {
            $event = $eventRepository->find($eventId);
        }

        $filters = [
            'q' => $request->query->get('q'),
            'status' => $request->query->get('status'),
            'event' => $event,
        ];

        return $this->render('admin/promotion/index.html.twig', [
            'promotions' => $repository->search(
                $filters,
                $request->query->get('sort', 'dateDebut'),
                $request->query->get('direction', 'DESC'),
            ),
            'filters' => [
                'q' => $filters['q'],
                'status' => $filters['status'],
                'event' => $event?->getId(),
            ],
            'events' => $eventRepository->findBy([], ['dateEvenement' => 'ASC']),
        ]);
    }

    #[Route('/new', name: 'new')]
    public function new(Request $request, EntityManagerInterface $entityManager, EvenementRepository $eventRepository): Response
    {
        $promotion = new Promotion();
        $eventLocked = false;
        $eventId = $request->query->getInt('event');

        if ($eventId > 0) {
            $event = $eventRepository->find($eventId);
            if ($event instanceof Evenement) {
                $promotion->setEvenement($event);
                $eventLocked = true;
            }
        }

        $form = $this->createForm(PromotionType::class, $promotion, [
            'event_locked' => $eventLocked,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($promotion);
            $entityManager->flush();
            $this->addFlash('success', 'Promotion creee.');

            return $this->redirectToRoute('admin_promotion_show', ['id' => $promotion->getId()]);
        }

        return $this->render('admin/promotion/form.html.twig', [
            'form' => $form,
            'promotion' => $promotion,
        ]);
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\d+'])]
    public function show(Promotion $promotion): Response
    {
        return $this->render('admin/promotion/show.html.twig', [
            'promotion' => $promotion,
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', requirements: ['id' => '\d+'])]
    public function edit(Promotion $promotion, Request $request, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(PromotionType::class, $promotion);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Promotion mise a jour.');

            return $this->redirectToRoute('admin_promotion_show', ['id' => $promotion->getId()]);
        }

        return $this->render('admin/promotion/form.html.twig', [
            'form' => $form,
            'promotion' => $promotion,
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Promotion $promotion, Request $request, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete_promotion_'.$promotion->getId(), (string) $request->request->get('_token'))) {
            $eventId = $promotion->getEvenement()?->getId();
            $entityManager->remove($promotion);
            $entityManager->flush();
            $this->addFlash('success', 'Promotion supprimee.');

            if ($eventId) {
                return $this->redirectToRoute('admin_event_show', ['id' => $eventId]);
            }
        }

        return $this->redirectToRoute('admin_promotion_index');
    }
}
