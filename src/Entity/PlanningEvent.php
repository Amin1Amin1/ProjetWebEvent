<?php

namespace App\Entity;

use App\Enum\PlanningStatus;
use App\Repository\PlanningEventRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: PlanningEventRepository::class)]
class PlanningEvent
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_planning')]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'planningEvents')]
    #[ORM\JoinColumn(name: 'id_evenement', referencedColumnName: 'id_evenement', nullable: false)]
    #[Assert\NotNull]
    private ?Evenement $evenement = null;

    #[ORM\Column(name: 'date_planning', type: Types::DATE_MUTABLE)]
    #[Assert\NotNull]
    private ?\DateTimeInterface $dateSession = null;

    #[ORM\Column(type: Types::TIME_MUTABLE)]
    #[Assert\NotNull]
    private ?\DateTimeInterface $heureDebut = null;

    #[ORM\Column(type: Types::TIME_MUTABLE)]
    #[Assert\NotNull]
    private ?\DateTimeInterface $heureFin = null;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    #[Assert\LessThanOrEqual(100000)]
    private int $placesRestantes = 0;

    #[ORM\Column(length: 20)]
    #[Assert\NotNull]
    #[Assert\Choice(callback: [PlanningStatus::class, 'validationChoices'])]
    private ?string $etat = null;

    #[Assert\Callback]
    public function validateSchedule(ExecutionContextInterface $context): void
    {
        if ($this->heureDebut && $this->heureFin && $this->heureFin <= $this->heureDebut) {
            $context->buildViolation('L\'heure de fin doit être postérieure à l\'heure de début.')
                ->atPath('heureFin')
                ->addViolation();
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEvenement(): ?Evenement
    {
        return $this->evenement;
    }

    public function setEvenement(?Evenement $evenement): self
    {
        if ($this->evenement === $evenement) {
            return $this;
        }

        $previousEvent = $this->evenement;
        $this->evenement = $evenement;

        if ($previousEvent && $previousEvent !== $evenement) {
            $previousEvent->removePlanningEvent($this);
        }

        if ($evenement && !$evenement->getPlanningEvents()->contains($this)) {
            $evenement->addPlanningEvent($this);
        }

        return $this;
    }

    public function getDateSession(): ?\DateTimeInterface
    {
        return $this->dateSession;
    }

    public function setDateSession(\DateTimeInterface $dateSession): self
    {
        $this->dateSession = $dateSession;

        return $this;
    }

    public function getHeureDebut(): ?\DateTimeInterface
    {
        return $this->heureDebut;
    }

    public function setHeureDebut(\DateTimeInterface $heureDebut): self
    {
        $this->heureDebut = $heureDebut;

        return $this;
    }

    public function getHeureFin(): ?\DateTimeInterface
    {
        return $this->heureFin;
    }

    public function setHeureFin(\DateTimeInterface $heureFin): self
    {
        $this->heureFin = $heureFin;

        return $this;
    }

    public function getPlacesRestantes(): int
    {
        return $this->placesRestantes;
    }

    public function setPlacesRestantes(int $placesRestantes): self
    {
        $this->placesRestantes = $placesRestantes;

        return $this;
    }

    public function getEtat(): ?string
    {
        return $this->etat;
    }

    public function setEtat(string|\BackedEnum $etat): self
    {
        $this->etat = $etat instanceof \BackedEnum ? (string) $etat->value : $etat;

        return $this;
    }
}
