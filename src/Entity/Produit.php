<?php

namespace App\Entity;

use App\Repository\ProduitRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProduitRepository::class)]
#[ORM\Table(name: 'products')]
class Produit
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id', type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(name: 'name', length: 100)]
    private ?string $nom = null;

    #[ORM\Column(name: 'price', type: 'decimal', precision: 10, scale: 2)]
    private ?string $prix = null;

    #[ORM\Column(name: 'stock', type: 'integer', nullable: true, options: ['default' => 0])]
    private ?int $stock = 0;

    #[ORM\Column(name: 'category', length: 50, nullable: true)]
    private ?string $category = null;

    #[ORM\Column(name: 'is_available', type: 'boolean', nullable: true, options: ['default' => 1])]
    private ?bool $isAvailable = true;

    #[ORM\Column(name: 'created_at', type: 'datetime', nullable: true, options: ['default' => 'CURRENT_TIMESTAMP'])]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(name: 'image_url', length: 255, nullable: true)]
    private ?string $image = null;

    #[ORM\Column(name: 'description', type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\OneToMany(mappedBy: 'produit', targetEntity: CommandeConfirme::class)]
    private Collection $commandeConfirmes;

    public function __construct()
    {
        $this->commandeConfirmes = new ArrayCollection();
        $this->createdAt = new \DateTime();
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

    public function getPrix(): ?string
    {
        return $this->prix;
    }

    public function setPrix(string $prix): static
    {
        $this->prix = $prix;
        return $this;
    }

    public function getStock(): ?int
    {
        return $this->stock;
    }

    public function setStock(int $stock): static
    {
        $this->stock = $stock;
        return $this;
    }

    public function getCategory(): ?string
    {
        return $this->category;
    }

    public function setCategory(?string $category): static
    {
        $this->category = $category;
        return $this;
    }

    public function isAvailable(): ?bool
    {
        return $this->isAvailable;
    }

    public function setIsAvailable(bool $isAvailable): static
    {
        $this->isAvailable = $isAvailable;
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

    public function __toString(): string
    {
        return $this->nom ?? '';
    }
}
