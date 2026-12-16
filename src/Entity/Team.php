<?php

namespace App\Entity;

use App\Repository\TeamRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: TeamRepository::class)]
#[UniqueEntity(fields: ['name'], message: 'Cette écurie existe déjà.')]
class Team
{
    public const MAX_DRIVERS = 3;
    public const MAX_STARTERS = 2;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100, unique: true)]
    #[Assert\NotBlank(message: "Le nom de l'écurie est obligatoire")]
    #[Assert\Length(min: 3, max: 100)]
    private ?string $name = null;

    #[ORM\ManyToOne(inversedBy: 'teams')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: "L'écurie doit avoir un moteur")]
    private ?Engine $engine = null;

    /**
     * @var Collection<int, Driver>
     */
    #[ORM\OneToMany(targetEntity: Driver::class, mappedBy: 'team')]
    #[Assert\Count(max: self::MAX_DRIVERS, maxMessage: 'Une écurie ne peut pas avoir plus de {{ limit }} pilotes.')]
    private Collection $drivers;

    public function __construct()
    {
        $this->drivers = new ArrayCollection();
    }

    /**
     * Règle qui concerne toute l'écurie (et pas un seul champ) :
     * on ne peut pas l'écrire avec une simple contrainte, d'où le Callback.
     */
    #[Assert\Callback]
    public function validateStarters(ExecutionContextInterface $context): void
    {
        $starters = $this->drivers->filter(fn (Driver $driver) => $driver->isStarter());

        if ($starters->count() > self::MAX_STARTERS) {
            $context->buildViolation('Une écurie ne peut pas avoir plus de ' . self::MAX_STARTERS . ' pilotes titulaires.')
                ->atPath('drivers')
                ->addViolation();
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getEngine(): ?Engine
    {
        return $this->engine;
    }

    public function setEngine(?Engine $engine): static
    {
        $this->engine = $engine;

        return $this;
    }

    /**
     * @return Collection<int, Driver>
     */
    public function getDrivers(): Collection
    {
        return $this->drivers;
    }

    public function addDriver(Driver $driver): static
    {
        if (!$this->drivers->contains($driver)) {
            $this->drivers->add($driver);
            $driver->setTeam($this);
        }

        return $this;
    }

    // Pas de removeDriver() : un pilote ne peut pas être sans écurie,
    // on le change d'écurie avec addDriver() sur la nouvelle écurie.
}
