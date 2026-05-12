<?php

namespace App\Entity;

use App\Repository\CommandeConfirmeRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CommandeConfirmeRepository::class)]
#[ORM\Table(name: 'order_items')]
class CommandeConfirme
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id', type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(name: 'quantity', type: 'integer')]
    private ?int $quantite = null;

    #[ORM\Column(name: 'unit_price', type: 'decimal', precision: 10, scale: 2)]
    private ?string $prixTotal = null;

    #[ORM\ManyToOne(targetEntity: Commande::class, inversedBy: 'commandeConfirmes')]
    #[ORM\JoinColumn(name: 'order_id', referencedColumnName: 'id', nullable: false)]
    private ?Commande $commande = null;

    #[ORM\ManyToOne(targetEntity: Produit::class, inversedBy: 'commandeConfirmes')]
    #[ORM\JoinColumn(name: 'product_id', referencedColumnName: 'id', nullable: false)]
    private ?Produit $produit = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getQuantite(): ?int
    {
        return $this->quantite;
    }

    public function setQuantite(int $quantite): static
    {
        $this->quantite = $quantite;

        return $this;
    }

    public function getPrixTotal(): ?string
    {
        return $this->prixTotal === null
            ? null
            : number_format((float) $this->prixTotal * (int) $this->quantite, 2, '.', '');
    }

    public function setPrixTotal(string $prixTotal): static
    {
        $this->prixTotal = number_format((float) $prixTotal, 2, '.', '');
        return $this;
    }

    public function getUnitPrice(): ?string
    {
        return $this->prixTotal;
    }

    public function getCommande(): ?Commande
    {
        return $this->commande;
    }

    public function setCommande(?Commande $commande): static
    {
        $this->commande = $commande;
        return $this;
    }

    public function getProduit(): ?Produit
    {
        return $this->produit;
    }

    public function setProduit(?Produit $produit): static
    {
        $this->produit = $produit;

        if ($produit) {
            $this->prixTotal = $produit->getPrix();
        }

        return $this;
    }

    public function getPrixUnitaire(): ?string
    {
        return $this->prixTotal ?? ($this->produit ? $this->produit->getPrix() : null);
    }
}
