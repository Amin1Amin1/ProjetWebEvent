<?php

namespace App\Dto;

final readonly class BudgetOverview
{
    public function __construct(
        public ?float $budgetPrevisionnel,
        public float $depensesReelles,
        public float $revenusReels,
        public ?float $restant,
        public ?float $marge,
        public ?float $tauxConsommation,
        public bool $alerteDepassement,
        public string $statut,
    ) {
    }
}
