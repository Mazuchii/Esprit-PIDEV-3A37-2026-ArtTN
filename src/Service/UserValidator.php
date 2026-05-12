<?php

namespace App\Service;

use App\Entity\User;

class UserValidator
{
    /**
     * Valide les données d'un utilisateur
     * @throws \InvalidArgumentException
     */
    public function validate(User $user): bool
    {
        // Règle 1 : Le nom est obligatoire
        if (empty($user->getNom())) {
            throw new \InvalidArgumentException('Le nom est obligatoire.');
        }

        // Règle 2 : L'email doit être valide
        if (!filter_var($user->getEmail(), FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('L\'email est invalide.');
        }

        // Règle 3 (optionnelle) : Mot de passe >= 8 caractères
        if (strlen($user->getPassword()) < 8) {
            throw new \InvalidArgumentException('Le mot de passe doit contenir au moins 8 caractères.');
        }

        return true;
    }
}