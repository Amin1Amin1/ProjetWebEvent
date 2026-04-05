<?php

namespace App\Entity;

use App\Repository\ReservationEventRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ReservationEventRepository::class)]
#[ORM\Table(name: 'reserver_event')]
class ReservationEvent
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_reservation')]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'reservations')]
    #[ORM\JoinColumn(name: 'id_evenement', referencedColumnName: 'id_evenement', nullable: false)]
    private ?Evenement $evenement = null;

    #[ORM\Column]
    #[Assert\Range(min: 1, max: 9999)]
    private int $quantite = 1;

    #[ORM\Column(name: 'prix_unitaire_base', type: Types::FLOAT)]
    #[Assert\PositiveOrZero]
    #[Assert\LessThanOrEqual(999999.99)]
    private float $prixUnitaireBase = 0.0;

    #[ORM\Column(name: 'reduction_appliquee', type: Types::FLOAT)]
    #[Assert\Range(min: 0, max: 100)]
    private float $reductionAppliquee = 0.0;

    #[ORM\Column(name: 'prix_unitaire_final', type: Types::FLOAT)]
    #[Assert\PositiveOrZero]
    #[Assert\LessThanOrEqual(999999.99)]
    private float $prixUnitaireFinal = 0.0;

    #[ORM\Column(name: 'total_paye', type: Types::FLOAT)]
    #[Assert\PositiveOrZero]
    #[Assert\LessThanOrEqual(99999999.99)]
    private float $totalPaye = 0.0;

    #[ORM\Column(name: 'date_reservation', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $dateReservation;

    #[ORM\Column(name: 'date_session_choisie', type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $dateSessionChoisie = null;

    #[ORM\Column(name: 'code_ticket', length: 50)]
    #[Assert\Length(max: 50)]
    private string $codeTicket = '';

    /** @var Collection<int, CheckInEvent> */
    #[ORM\OneToMany(mappedBy: 'reservation', targetEntity: CheckInEvent::class)]
    #[ORM\OrderBy(['dateCheckIn' => 'DESC'])]
    private Collection $checkInEvents;

    public function __construct()
    {
        $this->dateReservation = new \DateTimeImmutable();
        $this->checkInEvents = new ArrayCollection();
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
            $previousEvent->removeReservation($this);
        }

        if ($evenement && !$evenement->getReservations()->contains($this)) {
            $evenement->addReservation($this);
        }

        return $this;
    }

    public function getQuantite(): int
    {
        return $this->quantite;
    }

    public function setQuantite(int $quantite): self
    {
        $this->quantite = $quantite;

        return $this;
    }

    public function getPrixUnitaireBase(): float
    {
        return (float) $this->prixUnitaireBase;
    }

    public function setPrixUnitaireBase(float $prixUnitaireBase): self
    {
        $this->prixUnitaireBase = round($prixUnitaireBase, 2);

        return $this;
    }

    public function getReductionAppliquee(): float
    {
        return $this->reductionAppliquee;
    }

    public function setReductionAppliquee(float $reductionAppliquee): self
    {
        $this->reductionAppliquee = round($reductionAppliquee, 2);

        return $this;
    }

    public function getPrixUnitaireFinal(): float
    {
        return (float) $this->prixUnitaireFinal;
    }

    public function setPrixUnitaireFinal(float $prixUnitaireFinal): self
    {
        $this->prixUnitaireFinal = round($prixUnitaireFinal, 2);

        return $this;
    }

    public function getTotalPaye(): float
    {
        return (float) $this->totalPaye;
    }

    public function setTotalPaye(float $totalPaye): self
    {
        $this->totalPaye = round($totalPaye, 2);

        return $this;
    }

    public function getDateReservation(): \DateTimeImmutable
    {
        return $this->dateReservation;
    }

    public function setDateReservation(\DateTimeImmutable $dateReservation): self
    {
        $this->dateReservation = $dateReservation;

        return $this;
    }

    public function getCodeTicket(): string
    {
        if ($this->codeTicket) {
            return $this->codeTicket;
        }

        return $this->id ? 'RES-'.$this->id : 'RES-PENDING';
    }

    public function setCodeTicket(string $codeTicket): self
    {
        $this->codeTicket = $codeTicket;

        return $this;
    }

    public function getDateSessionChoisie(): ?\DateTimeImmutable
    {
        return $this->dateSessionChoisie;
    }

    public function setDateSessionChoisie(?\DateTimeInterface $dateSessionChoisie): self
    {
        $this->dateSessionChoisie = $dateSessionChoisie === null
            ? null
            : \DateTimeImmutable::createFromInterface($dateSessionChoisie);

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
            $checkInEvent->setReservation($this);
        }

        return $this;
    }

    public function removeCheckInEvent(CheckInEvent $checkInEvent): self
    {
        if ($this->checkInEvents->removeElement($checkInEvent) && $checkInEvent->getReservation() === $this) {
            $checkInEvent->setReservation(null);
        }

        return $this;
    }
}
