<?php

namespace App\Entity;

use App\Repository\ProduitRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProduitRepository::class)]
#[ORM\Index(name: 'idx_produit_prix', columns: ['prix'])]
#[ORM\Index(name: 'idx_produit_nom', columns: ['nom'])]
class Produit
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $nom = null;

    #[ORM\Column(type: 'float')]
    private ?float $prix = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\OneToMany(mappedBy: 'produit', targetEntity: CommandeConfirme::class, fetch: 'LAZY')]
    /** @var Collection<int, CommandeConfirme> */
    private Collection $commandeConfirmes;

    public function __construct()
    {
        $this->commandeConfirmes = new ArrayCollection();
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

    public function getPrix(): ?float
    {
        return $this->prix;
    }

    public function setPrix(float $prix): static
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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;
        return $this;
    }

    /**
     * @return Collection<int, CommandeConfirme>
     */
    public function getCommandeConfirmes(): Collection
    {
        return $this->commandeConfirmes;
    }

    public function addCommandeConfirme(CommandeConfirme $commandeConfirme): static
    {
        if (!$this->commandeConfirmes->contains($commandeConfirme)) {
            $this->commandeConfirmes->add($commandeConfirme);
            $commandeConfirme->setProduit($this);
        }
        return $this;
    }

    public function removeCommandeConfirme(CommandeConfirme $commandeConfirme): static
    {
        if ($this->commandeConfirmes->removeElement($commandeConfirme)) {
            if ($commandeConfirme->getProduit() === $this) {
                $commandeConfirme->setProduit(null);
            }
        }
        return $this;
    }
}