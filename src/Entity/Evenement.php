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
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le titre est obligatoire.')]
    private string $titre;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'La description est obligatoire.')]
    private string $description;

    #[ORM\Column(name: "date_evenement")]
    #[Assert\NotBlank(message: 'La date est obligatoire.')]
    private \DateTimeImmutable $date_evenement;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Assert\NotBlank(message: 'Le prix est obligatoire.')]
    private string $prix;

    #[ORM\Column]
    #[Assert\NotBlank(message: 'Le nombre de places est obligatoire.')]
    private int $nbPlaces;

    #[ORM\Column(length: 255)]
    private string $image;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'La catégorie est obligatoire.')]
    private string $categorie;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le lieu est obligatoire.')]
    private string $lieu;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $motsCles = null;

    #[ORM\Column]
    private float $lat;

    #[ORM\Column]
    private float $lng;

    #[ORM\Column(length: 255)]
    private string $adresse;

    /**
     * @var Collection<int, Reservation>
     */
    #[ORM\OneToMany(targetEntity: Reservation::class, mappedBy: 'evenement', orphanRemoval: true, cascade: ['persist'])]
    private Collection $reservations;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'created_by_id', referencedColumnName: 'id', nullable: false)]
    private User $createdBy;

    /**
     * @var Collection<int, Siege>
     */
    #[ORM\OneToMany(targetEntity: Siege::class, mappedBy: 'evenement', orphanRemoval: true, cascade: ['persist'])]
    private Collection $reservation;

    /**
     * @var Collection<int, Pack>
     */
    #[ORM\OneToMany(targetEntity: Pack::class, mappedBy: 'evenement', orphanRemoval: true, cascade: ['persist'])]
    private Collection $packs;

    public function __construct()
    {
        $this->reservations = new ArrayCollection();
        $this->reservation = new ArrayCollection();
        $this->packs = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getTitre(): string { return $this->titre; }
    public function setTitre(string $titre): static { $this->titre = $titre; return $this; }

    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): static { $this->description = $description; return $this; }

    public function getDateEvenement(): \DateTimeImmutable { return $this->date_evenement; }
    public function setDateEvenement(\DateTimeImmutable $dateEvenement): static { $this->date_evenement = $dateEvenement; return $this; }

    public function getPrix(): string { return $this->prix; }
    public function setPrix(string $prix): static { $this->prix = $prix; return $this; }

    public function getNbPlaces(): int { return $this->nbPlaces; }
    public function setNbPlaces(int $nbPlaces): static { $this->nbPlaces = $nbPlaces; return $this; }

    public function getImage(): string { return $this->image; }
    public function setImage(string $image): static { $this->image = $image; return $this; }

    public function getCategorie(): string { return $this->categorie; }
    public function setCategorie(string $categorie): static { $this->categorie = $categorie; return $this; }

    public function getLieu(): string { return $this->lieu; }
    public function setLieu(string $lieu): static { $this->lieu = $lieu; return $this; }

    public function getMotsCles(): ?string { return $this->motsCles; }
    public function setMotsCles(?string $motsCles): static { $this->motsCles = $motsCles; return $this; }

    public function getLat(): float { return $this->lat; }
    public function setLat(float $lat): static { $this->lat = $lat; return $this; }

    public function getLng(): float { return $this->lng; }
    public function setLng(float $lng): static { $this->lng = $lng; return $this; }

    public function getAdresse(): string { return $this->adresse; }
    public function setAdresse(string $adresse): static { $this->adresse = $adresse; return $this; }

    public function getCreatedBy(): User { return $this->createdBy; }
    public function setCreatedBy(User $createdBy): static { $this->createdBy = $createdBy; return $this; }

    public function getReservations(): Collection { return $this->reservations; }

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

    public function getPacks(): Collection { return $this->packs; }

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
}