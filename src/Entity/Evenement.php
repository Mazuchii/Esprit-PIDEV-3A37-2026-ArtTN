<?php

namespace App\Entity;

use App\Repository\EvenementRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: EvenementRepository::class)]
#[ORM\Table(name: 'events')]
class Evenement
{
    public const DEFAULT_CAPACITY = 80;

    public const CATEGORIES = [
        'EXPOSITION',
        'CONFERENCE',
        'ATELIER',
        'VISITE_GUIDEE',
        'SPECTACLE',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id', type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(name: 'title', length: 200)]
    #[Assert\NotBlank(message: 'Le titre est obligatoire.')]
    #[Assert\Length(
        min: 3,
        max: 200,
        minMessage: 'Le titre doit contenir au minimum 3 caractères.',
        maxMessage: 'Le titre ne peut pas dépasser 200 caractères.'
    )]
    private ?string $titre = null;

    #[ORM\Column(name: 'description', type: Types::TEXT, nullable: true)]
    #[Assert\Length(
        max: 5000,
        maxMessage: 'La description ne peut pas dépasser 5000 caractères.'
    )]
    private ?string $description = null;

    #[ORM\Column(name: 'event_date', type: Types::DATE_MUTABLE)]
    #[Assert\NotBlank(message: 'La date est obligatoire.')]
    private ?\DateTimeInterface $dateEvenement = null;

    #[ORM\Column(name: 'event_time', type: Types::TIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $eventTime = null;

    #[ORM\Column(name: 'location', length: 200, nullable: true)]
    #[Assert\Length(
        max: 200,
        maxMessage: 'Le lieu ne peut pas dépasser 200 caractères.'
    )]
    private ?string $lieu = null;

    #[ORM\Column(name: 'max_capacity', type: 'integer', nullable: true)]
    #[Assert\Positive(message: 'La capacité maximale doit être supérieure à 0.')]
    private ?int $maxCapacity = null;

    #[ORM\Column(name: 'current_capacity', type: 'integer', options: ['default' => 0])]
    private ?int $currentCapacity = 0;

    #[ORM\Column(name: 'price', type: 'decimal', precision: 10, scale: 2, nullable: true)]
    #[Assert\PositiveOrZero(message: 'Le prix doit être positif ou zéro.')]
    private ?string $prix = null;

    #[ORM\Column(name: 'image_url', length: 255, nullable: true)]
    private ?string $image = null;

    #[ORM\Column(name: 'category', length: 100, nullable: true)]
    private ?string $categorie = null;

    #[ORM\Column(name: 'status', length: 50, options: ['default' => 'UPCOMING'])]
    private ?string $status = 'UPCOMING';

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_MUTABLE, options: ['default' => 'CURRENT_TIMESTAMP'])]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(name: 'updated_at', type: Types::DATETIME_MUTABLE, nullable: true, columnDefinition: 'DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP')]
    private ?\DateTimeInterface $updatedAt = null;

    #[ORM\Transient]
    private ?float $lat = null;

    #[ORM\Transient]
    private ?float $lng = null;

    #[ORM\Transient]
    private ?string $adresse = null;

    #[ORM\Transient]
    private ?string $motsCles = null;

    #[ORM\Transient]
    private ?User $createdBy = null;

    /**
     * @var Collection<int, Reservation>
     */
    #[ORM\OneToMany(targetEntity: Reservation::class, mappedBy: 'evenement', orphanRemoval: true)]
    private Collection $reservations;

    /**
     * @var Collection<int, Pack>
     */
    #[ORM\OneToMany(targetEntity: Pack::class, mappedBy: 'evenement', orphanRemoval: true)]
    private Collection $packs;

    public function __construct()
    {
        $this->reservations = new ArrayCollection();
        $this->packs = new ArrayCollection();
        $this->createdAt = new \DateTime();
        $this->maxCapacity = self::DEFAULT_CAPACITY;
        $this->currentCapacity = 0;
        $this->status = 'UPCOMING';
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitre(): ?string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): static
    {
        $this->titre = $titre;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;
        return $this;
    }

    public function getDateEvenement(): ?\DateTimeInterface
    {
        return $this->dateEvenement;
    }

    public function setDateEvenement(\DateTimeInterface $dateEvenement): static
    {
        $dateMutable = $dateEvenement instanceof \DateTimeImmutable
            ? \DateTime::createFromImmutable($dateEvenement)
            : $dateEvenement;

        $this->dateEvenement = $dateMutable;
        $this->eventTime = $dateMutable;
        return $this;
    }

    public function getEventTime(): ?\DateTimeInterface
    {
        return $this->eventTime;
    }

    public function setEventTime(?\DateTimeInterface $eventTime): static
    {
        $this->eventTime = $eventTime;
        return $this;
    }

    public function getLieu(): ?string
    {
        return $this->lieu;
    }

    public function setLieu(?string $lieu): static
    {
        $this->lieu = $lieu;
        return $this;
    }

    public function getMaxCapacity(): ?int
    {
        return $this->maxCapacity;
    }

    public function setMaxCapacity(?int $maxCapacity): static
    {
        $this->maxCapacity = $maxCapacity;
        return $this;
    }

    public function getCurrentCapacity(): ?int
    {
        return $this->currentCapacity;
    }

    public function setCurrentCapacity(int $currentCapacity): static
    {
        $this->currentCapacity = $currentCapacity;
        return $this;
    }

    // Alias pour compatibilité
    public function getNbPlaces(): ?int
    {
        return self::DEFAULT_CAPACITY;
    }

    public function setNbPlaces(?int $nbPlaces): static
    {
        $this->maxCapacity = self::DEFAULT_CAPACITY;
        return $this;
    }

    public function getPrix(): ?string
    {
        return $this->prix;
    }

    public function setPrix(?string $prix): static
    {
        $this->prix = $prix;
        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): static
    {
        $this->image = $image;
        return $this;
    }

    public function getCategorie(): ?string
    {
        return $this->categorie;
    }

    public function setCategorie(?string $categorie): static
    {
        $this->categorie = $categorie;
        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeInterface $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeInterface $updatedAt): static
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    public function getLat(): ?float
    {
        return $this->lat;
    }

    public function setLat(?float $lat): static
    {
        $this->lat = $lat;
        return $this;
    }

    public function getLng(): ?float
    {
        return $this->lng;
    }

    public function setLng(?float $lng): static
    {
        $this->lng = $lng;
        return $this;
    }

    public function getAdresse(): ?string
    {
        return $this->adresse;
    }

    public function setAdresse(?string $adresse): static
    {
        $this->adresse = $adresse;
        return $this;
    }

    public function getMotsCles(): ?string
    {
        return $this->motsCles;
    }

    public function setMotsCles(?string $motsCles): static
    {
        $this->motsCles = $motsCles;
        return $this;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(?User $createdBy): static
    {
        $this->createdBy = $createdBy;
        return $this;
    }

    /**
     * @return Collection<int, Reservation>
     */
    public function getReservations(): Collection
    {
        return $this->reservations;
    }

    public function addReservation(Reservation $reservation): static
    {
        if (!$this->reservations->contains($reservation)) {
            $this->reservations->add($reservation);
            $reservation->setEvenement($this);
        }
        return $this;
    }

    public function removeReservation(Reservation $reservation): static
    {
        if ($this->reservations->removeElement($reservation)) {
            if ($reservation->getEvenement() === $this) {
                $reservation->setEvenement(null);
            }
        }
        return $this;
    }

    /**
     * @return Collection<int, Pack>
     */
    public function getPacks(): Collection
    {
        return $this->packs;
    }

    public function addPack(Pack $pack): static
    {
        if (!$this->packs->contains($pack)) {
            $this->packs->add($pack);
            $pack->setEvenement($this);
        }
        return $this;
    }

    public function removePack(Pack $pack): static
    {
        if ($this->packs->removeElement($pack)) {
            if ($pack->getEvenement() === $this) {
                $pack->setEvenement(null);
            }
        }
        return $this;
    }

    public function __toString(): string
    {
        return $this->titre ?? '';
    }
}
