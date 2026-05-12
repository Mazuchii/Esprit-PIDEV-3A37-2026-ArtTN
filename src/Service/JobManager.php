<?php

namespace App\Service;

use App\Entity\OfferJob;

class JobManager
{
    public function validate(OfferJob $job): bool
    {
        // Règle 1 : Le titre est obligatoire
        if (empty($job->getTitre()) || trim($job->getTitre()) === '') {
            throw new \InvalidArgumentException('Le titre de l\'offre est obligatoire.');
        }

        // Règle 2 : Le salaire ne peut pas être négatif
        if ($job->getSalaire() !== null && $job->getSalaire() < 0) {
            throw new \InvalidArgumentException('Le salaire ne peut pas être négatif.');
        }

        return true;
    }
}