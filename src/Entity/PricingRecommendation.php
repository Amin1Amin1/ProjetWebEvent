<?php

namespace App\Entity;

use App\Repository\PricingRecommendationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PricingRecommendationRepository::class)]
class PricingRecommendation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_recommendation')]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'recommendations')]
    #[ORM\JoinColumn(name: 'id_snapshot', referencedColumnName: 'id_snapshot', nullable: false)]
    private ?PricingSnapshot $snapshot = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private string $recommendedPrice = '0.00';

    #[ORM\Column(name: 'confidence_pct', length: 20)]
    private string $confidenceLevel = 'MEDIUM';

    #[ORM\Column(type: Types::TEXT)]
    private string $reasoning = '';

    #[ORM\Column(name: 'projected_revenue_delta', type: Types::DECIMAL, precision: 10, scale: 2)]
    private string $estimatedRevenueImpact = '0.00';

    #[ORM\Column(length: 20)]
    private string $status = 'PENDING';

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $appliedAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSnapshot(): ?PricingSnapshot
    {
        return $this->snapshot;
    }

    public function setSnapshot(?PricingSnapshot $snapshot): self
    {
        if ($this->snapshot === $snapshot) {
            return $this;
        }

        $previousSnapshot = $this->snapshot;
        $this->snapshot = $snapshot;

        if ($previousSnapshot && $previousSnapshot !== $snapshot) {
            $previousSnapshot->removeRecommendation($this);
        }

        if ($snapshot && !$snapshot->getRecommendations()->contains($this)) {
            $snapshot->addRecommendation($this);
        }

        return $this;
    }

    public function getRecommendedPrice(): float
    {
        return (float) $this->recommendedPrice;
    }

    public function setRecommendedPrice(float $recommendedPrice): self
    {
        $this->recommendedPrice = number_format($recommendedPrice, 2, '.', '');

        return $this;
    }

    public function getConfidenceLevel(): string
    {
        return $this->confidenceLevel;
    }

    public function setConfidenceLevel(string $confidenceLevel): self
    {
        $this->confidenceLevel = $confidenceLevel;

        return $this;
    }

    public function getReasoning(): string
    {
        return $this->reasoning;
    }

    public function setReasoning(string $reasoning): self
    {
        $this->reasoning = $reasoning;

        return $this;
    }

    public function getEstimatedRevenueImpact(): float
    {
        return (float) $this->estimatedRevenueImpact;
    }

    public function setEstimatedRevenueImpact(float $estimatedRevenueImpact): self
    {
        $this->estimatedRevenueImpact = number_format($estimatedRevenueImpact, 2, '.', '');

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string|\BackedEnum $status): self
    {
        $this->status = $status instanceof \BackedEnum ? (string) $status->value : $status;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getAppliedAt(): ?\DateTimeImmutable
    {
        return $this->appliedAt;
    }

    public function setAppliedAt(?\DateTimeImmutable $appliedAt): self
    {
        $this->appliedAt = $appliedAt;

        return $this;
    }
}
