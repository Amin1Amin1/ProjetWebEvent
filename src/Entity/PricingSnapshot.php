<?php

namespace App\Entity;

use App\Repository\PricingSnapshotRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PricingSnapshotRepository::class)]
class PricingSnapshot
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_snapshot')]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'pricingSnapshots')]
    #[ORM\JoinColumn(name: 'id_evenement', referencedColumnName: 'id_evenement', nullable: false)]
    private ?Evenement $evenement = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private string $currentPrice = '0.00';

    #[ORM\Column(type: Types::DECIMAL, precision: 5, scale: 2)]
    private string $fillRate = '0.00';

    #[ORM\Column(name: 'days_until_event')]
    private int $daysBeforeEvent = 0;

    #[ORM\Column(name: 'bookings_last_7d')]
    private int $recentReservations = 0;

    #[ORM\Column(name: 'has_active_promo')]
    private bool $activePromotion = false;

    private int $reservedTickets = 0;

    private int $remainingSeats = 0;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, PricingRecommendation> */
    #[ORM\OneToMany(mappedBy: 'snapshot', targetEntity: PricingRecommendation::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['createdAt' => 'DESC'])]
    private Collection $recommendations;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->recommendations = new ArrayCollection();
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
            $previousEvent->removePricingSnapshot($this);
        }

        if ($evenement && !$evenement->getPricingSnapshots()->contains($this)) {
            $evenement->addPricingSnapshot($this);
        }

        return $this;
    }

    public function getCurrentPrice(): float
    {
        return (float) $this->currentPrice;
    }

    public function setCurrentPrice(float $currentPrice): self
    {
        $this->currentPrice = number_format($currentPrice, 2, '.', '');

        return $this;
    }

    public function getFillRate(): float
    {
        return (float) $this->fillRate;
    }

    public function setFillRate(float $fillRate): self
    {
        $this->fillRate = number_format($fillRate, 2, '.', '');

        return $this;
    }

    public function getDaysBeforeEvent(): int
    {
        return $this->daysBeforeEvent;
    }

    public function setDaysBeforeEvent(int $daysBeforeEvent): self
    {
        $this->daysBeforeEvent = $daysBeforeEvent;

        return $this;
    }

    public function getRecentReservations(): int
    {
        return $this->recentReservations;
    }

    public function setRecentReservations(int $recentReservations): self
    {
        $this->recentReservations = $recentReservations;

        return $this;
    }

    public function hasActivePromotion(): bool
    {
        return $this->activePromotion;
    }

    public function setActivePromotion(bool $activePromotion): self
    {
        $this->activePromotion = $activePromotion;

        return $this;
    }

    public function getReservedTickets(): int
    {
        return $this->reservedTickets;
    }

    public function setReservedTickets(int $reservedTickets): self
    {
        $this->reservedTickets = $reservedTickets;

        return $this;
    }

    public function getRemainingSeats(): int
    {
        return $this->remainingSeats;
    }

    public function setRemainingSeats(int $remainingSeats): self
    {
        $this->remainingSeats = $remainingSeats;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** @return Collection<int, PricingRecommendation> */
    public function getRecommendations(): Collection
    {
        return $this->recommendations;
    }

    public function addRecommendation(PricingRecommendation $recommendation): self
    {
        if (!$this->recommendations->contains($recommendation)) {
            $this->recommendations->add($recommendation);
            $recommendation->setSnapshot($this);
        }

        return $this;
    }

    public function removeRecommendation(PricingRecommendation $recommendation): self
    {
        if ($this->recommendations->removeElement($recommendation) && $recommendation->getSnapshot() === $this) {
            $recommendation->setSnapshot(null);
        }

        return $this;
    }
}
