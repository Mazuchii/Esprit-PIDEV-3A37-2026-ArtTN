<?php

namespace App\Entity;

use App\Repository\CommandeConfirmeRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CommandeConfirmeRepository::class)]
#[ORM\Index(name: 'idx_cc_commande', columns: ['commande_id'])]
#[ORM\Index(name: 'idx_cc_produit', columns: ['produit_id'])]
class CommandeConfirme
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private int $quantite;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $prixTotal;

    #[ORM\ManyToOne(targetEntity: Commande::class, inversedBy: 'commandeConfirmes', fetch: 'LAZY')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Commande $commande = null;

    #[ORM\ManyToOne(targetEntity: Produit::class, inversedBy: 'commandeConfirmes', fetch: 'LAZY')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Produit $produit = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getQuantite(): int
    {
        return $this->quantite;
    }

    public function setQuantite(int $quantite): static
    {
        $this->quantite = $quantite;
        // Mettre à jour automatiquement le prix total
        if ($this->produit) {
            $this->prixTotal = $this->quantite * $this->produit->getPrix();
        }
        return $this;
    }

    public function getPrixTotal(): string
    {
        return $this->prixTotal;
    }

    public function setPrixTotal(float|string $prixTotal): static
    {
        $this->prixTotal = (string) $prixTotal;
        return $this;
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
        // Mettre à jour automatiquement le prix total
        if ($this->quantite && $produit) {
            $this->prixTotal = $this->quantite * $produit->getPrix();
        }
        return $this;
    }
    
    public function getPrixUnitaire(): ?string
    {
        return $this->produit ? (string) $this->produit->getPrix() : '0';
    }
}
