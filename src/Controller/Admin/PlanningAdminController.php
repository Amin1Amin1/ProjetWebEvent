<?php

namespace App\Controller\Admin;

use App\Entity\Evenement;
use App\Entity\PlanningEvent;
use App\Enum\PlanningStatus;
use App\Form\PlanningEventType;
use App\Repository\PlanningEventRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/plannings', name: 'admin_planning_')]
class PlanningAdminController extends AbstractController
{
    #[Route('/', name: 'index')]
    public function index(Request $request, PlanningEventRepository $repository, EntityManagerInterface $entityManager): Response
    {
        $filteredEvent = null;
        $eventId = $request->query->getInt('event');
        if ($eventId > 0) {
            $filteredEvent = $entityManager->find(Evenement::class, $eventId);
        }

        $filters = [
            'status' => $request->query->get('status'),
        ];
        if ($filteredEvent instanceof Evenement) {
            $filters['event'] = $filteredEvent;
        }

        return $this->render('admin/planning/index.html.twig', [
            'plannings' => $repository->filterBy(
                $filters,
                $request->query->get('sort', 'dateSession'),
                $request->query->get('direction', 'ASC'),
            ),
            'filtered_event' => $filteredEvent,
        ]);
    }

    #[Route('/new', name: 'new')]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $planning = (new PlanningEvent())->setEtat(PlanningStatus::PLANIFIE);
        $eventLocked = false;
        $eventId = $request->query->getInt('event');
        if ($eventId > 0) {
            $event = $entityManager->find(Evenement::class, $eventId);
            if ($event instanceof Evenement) {
                $planning->setEvenement($event);
                $eventLocked = true;
            }
        }

        $form = $this->createForm(PlanningEventType::class, $planning, [
            'event_locked' => $eventLocked,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($planning);
            $entityManager->flush();
            $this->addFlash('success', 'Session ajoutee.');

            return $this->redirectAfterSave($planning);
        }

        return $this->render('admin/planning/form.html.twig', [
            'form' => $form,
            'planning' => $planning,
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', requirements: ['id' => '\d+'])]
    public function edit(PlanningEvent $planning, Request $request, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(PlanningEventType::class, $planning, [
            'event_locked' => false,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Session mise a jour.');

            return $this->redirectAfterSave($planning);
        }

        return $this->render('admin/planning/form.html.twig', [
            'form' => $form,
            'planning' => $planning,
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(PlanningEvent $planning, Request $request, EntityManagerInterface $entityManager): Response
    {
        $eventId = $planning->getEvenement()?->getId();

        if ($this->isCsrfTokenValid('delete_planning_'.$planning->getId(), (string) $request->request->get('_token'))) {
            $entityManager->remove($planning);
            $entityManager->flush();
            $this->addFlash('success', 'Session supprimee.');
        }

        if (null !== $eventId) {
            return $this->redirectToRoute('admin_event_show', ['id' => $eventId]);
        }

        return $this->redirectToRoute('admin_planning_index');
    }

    private function redirectAfterSave(PlanningEvent $planning): Response
    {
        $eventId = $planning->getEvenement()?->getId();
        if (null !== $eventId) {
            return $this->redirectToRoute('admin_event_show', ['id' => $eventId]);
        }

        return $this->redirectToRoute('admin_planning_index');
    }
}
