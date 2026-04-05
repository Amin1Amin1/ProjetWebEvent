<?php

namespace App\Entity;

use App\Repository\EvenementRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: EvenementRepository::class)]
class Evenement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_evenement')]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 180)]
    private string $titre = '';

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 20000)]
    private string $description = '';

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    #[Assert\NotNull]
    private ?\DateTimeInterface $dateEvenement = null;

    #[ORM\Column(type: Types::TIME_MUTABLE)]
    #[Assert\NotNull]
    private ?\DateTimeInterface $heure = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Assert\NotNull]
    #[Assert\PositiveOrZero]
    #[Assert\LessThanOrEqual(value: '999999.99')]
    private string $prix = '0.00';

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message: 'Indiquez une catégorie.')]
    #[Assert\Length(max: 50)]
    private ?string $categorie = null;

    #[ORM\Column(name: 'statut', length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $image = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2, nullable: true)]
    #[Assert\PositiveOrZero]
    #[Assert\LessThanOrEqual(value: '99999999.99')]
    private ?string $budgetPrevisionnel = null;

    #[ORM\Column(name: 'seuil_alerte_budget_pct')]
    #[Assert\Range(min: 0, max: 100)]
    private int $seuilAlerteBudgetaire = 80;

    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, PlanningEvent> */
    #[ORM\OneToMany(mappedBy: 'evenement', targetEntity: PlanningEvent::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['dateSession' => 'ASC', 'heureDebut' => 'ASC'])]
    private Collection $planningEvents;

    /** @var Collection<int, Promotion> */
    #[ORM\OneToMany(mappedBy: 'evenement', targetEntity: Promotion::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['dateDebut' => 'DESC'])]
    private Collection $promotions;

    /** @var Collection<int, ReservationEvent> */
    #[ORM\OneToMany(mappedBy: 'evenement', targetEntity: ReservationEvent::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['dateReservation' => 'DESC'])]
    private Collection $reservations;

    /** @var Collection<int, BudgetDepense> */
    #[ORM\OneToMany(mappedBy: 'evenement', targetEntity: BudgetDepense::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['dateDepense' => 'DESC'])]
    private Collection $budgetDepenses;

    /** @var Collection<int, CheckInEvent> */
    #[ORM\OneToMany(mappedBy: 'evenement', targetEntity: CheckInEvent::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['dateCheckIn' => 'DESC'])]
    private Collection $checkInEvents;

    /** @var Collection<int, PricingSnapshot> */
    #[ORM\OneToMany(mappedBy: 'evenement', targetEntity: PricingSnapshot::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['createdAt' => 'DESC'])]
    private Collection $pricingSnapshots;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->planningEvents = new ArrayCollection();
        $this->promotions = new ArrayCollection();
        $this->reservations = new ArrayCollection();
        $this->budgetDepenses = new ArrayCollection();
        $this->checkInEvents = new ArrayCollection();
        $this->pricingSnapshots = new ArrayCollection();
    }

    public function __toString(): string
    {
        return $this->titre;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitre(): string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): self
    {
        $this->titre = $titre;

        return $this;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function getDateEvenement(): ?\DateTimeInterface
    {
        return $this->dateEvenement;
    }

    public function setDateEvenement(\DateTimeInterface $dateEvenement): self
    {
        $this->dateEvenement = $dateEvenement;

        return $this;
    }

    public function getHeure(): ?\DateTimeInterface
    {
        return $this->heure;
    }

    public function setHeure(\DateTimeInterface $heure): self
    {
        $this->heure = $heure;

        return $this;
    }

    public function getPrix(): float
    {
        return (float) $this->prix;
    }

    public function setPrix(float $prix): self
    {
        $this->prix = number_format($prix, 2, '.', '');

        return $this;
    }

    public function getCategorie(): ?string
    {
        return $this->categorie;
    }

    public function setCategorie(string|\BackedEnum $categorie): self
    {
        $this->categorie = $categorie instanceof \BackedEnum ? (string) $categorie->value : $categorie;

        return $this;
    }

    public function getImage(): ?string
    {
        if ($this->image && (str_contains($this->image, '\\') || preg_match('/^[A-Za-z]:/', $this->image))) {
            return null;
        }

        return $this->image;
    }

    public function setImage(?string $image): self
    {
        $this->image = $image;

        return $this;
    }

    public function getBudgetPrevisionnel(): ?float
    {
        return null === $this->budgetPrevisionnel ? null : (float) $this->budgetPrevisionnel;
    }

    public function setBudgetPrevisionnel(?float $budgetPrevisionnel): self
    {
        $this->budgetPrevisionnel = null === $budgetPrevisionnel ? null : number_format($budgetPrevisionnel, 2, '.', '');

        return $this;
    }

    public function getSeuilAlerteBudgetaire(): int
    {
        return $this->seuilAlerteBudgetaire;
    }

    public function setSeuilAlerteBudgetaire(int $seuilAlerteBudgetaire): self
    {
        $this->seuilAlerteBudgetaire = $seuilAlerteBudgetaire;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** @return Collection<int, PlanningEvent> */
    public function getPlanningEvents(): Collection
    {
        return $this->planningEvents;
    }

    public function addPlanningEvent(PlanningEvent $planningEvent): self
    {
        if (!$this->planningEvents->contains($planningEvent)) {
            $this->planningEvents->add($planningEvent);
            $planningEvent->setEvenement($this);
        }

        return $this;
    }

    public function removePlanningEvent(PlanningEvent $planningEvent): self
    {
        if ($this->planningEvents->removeElement($planningEvent) && $planningEvent->getEvenement() === $this) {
            $planningEvent->setEvenement(null);
        }

        return $this;
    }

    /** @return Collection<int, Promotion> */
    public function getPromotions(): Collection
    {
        return $this->promotions;
    }

    public function addPromotion(Promotion $promotion): self
    {
        if (!$this->promotions->contains($promotion)) {
            $this->promotions->add($promotion);
            $promotion->setEvenement($this);
        }

        return $this;
    }

    public function removePromotion(Promotion $promotion): self
    {
        if ($this->promotions->removeElement($promotion) && $promotion->getEvenement() === $this) {
            $promotion->setEvenement(null);
        }

        return $this;
    }

    /** @return Collection<int, ReservationEvent> */
    public function getReservations(): Collection
    {
        return $this->reservations;
    }

    public function addReservation(ReservationEvent $reservation): self
    {
        if (!$this->reservations->contains($reservation)) {
            $this->reservations->add($reservation);
            $reservation->setEvenement($this);
        }

        return $this;
    }

    public function removeReservation(ReservationEvent $reservation): self
    {
        if ($this->reservations->removeElement($reservation) && $reservation->getEvenement() === $this) {
            $reservation->setEvenement(null);
        }

        return $this;
    }

    /** @return Collection<int, BudgetDepense> */
    public function getBudgetDepenses(): Collection
    {
        return $this->budgetDepenses;
    }

    public function addBudgetDepense(BudgetDepense $budgetDepense): self
    {
        if (!$this->budgetDepenses->contains($budgetDepense)) {
            $this->budgetDepenses->add($budgetDepense);
            $budgetDepense->setEvenement($this);
        }

        return $this;
    }

    public function removeBudgetDepense(BudgetDepense $budgetDepense): self
    {
        if ($this->budgetDepenses->removeElement($budgetDepense) && $budgetDepense->getEvenement() === $this) {
            $budgetDepense->setEvenement(null);
        }

        return $this;
    }

    /** @return Collection<int, CheckInEvent> */
    public function getCheckInEvents(): Collection
    {
        return $this->checkInEvents;
    }

    public function addCheckInEvent(CheckInEvent $checkInEvent): self
    {
        if (!$this->checkInEvents->contains($checkInEvent)) {
            $this->checkInEvents->add($checkInEvent);
            $checkInEvent->setEvenement($this);
        }

        return $this;
    }

    public function removeCheckInEvent(CheckInEvent $checkInEvent): self
    {
        if ($this->checkInEvents->removeElement($checkInEvent) && $checkInEvent->getEvenement() === $this) {
            $checkInEvent->setEvenement(null);
        }

        return $this;
    }

    /** @return Collection<int, PricingSnapshot> */
    public function getPricingSnapshots(): Collection
    {
        return $this->pricingSnapshots;
    }

    public function addPricingSnapshot(PricingSnapshot $pricingSnapshot): self
    {
        if (!$this->pricingSnapshots->contains($pricingSnapshot)) {
            $this->pricingSnapshots->add($pricingSnapshot);
            $pricingSnapshot->setEvenement($this);
        }

        return $this;
    }

    public function removePricingSnapshot(PricingSnapshot $pricingSnapshot): self
    {
        if ($this->pricingSnapshots->removeElement($pricingSnapshot) && $pricingSnapshot->getEvenement() === $this) {
            $pricingSnapshot->setEvenement(null);
        }

        return $this;
    }
}
