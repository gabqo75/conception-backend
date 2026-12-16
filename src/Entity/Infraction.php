<?php

namespace App\Entity;

use App\Repository\InfractionRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: InfractionRepository::class)]
class Infraction
{
    public const MAX_PENALTY_POINTS = 12;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'Le nom de la course est obligatoire')]
    #[Assert\Length(min: 3, max: 150)]
    private ?string $raceName = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'La description est obligatoire')]
    private ?string $description = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull(message: "La date de l'infraction est obligatoire")]
    private ?\DateTimeImmutable $occurredAt = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    #[Assert\Positive(message: "Le montant de l'amende doit être positif")]
    private ?string $fineAmount = null;

    #[ORM\Column(nullable: true)]
    #[Assert\Range(min: 1, max: self::MAX_PENALTY_POINTS)]
    private ?int $penaltyPoints = null;

    #[ORM\ManyToOne]
    private ?Driver $driver = null;

    #[ORM\ManyToOne]
    private ?Team $team = null;

    #[Assert\Callback]
    public function validateTargetAndSanction(ExecutionContextInterface $context): void
    {
        if (($this->driver === null) === ($this->team === null)) {
            $context->buildViolation("L'infraction doit viser soit un pilote, soit une écurie.")
                ->atPath('driver')
                ->addViolation();
        }

        if ($this->fineAmount === null && $this->penaltyPoints === null) {
            $context->buildViolation('Il faut une amende et/ou une pénalité.')
                ->atPath('fineAmount')
                ->addViolation();
        }

        if ($this->team !== null && $this->penaltyPoints !== null) {
            $context->buildViolation('Une écurie ne peut recevoir que des amendes, pas des points de pénalité.')
                ->atPath('penaltyPoints')
                ->addViolation();
        }

        if ($this->driver !== null && $this->penaltyPoints !== null
            && $this->penaltyPoints > $this->driver->getLicensePoints()) {
            $context->buildViolation('Le pilote n\'a plus que {{ points }} point(s) sur sa licence : impossible de dépasser 12 points d\'infraction.')
                ->setParameter('{{ points }}', (string) $this->driver->getLicensePoints())
                ->atPath('penaltyPoints')
                ->addViolation();
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRaceName(): ?string
    {
        return $this->raceName;
    }

    public function setRaceName(string $raceName): static
    {
        $this->raceName = $raceName;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getOccurredAt(): ?\DateTimeImmutable
    {
        return $this->occurredAt;
    }

    public function setOccurredAt(\DateTimeImmutable $occurredAt): static
    {
        $this->occurredAt = $occurredAt;

        return $this;
    }

    public function getFineAmount(): ?string
    {
        return $this->fineAmount;
    }

    public function setFineAmount(?string $fineAmount): static
    {
        $this->fineAmount = $fineAmount;

        return $this;
    }

    public function getPenaltyPoints(): ?int
    {
        return $this->penaltyPoints;
    }

    public function setPenaltyPoints(?int $penaltyPoints): static
    {
        $this->penaltyPoints = $penaltyPoints;

        return $this;
    }

    public function getDriver(): ?Driver
    {
        return $this->driver;
    }

    public function setDriver(?Driver $driver): static
    {
        $this->driver = $driver;

        return $this;
    }

    public function getTeam(): ?Team
    {
        return $this->team;
    }

    public function setTeam(?Team $team): static
    {
        $this->team = $team;

        return $this;
    }
}
