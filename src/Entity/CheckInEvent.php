<?php

namespace App\Entity;

use App\Enum\CheckInStatus;
use App\Repository\CheckInEventRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CheckInEventRepository::class)]
#[ORM\Table(name: 'checkin_event')]
class CheckInEvent
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_checkin')]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'checkInEvents')]
    #[ORM\JoinColumn(name: 'id_evenement', referencedColumnName: 'id_evenement', nullable: false)]
    #[Assert\NotNull]
    private ?Evenement $evenement = null;

    #[ORM\ManyToOne(inversedBy: 'checkInEvents')]
    #[ORM\JoinColumn(name: 'id_reservation', referencedColumnName: 'id_reservation', nullable: true)]
    private ?ReservationEvent $reservation = null;

    #[ORM\Column(name: 'code_ticket', length: 60)]
    #[Assert\Length(max: 60)]
    private string $codeTicket = '';

    #[ORM\Column(name: 'quantite_checkin')]
    #[Assert\PositiveOrZero]
    #[Assert\LessThanOrEqual(9999)]
    private int $quantiteCheckIn = 1;

    #[ORM\Column(name: 'statut', length: 30, enumType: CheckInStatus::class)]
    private CheckInStatus $statut = CheckInStatus::INVALIDE;

    #[ORM\Column(name: 'agent', length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    private ?string $agent = null;

    #[ORM\Column(name: 'note', length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $note = null;

    #[ORM\Column(name: 'date_checkin', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $dateCheckIn;

    public function __construct()
    {
        $this->dateCheckIn = new \DateTimeImmutable();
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
            $previousEvent->removeCheckInEvent($this);
        }

        if ($evenement && !$evenement->getCheckInEvents()->contains($this)) {
            $evenement->addCheckInEvent($this);
        }

        return $this;
    }

    public function getReservation(): ?ReservationEvent
    {
        return $this->reservation;
    }

    public function setReservation(?ReservationEvent $reservation): self
    {
        if ($this->reservation === $reservation) {
            return $this;
        }

        $previousReservation = $this->reservation;
        $this->reservation = $reservation;

        if ($previousReservation && $previousReservation !== $reservation) {
            $previousReservation->removeCheckInEvent($this);
        }

        if ($reservation && !$reservation->getCheckInEvents()->contains($this)) {
            $reservation->addCheckInEvent($this);
        }

        return $this;
    }

    public function getCodeTicket(): string
    {
        return $this->codeTicket;
    }

    public function setCodeTicket(string $codeTicket): self
    {
        $this->codeTicket = $codeTicket;

        return $this;
    }

    public function getQuantiteCheckIn(): int
    {
        return $this->quantiteCheckIn;
    }

    public function setQuantiteCheckIn(int $quantiteCheckIn): self
    {
        $this->quantiteCheckIn = $quantiteCheckIn;

        return $this;
    }

    public function getStatut(): CheckInStatus
    {
        return $this->statut;
    }

    public function setStatut(CheckInStatus $statut): self
    {
        $this->statut = $statut;

        return $this;
    }

    public function getAgent(): string
    {
        return $this->agent ?? '';
    }

    public function setAgent(string $agent): self
    {
        $this->agent = $agent;

        return $this;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function setNote(?string $note): self
    {
        $this->note = $note;

        return $this;
    }

    public function getDateCheckIn(): \DateTimeImmutable
    {
        return $this->dateCheckIn;
    }

    public function setDateCheckIn(\DateTimeImmutable $dateCheckIn): self
    {
        $this->dateCheckIn = $dateCheckIn;

        return $this;
    }
}
