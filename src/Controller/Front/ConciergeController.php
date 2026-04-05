<?php

namespace App\Controller\Front;

use App\Form\ConciergeType;
use App\Repository\EvenementRepository;
use App\Service\ConciergeService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ConciergeController extends AbstractController
{
    #[Route('/concierge-ia', name: 'front_concierge')]
    public function index(
        Request $request,
        ConciergeService $conciergeService,
        EvenementRepository $evenementRepository,
    ): Response {
        $categories = $evenementRepository->findDistinctCategories();

        $form = $this->createForm(ConciergeType::class, null, [
            'category_choices' => $categories,
        ]);
        $form->handleRequest($request);

        $result = null;
        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $rawBudget = $data['maxBudget'] ?? null;
            $budget = null;
            if (null !== $rawBudget && '' !== $rawBudget) {
                $budget = max(0.0, (float) $rawBudget);
            }
            $result = $conciergeService->advise(
                (string) $data['preferences'],
                $budget,
                '' !== (string) ($data['categorie'] ?? '') ? (string) $data['categorie'] : null,
            );
        }

        return $this->render('front/concierge/index.html.twig', [
            'form' => $form,
            'result' => $result,
        ]);
    }
}
