<?php

namespace App\Service;

use App\Entity\Produit;

class ProduitManager
{
    /**
     * Valide les règles métier pour un produit
     * 
     * Règles :
     * 1. Le nom est obligatoire
     * 2. Le prix ne peut pas être null ou négatif
     *
     * @param Produit $produit Le produit à valider
     * @return bool true si le produit est valide
     * @throws \InvalidArgumentException Si les règles métier ne sont pas respectées
     */
    public function validate(Produit $produit): bool
    {
        // 1. Le nom est obligatoire
        if (empty($produit->getNom())) {
            throw new \InvalidArgumentException('Le nom est obligatoire');
        }

        // 2. Le prix ne peut pas être null
        if ($produit->getPrix() === null) {
            throw new \InvalidArgumentException('Le prix ne peut pas être null');
        }

        // 3. Le prix ne peut pas être négatif
        if ($produit->getPrix() < 0) {
            throw new \InvalidArgumentException('Le prix ne peut pas être négatif');
        }

        return true;
    }
}
