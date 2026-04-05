<?php

namespace App\Controller\Admin;

use App\Entity\Evenement;
use App\Enum\EventCategory;
use App\Form\EventType;
use App\Repository\EvenementRepository;
use App\Service\EventService;
use App\Service\ImageUploadService;
use App\Service\RecommendationService;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/events', name: 'admin_event_')]
class EventAdminController extends AbstractController
{
    #[Route('/', name: 'index')]
    public function index(Request $request, EventService $eventService): Response
    {
        $filters = [
            'q' => $request->query->get('q'),
            'category' => $request->query->get('category'),
            'date' => $request->query->get('date') ?: null,
            'maxPrice' => $request->query->get('maxPrice'),
        ];

        return $this->render('admin/event/index.html.twig', [
            'events' => $eventService->search(
                $filters,
                $request->query->get('sort', 'dateEvenement'),
                $request->query->get('direction', 'ASC'),
            ),
            'filters' => $filters,
        ]);
    }

    #[Route('/new', name: 'new')]
    public function new(Request $request, EntityManagerInterface $entityManager, ImageUploadService $imageUploadService, EvenementRepository $evenementRepository): Response
    {
        $event = new Evenement();
        $form = $this->createForm(EventType::class, $event, [
            'category_suggestions' => $this->mergeCategorySuggestions($evenementRepository),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $image = $imageUploadService->upload($form->get('imageFile')->getData());
            if ($image) {
                $event->setImage($image);
            }

            $entityManager->persist($event);
            $entityManager->flush();
            $this->addFlash('success', 'Evenement cree avec succes.');

            return $this->redirectToRoute('admin_event_index');
        }

        return $this->render('admin/event/form.html.twig', [
            'form' => $form,
            'event' => $event,
        ]);
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\d+'])]
    public function show(Evenement $event, EventService $eventService, RecommendationService $recommendationService): Response
    {
        try {
            $recommendations = $recommendationService->analyze($event);
        } catch (Exception) {
            $recommendations = [];
        }

        return $this->render('admin/event/show.html.twig', [
            'detail' => $eventService->buildDetail($event),
            'recommendations' => $recommendations,
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', requirements: ['id' => '\d+'])]
    public function edit(Evenement $event, Request $request, EntityManagerInterface $entityManager, ImageUploadService $imageUploadService, EvenementRepository $evenementRepository): Response
    {
        $form = $this->createForm(EventType::class, $event, [
            'category_suggestions' => $this->mergeCategorySuggestions($evenementRepository),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $image = $imageUploadService->upload($form->get('imageFile')->getData());
            if ($image) {
                $event->setImage($image);
            }

            $entityManager->flush();
            $this->addFlash('success', 'Evenement mis a jour.');

            return $this->redirectToRoute('admin_event_index');
        }

        return $this->render('admin/event/form.html.twig', [
            'form' => $form,
            'event' => $event,
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Evenement $event, Request $request, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete_event_'.$event->getId(), (string) $request->request->get('_token'))) {
            $connection = $entityManager->getConnection();

            try {
                $connection->beginTransaction();
                $schema = $connection->createSchemaManager();

                $snapshotIds = [];
                if ($schema->tablesExist(['pricing_snapshot'])) {
                    $snapshotIds = $connection->fetchFirstColumn(
                        'SELECT id_snapshot FROM pricing_snapshot WHERE id_evenement = ?',
                        [$event->getId()]
                    );
                }

                if ([] !== $snapshotIds && $schema->tablesExist(['pricing_recommendation'])) {
                    $connection->executeStatement(
                        'DELETE FROM pricing_recommendation WHERE id_snapshot IN (?)',
                        [$snapshotIds],
                        [ArrayParameterType::INTEGER]
                    );
                }

                $this->deleteIfTableExists($connection, 'checkin_event', 'DELETE FROM checkin_event WHERE id_evenement = ?', [$event->getId()]);
                $this->deleteIfTableExists($connection, 'reserver_event', 'DELETE FROM reserver_event WHERE id_evenement = ?', [$event->getId()]);
                $this->deleteIfTableExists($connection, 'pricing_snapshot', 'DELETE FROM pricing_snapshot WHERE id_evenement = ?', [$event->getId()]);
                $this->deleteIfTableExists($connection, 'promotion', 'DELETE FROM promotion WHERE id_evenement = ?', [$event->getId()]);
                $this->deleteIfTableExists($connection, 'planning_event', 'DELETE FROM planning_event WHERE id_evenement = ?', [$event->getId()]);
                $connection->executeStatement('DELETE FROM evenement WHERE id_evenement = ?', [$event->getId()]);

                $connection->commit();
                $this->addFlash('success', 'Evenement supprime.');
            } catch (Exception) {
                $connection->rollBack();
                $this->addFlash('danger', 'Suppression impossible avec la structure actuelle de la base.');
            }
        }

        return $this->redirectToRoute('admin_event_index');
    }

    /**
     * @return list<string>
     */
    private function mergeCategorySuggestions(EvenementRepository $evenementRepository): array
    {
        $merged = array_values(array_unique(array_merge(
            EventCategory::validationChoices(),
            $evenementRepository->findDistinctCategories()
        )));
        sort($merged, SORT_NATURAL | SORT_FLAG_CASE);

        return $merged;
    }

    /**
     * @param list<mixed> $params
     * @param array<int, int|\Doctrine\DBAL\ParameterType|ArrayParameterType|string> $types
     */
    private function deleteIfTableExists(Connection $connection, string $table, string $sql, array $params = [], array $types = []): void
    {
        if (!$connection->createSchemaManager()->tablesExist([$table])) {
            return;
        }

        if ([] === $types) {
            $connection->executeStatement($sql, $params);

            return;
        }

        $connection->executeStatement($sql, $params, $types);
    }
}
