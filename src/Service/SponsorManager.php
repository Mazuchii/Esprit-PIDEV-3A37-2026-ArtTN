<?php

namespace App\Service;

use App\Entity\Sponsor;

class SponsorManager
{
    /**
     * Valide les règles métiers pour Sponsor
     * 1. Le nom ne doit pas être vide
     * 2. La date de création ne doit pas être dans le passé
     */
    public function validate(Sponsor $sponsor): bool
    {
        // Règle 1 : Nom obligatoire (correspond à l'attribut $nom)
        if (empty($sponsor->getNom()) || trim($sponsor->getNom()) === '') {
            throw new \InvalidArgumentException('Le nom du sponsor est obligatoire.');
        }

        // Règle 2 : Date de création ne doit pas être passée
        $today = new \DateTimeImmutable('today');
        if ($sponsor->getDateCreation() !== null && $sponsor->getDateCreation() < $today) {
            throw new \InvalidArgumentException('La date de création ne peut pas être dans le passé.');
        }

        return true;
    }
}