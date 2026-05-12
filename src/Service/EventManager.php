<?php

namespace App\Service;

use App\Entity\Evenement;

class EventManager
{
    public function validate(Evenement $event): bool
    {
        // Règle : Le titre est obligatoire [cite: 116]
        if (empty($event->getTitre())) {
            throw new \InvalidArgumentException('Le titre est obligatoire.');
        }

        // Règle : Le prix doit être supérieur à zéro [cite: 114]
        if ($event->getPrix() <= 0) {
            throw new \InvalidArgumentException('Le prix doit être positif.');
        }

        // Règle : La quantité (places) ne peut pas être négative ou nulle [cite: 113]
        if ($event->getNbPlaces() <= 0) {
            throw new \InvalidArgumentException('Le nombre de places doit être positif.');
        }

        return true;
    }
}