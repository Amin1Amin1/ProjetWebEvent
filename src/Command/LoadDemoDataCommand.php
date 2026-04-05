<?php

namespace App\Command;

use App\Entity\BudgetDepense;
use App\Entity\Evenement;
use App\Entity\PlanningEvent;
use App\Entity\Promotion;
use App\Enum\EventCategory;
use App\Enum\PlanningStatus;
use App\Service\PricingService;
use App\Service\ReservationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:load-demo-data', description: 'Charge des donnees de demonstration TravelMate.')]
class LoadDemoDataCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ReservationService $reservationService,
        private readonly PricingService $pricingService,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $festival = (new Evenement())
            ->setTitre('TravelMate Music Escape')
            ->setDescription('Un festival urbain melangeant concerts live, food corners et experiences immersives.')
            ->setDateEvenement(new \DateTimeImmutable('+18 days'))
            ->setHeure(new \DateTimeImmutable('18:00'))
            ->setPrix(79.00)
            ->setCategorie(EventCategory::FESTIVAL)
            ->setBudgetPrevisionnel(18000)
            ->setSeuilAlerteBudgetaire(75);

        $culture = (new Evenement())
            ->setTitre('Escapade Culture & Patrimoine')
            ->setDescription('Parcours culturel premium avec visites guidees, conference et animations locales.')
            ->setDateEvenement(new \DateTimeImmutable('+8 days'))
            ->setHeure(new \DateTimeImmutable('10:00'))
            ->setPrix(45.00)
            ->setCategorie(EventCategory::CULTURE)
            ->setBudgetPrevisionnel(9000)
            ->setSeuilAlerteBudgetaire(70);

        $gastro = (new Evenement())
            ->setTitre('Voyage des Saveurs')
            ->setDescription('Experience gastronomique avec chefs invites, degustations et masterclasses.')
            ->setDateEvenement(new \DateTimeImmutable('+28 days'))
            ->setHeure(new \DateTimeImmutable('12:30'))
            ->setPrix(62.00)
            ->setCategorie(EventCategory::GASTRONOMIE)
            ->setBudgetPrevisionnel(12000)
            ->setSeuilAlerteBudgetaire(80);

        $t1Walk = (new Evenement())
            ->setTitre('Decouverte locale T1 (offert)')
            ->setDescription('Petite balade guidee offerte — palier T1 pour bonus et tirages.')
            ->setDateEvenement(new \DateTimeImmutable('+12 days'))
            ->setHeure(new \DateTimeImmutable('09:30'))
            ->setPrix(0.0)
            ->setCategorie(EventCategory::T1)
            ->setBudgetPrevisionnel(500)
            ->setSeuilAlerteBudgetaire(80);

        $t1Coffee = (new Evenement())
            ->setTitre('Pause cafe & rencontre T1 (offert)')
            ->setDescription('Moment convivial gratuit categorie T1.')
            ->setDateEvenement(new \DateTimeImmutable('+14 days'))
            ->setHeure(new \DateTimeImmutable('11:00'))
            ->setPrix(0.0)
            ->setCategorie(EventCategory::T1)
            ->setBudgetPrevisionnel(300)
            ->setSeuilAlerteBudgetaire(80);

        foreach ([$festival, $culture, $gastro, $t1Walk, $t1Coffee] as $event) {
            $this->entityManager->persist($event);
        }
        $this->entityManager->flush();

        $sessions = [
            [$festival, '+18 days', '18:00', '20:00', 120, 120, PlanningStatus::PLANIFIE],
            [$festival, '+18 days', '20:30', '23:00', 120, 110, PlanningStatus::PLANIFIE],
            [$culture, '+8 days', '10:00', '12:00', 70, 65, PlanningStatus::PLANIFIE],
            [$culture, '+8 days', '14:00', '16:00', 70, 62, PlanningStatus::PLANIFIE],
            [$gastro, '+28 days', '12:30', '14:30', 90, 85, PlanningStatus::PLANIFIE],
            [$gastro, '+28 days', '15:30', '18:00', 90, 90, PlanningStatus::PLANIFIE],
            [$t1Walk, '+12 days', '09:30', '11:00', 40, 40, PlanningStatus::PLANIFIE],
            [$t1Coffee, '+14 days', '11:00', '12:00', 35, 35, PlanningStatus::PLANIFIE],
        ];

        foreach ($sessions as [$event, $date, $start, $end, , $remaining, $status]) {
            $this->entityManager->persist(
                (new PlanningEvent())
                    ->setEvenement($event)
                    ->setDateSession(new \DateTimeImmutable($date))
                    ->setHeureDebut(new \DateTimeImmutable($start))
                    ->setHeureFin(new \DateTimeImmutable($end))
                    ->setPlacesRestantes($remaining)
                    ->setEtat($status)
            );
        }

        $this->entityManager->persist(
            (new Promotion())
                ->setEvenement($culture)
                ->setReductionPourcentage(20)
                ->setDateDebut(new \DateTimeImmutable('-1 day'))
                ->setDateFin(new \DateTimeImmutable('+6 days'))
        );

        $this->entityManager->persist(
            (new Promotion())
                ->setEvenement($festival)
                ->setReductionPourcentage(10)
                ->setDateDebut(new \DateTimeImmutable('today'))
                ->setDateFin(new \DateTimeImmutable('+5 days'))
        );

        $this->entityManager->persist(
            (new BudgetDepense())
                ->setEvenement($festival)
                ->setCategorie('Scene')
                ->setMontant(4800)
                ->setCommentaire('Location technique et sonorisation.')
                ->setDateDepense(new \DateTimeImmutable('-2 days'))
        );

        $this->entityManager->persist(
            (new BudgetDepense())
                ->setEvenement($culture)
                ->setCategorie('Intervenants')
                ->setMontant(2200)
                ->setCommentaire('Cachets et logistique des conferenciers.')
                ->setDateDepense(new \DateTimeImmutable('-1 day'))
        );

        $this->entityManager->flush();

        $firstSessionDate = static function (Evenement $e): \DateTimeImmutable {
            $p = $e->getPlanningEvents()->first();
            if (!$p instanceof PlanningEvent) {
                throw new \RuntimeException('Evenement sans session de planning.');
            }

            return \DateTimeImmutable::createFromInterface($p->getDateSession())->setTime(0, 0, 0);
        };

        $this->reservationService->createReservation($festival, 10, $firstSessionDate($festival));
        $this->reservationService->createReservation($festival, 8, $firstSessionDate($festival));
        $this->reservationService->createReservation($culture, 5, $firstSessionDate($culture));
        $this->reservationService->createReservation($gastro, 4, $firstSessionDate($gastro));

        $bigPurchase = $this->reservationService->createReservation($festival, 4, $firstSessionDate($festival));
        $this->reservationService->maybeGrantTierOneBonus($bigPurchase);

        $this->pricingService->analyze($festival);
        $this->pricingService->analyze($culture);

        $output->writeln('<info>Donnees TravelMate chargees.</info>');

        return Command::SUCCESS;
    }
}
