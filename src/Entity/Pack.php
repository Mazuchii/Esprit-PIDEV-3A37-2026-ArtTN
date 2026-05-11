<?php

namespace App\Entity;

use App\Repository\PackRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: PackRepository::class)]
#[ORM\Table(name: 'pack')]
class Pack
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message: "Le nom du pack est requis.")]
    private ?string $nom = null;

    #[ORM\Column]
    #[Assert\NotNull(message: "Le montant du pack est requis.")]
    #[Assert\Positive(message: "Le montant du pack doit être positif.")]
    private ?float $montant = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: "Les avantages du pack sont requis.")]
    private ?string $avantages = null;

    #[ORM\ManyToOne(inversedBy: 'packs')]
    #[ORM\JoinColumn(name: 'event_id', referencedColumnName: 'id', nullable: true)]
    private ?Evenement $evenement = null;

    public function __construct()
    {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getMontant(): ?float
    {
        return $this->montant;
    }

    public function setMontant(float $montant): static
    {
        $this->montant = $montant;

        return $this;
    }

    public function getAvantages(): ?string
    {
        return $this->avantages;
    }

    public function setAvantages(string $avantages): static
    {
        $this->avantages = $avantages;

        return $this;
    }

    public function getEvenement(): ?Evenement
    {
        return $this->evenement;
    }

    public function setEvenement(?Evenement $evenement): static
    {
        $this->evenement = $evenement;

        return $this;
    }

    public function __toString(): string
    {
        return (string) ($this->nom ?? '');
    }

    public function getDons(): array
    {
        return [];
    }
}
