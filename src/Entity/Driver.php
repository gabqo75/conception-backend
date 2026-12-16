<?php

namespace App\Entity;

use App\Repository\DriverRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: DriverRepository::class)]
class Driver
{
    public const STATUS_ACTIVE = 'actif';
    public const STATUS_SUSPENDED = 'suspendu';
    public const DEFAULT_LICENSE_POINTS = 12;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message: 'Le prénom est obligatoire')]
    #[Assert\Length(min: 3, max: 50)]
    private ?string $firstName = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'Le nom est obligatoire')]
    #[Assert\Length(min: 3, max: 150)]
    private ?string $lastName = null;

    #[ORM\Column]
    #[Assert\Range(min: 0, max: self::DEFAULT_LICENSE_POINTS)]
    private int $licensePoints = self::DEFAULT_LICENSE_POINTS;

    // Date à laquelle le pilote a commencé la Formule 1
    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull(message: 'La date de début en F1 est obligatoire')]
    private ?\DateTimeImmutable $startedAt = null;

    // true = titulaire, false = réserviste
    #[ORM\Column]
    private bool $isStarter = false;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: [self::STATUS_ACTIVE, self::STATUS_SUSPENDED])]
    private string $status = self::STATUS_ACTIVE;

    // nullable: false => un pilote ne peut pas être sans écurie
    #[ORM\ManyToOne(inversedBy: 'drivers')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Un pilote doit appartenir à une écurie')]
    private ?Team $team = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): static
    {
        $this->firstName = $firstName;

        return $this;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): static
    {
        $this->lastName = $lastName;

        return $this;
    }

    public function getLicensePoints(): int
    {
        return $this->licensePoints;
    }

    public function setLicensePoints(int $licensePoints): static
    {
        $this->licensePoints = $licensePoints;

        return $this;
    }

    public function getStartedAt(): ?\DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function setStartedAt(\DateTimeImmutable $startedAt): static
    {
        $this->startedAt = $startedAt;

        return $this;
    }

    public function isStarter(): bool
    {
        return $this->isStarter;
    }

    public function setIsStarter(bool $isStarter): static
    {
        $this->isStarter = $isStarter;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getTeam(): ?Team
    {
        return $this->team;
    }

    public function setTeam(Team $team): static
    {
        $this->team = $team;

        return $this;
    }
}
