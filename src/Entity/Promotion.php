<?php

namespace App\Entity;

use App\Repository\PromotionRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: PromotionRepository::class)]
class Promotion
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_promotion')]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'promotions')]
    #[ORM\JoinColumn(name: 'id_evenement', referencedColumnName: 'id_evenement', nullable: false)]
    #[Assert\NotNull]
    private ?Evenement $evenement = null;

    #[ORM\Column(name: 'reduction')]
    #[Assert\Range(min: 0, max: 100)]
    private int $reductionPourcentage = 0;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    #[Assert\NotNull]
    private ?\DateTimeInterface $dateDebut = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    #[Assert\NotNull]
    private ?\DateTimeInterface $dateFin = null;

    #[Assert\Callback]
    public function validateDates(ExecutionContextInterface $context): void
    {
        if ($this->dateDebut && $this->dateFin && $this->dateFin < $this->dateDebut) {
            $context->buildViolation('La date de fin doit être supérieure ou égale à la date de début.')
                ->atPath('dateFin')
                ->addViolation();
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function __toString(): string
    {
        $eventTitle = $this->evenement?->getTitre() ?? 'Evenement';

        return sprintf('%s - %d%%', $eventTitle, $this->reductionPourcentage);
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
            $previousEvent->removePromotion($this);
        }

        if ($evenement && !$evenement->getPromotions()->contains($this)) {
            $evenement->addPromotion($this);
        }

        return $this;
    }

    public function getReductionPourcentage(): int
    {
        return $this->reductionPourcentage;
    }

    public function setReductionPourcentage(int $reductionPourcentage): self
    {
        $this->reductionPourcentage = $reductionPourcentage;

        return $this;
    }

    public function getDateDebut(): ?\DateTimeInterface
    {
        return $this->dateDebut;
    }

    public function setDateDebut(\DateTimeInterface $dateDebut): self
    {
        $this->dateDebut = $dateDebut;

        return $this;
    }

    public function getDateFin(): ?\DateTimeInterface
    {
        return $this->dateFin;
    }

    public function setDateFin(\DateTimeInterface $dateFin): self
    {
        $this->dateFin = $dateFin;

        return $this;
    }

    public function isActiveAt(\DateTimeInterface $date): bool
    {
        if (!$this->dateDebut || !$this->dateFin) {
            return false;
        }

        $currentDate = \DateTimeImmutable::createFromInterface($date)->setTime(0, 0);
        $startDate = \DateTimeImmutable::createFromInterface($this->dateDebut)->setTime(0, 0);
        $endDate = \DateTimeImmutable::createFromInterface($this->dateFin)->setTime(0, 0);

        return $currentDate >= $startDate && $currentDate <= $endDate;
    }

    public function isActiveNow(): bool
    {
        return $this->dateDebut && $this->dateFin
            ? $this->isActiveAt(new \DateTimeImmutable())
            : false;
    }

}
