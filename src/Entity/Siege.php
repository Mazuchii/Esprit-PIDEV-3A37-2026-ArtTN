<?php

namespace App\Entity;

use App\Repository\SiegeRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SiegeRepository::class)]
class Siege
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // CORRECTION : Non-nullable (unique: true implique souvent une valeur obligatoire)
    #[ORM\Column(length: 10, unique: true)]
    private string $reference;

    // CORRECTION : Non-nullable pour correspondre aux colonnes SQL booléennes par défaut
    #[ORM\Column]
    private bool $isVIP;

    #[ORM\Column]
    private bool $isOccupied;

    #[ORM\ManyToOne(targetEntity: Reservation::class, inversedBy: 'siegesSelectionnes')]
    #[ORM\JoinColumn(name: 'reservation_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?Reservation $reservation = null;

    #[ORM\ManyToOne(targetEntity: Evenement::class, inversedBy: 'reservation')]
    #[ORM\JoinColumn(name: 'evenement_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private Evenement $evenement;

    public function __construct()
    {
        $this->isOccupied = false;
        $this->isVIP = false;
    }

    public function getId(): ?int { return $this->id; }

    public function getReference(): string { return $this->reference; }

    public function setReference(string $reference): static 
    { 
        $this->reference = $reference; 
        return $this; 
    }

    public function isVIP(): bool { return $this->isVIP; }

    public function getIsVIP(): bool { return $this->isVIP; }

    public function setIsVIP(bool $isVIP): static 
    { 
        $this->isVIP = $isVIP; 
        return $this; 
    }

    public function isOccupied(): bool { return $this->isOccupied; }

    public function getIsOccupied(): bool { return $this->isOccupied; }

    public function setIsOccupied(bool $isOccupied): static 
    { 
        $this->isOccupied = $isOccupied; 
        return $this; 
    }

    public function getReservation(): ?Reservation { return $this->reservation; }

    public function setReservation(?Reservation $reservation): static 
    { 
        $this->reservation = $reservation; 
        return $this; 
    }

    public function getEvenement(): Evenement { return $this->evenement; }

    public function setEvenement(Evenement $evenement): static 
    { 
        $this->evenement = $evenement; 
        return $this; 
    }
}