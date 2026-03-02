<?php

namespace App\Entity;

use App\Repository\ReservationRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ReservationRepository::class)]
class Reservation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'reservations')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Un événement doit être sélectionné.')]
    private ?Evenement $evenement = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateReservation = null;

    #[ORM\Column]
    #[Assert\NotBlank(message: 'Le nombre de places est obligatoire.')]
    #[Assert\Positive(message: 'Le nombre de places doit être supérieur à 0.')]
    #[Assert\Range(
        min: 1,
        max: 500,
        notInRangeMessage: 'Le nombre de places doit être entre 1 et 500.'
    )]
    private ?int $nbPlaces = null;

    // CORRECTION : Passage de float à decimal (precision 10, scale 2)
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $prixTotal = null;

    #[ORM\Column(length: 255)]
    private ?string $statut = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\When(
        expression: 'this.getUser() === null',
        constraints: [
            new Assert\NotBlank(message: 'Le nom est obligatoire.'),
            new Assert\Length(
                min: 2,
                max: 100,
                minMessage: 'Le nom doit contenir au minimum 2 caractères.',
                maxMessage: 'Le nom ne peut pas dépasser 100 caractères.'
            ),
            new Assert\Regex(
                pattern: '/^[a-zA-Z\s\'-]+$/',
                message: 'Le nom ne peut contenir que des lettres, espaces, apostrophes et tirets.'
            )
        ]
    )]
    private ?string $name = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\When(
        expression: 'this.getUser() === null',
        constraints: [
            new Assert\NotBlank(message: 'Le prénom est obligatoire.'),
            new Assert\Length(
                min: 2,
                max: 100,
                minMessage: 'Le prénom doit contenir au minimum 2 caractères.',
                maxMessage: 'Le prénom ne peut pas dépasser 100 caractères.'
            ),
            new Assert\Regex(
                pattern: '/^[a-zA-Z\s\'-]+$/',
                message: 'Le prénom ne peut contenir que des lettres, espaces, apostrophes et tirets.'
            )
        ]
    )]
    private ?string $surname = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\When(
        expression: 'this.getUser() === null',
        constraints: [
            new Assert\NotBlank(message: 'L\'adresse email est obligatoire.'),
            new Assert\Email(message: 'L\'adresse email n\'est pas valide.')
        ]
    )]
    private ?string $mail = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\When(
        expression: 'this.getUser() === null',
        constraints: [
            new Assert\NotBlank(message: 'Le numéro de téléphone est obligatoire.'),
            new Assert\Regex(
                pattern: '/^[0-9+\-\s()]+$/',
                message: 'Le numéro de téléphone n\'est pas valide.'
            ),
            new Assert\Length(
                min: 8,
                max: 20,
                minMessage: 'Le numéro doit contenir au minimum 8 caractères.',
                maxMessage: 'Le numéro ne peut pas dépasser 20 caractères.'
            )
        ]
    )]
    private ?string $tel = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(
        max: 1000,
        maxMessage: 'Les informations supplémentaires ne peuvent pas dépasser 1000 caractères.'
    )]
    private ?string $informations = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'reservations')]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: true)]
    private ?User $user = null;

    #[ORM\OneToMany(targetEntity: Siege::class, mappedBy: 'reservation', cascade: ['persist'])]
    private Collection $siegesSelectionnes;

    public function __construct()
    {
        $this->siegesSelectionnes = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }
    public function getEvenement(): ?Evenement { return $this->evenement; }
    public function setEvenement(?Evenement $evenement): static { $this->evenement = $evenement; return $this; }
    public function getDateReservation(): ?\DateTimeImmutable { return $this->dateReservation; }
    public function setDateReservation(\DateTimeImmutable $dateReservation): static { $this->dateReservation = $dateReservation; return $this; }
    public function getNbPlaces(): ?int { return $this->nbPlaces; }
    public function setNbPlaces(int $nbPlaces): static { $this->nbPlaces = $nbPlaces; return $this; }
    
    // GETTER ET SETTER CORRIGÉS POUR LE TYPE STRING/DECIMAL
    public function getPrixTotal(): ?string { return $this->prixTotal; }
    public function setPrixTotal(string $prixTotal): static { $this->prixTotal = $prixTotal; return $this; }
    
    public function getStatut(): ?string { return $this->statut; }
    public function setStatut(string $statut): static { $this->statut = $statut; return $this; }
    public function getName(): ?string { return $this->name; }
    public function setName(?string $name): static { $this->name = $name; return $this; }
    public function getSurname(): ?string { return $this->surname; }
    public function setSurname(?string $surname): static { $this->surname = $surname; return $this; }
    public function getMail(): ?string { return $this->mail; }
    public function setMail(?string $mail): static { $this->mail = $mail; return $this; }
    public function getTel(): ?string { return $this->tel; }
    public function setTel(?string $tel): static { $this->tel = $tel; return $this; }
    public function getInformations(): ?string { return $this->informations; }
    public function setInformations(?string $informations): static { $this->informations = $informations; return $this; }
    public function getUser(): ?User { return $this->user; }
    public function setUser(?User $user): static { $this->user = $user; return $this; }
    
    public function getFullName(): string {
        return $this->user ? $this->user->getNom() . ' ' . $this->user->getPrenom() : $this->name . ' ' . $this->surname;
    }

    /**
     * @return Collection<int, Siege>
     */
    public function getSiegesSelectionnes(): Collection { return $this->siegesSelectionnes; }

    public function addSiegesSelectionne(Siege $siegesSelectionne): static
    {
        if (!$this->siegesSelectionnes->contains($siegesSelectionne)) {
            $this->siegesSelectionnes->add($siegesSelectionne);
            $siegesSelectionne->setReservation($this);
        }
        return $this;
    }

    public function removeSiegesSelectionne(Siege $siegesSelectionne): static
    {
        if ($this->siegesSelectionnes->removeElement($siegesSelectionne)) {
            if ($siegesSelectionne->getReservation() === $this) {
                $siegesSelectionne->setReservation(null);
            }
        }
        return $this;
    }
}