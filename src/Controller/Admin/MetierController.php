<?php

namespace App\Controller\Admin;

use App\Form\StrategicBriefIaType;
use App\Service\AdvancedMetierService;
use App\Service\StrategicBriefIaService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/metier', name: 'admin_metier_')]
class MetierController extends AbstractController
{
    #[Route('/avance', name: 'avance')]
    public function avance(AdvancedMetierService $advancedMetierService): Response
    {
        return $this->render('admin/metier/avance.html.twig', [
            'dashboard' => $advancedMetierService->buildDashboard(),
        ]);
    }

    #[Route('/ia', name: 'ia')]
    public function ia(Request $request, StrategicBriefIaService $strategicBriefIaService): Response
    {
        $form = $this->createForm(StrategicBriefIaType::class);
        $form->handleRequest($request);
        $result = null;

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $result = $strategicBriefIaService->generate(
                $data['evenement'],
                (string) ($data['focus'] ?? ''),
            );
        }

        return $this->render('admin/metier/ia.html.twig', [
            'form' => $form,
            'result' => $result,
        ]);
    }
}
