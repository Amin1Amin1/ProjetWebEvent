<?php

namespace App\Service;

use App\Dto\BudgetOverview;
use App\Entity\Evenement;
use App\Repository\BudgetDepenseRepository;
use App\Repository\ReservationEventRepository;

class BudgetService
{
    public function __construct(
        private readonly BudgetDepenseRepository $budgetDepenseRepository,
        private readonly ReservationEventRepository $reservationRepository,
    ) {
    }

    public function buildOverview(Evenement $evenement): BudgetOverview
    {
        $budget = $evenement->getBudgetPrevisionnel();
        $depenses = $this->budgetDepenseRepository->totalForEvent($evenement);
        $revenus = (float) array_sum(array_map(
            static fn ($reservation) => $reservation->getTotalPaye(),
            $evenement->getReservations()->toArray(),
        ));

        if (null === $budget || $budget <= 0) {
            return new BudgetOverview($budget, $depenses, $revenus, null, null, null, false, 'Budget previsionnel non defini');
        }

        $restant = round($budget - $depenses, 2);
        $marge = round($revenus - $depenses, 2);
        $taux = round(($depenses / $budget) * 100, 2);
        $alerte = $taux >= $evenement->getSeuilAlerteBudgetaire();

        $statut = 'Budget sous controle';
        if ($depenses > $budget) {
            $statut = 'Depassement budgetaire';
        } elseif ($alerte) {
            $statut = 'Alerte : seuil de consommation atteint';
        }

        return new BudgetOverview($budget, $depenses, $revenus, $restant, $marge, $taux, $depenses > $budget, $statut);
    }
}
