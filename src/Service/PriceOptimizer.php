<?php

namespace App\Service;

use App\Entity\Evenement;
use App\Entity\Reservation;
use Doctrine\ORM\EntityManagerInterface;
use Phpml\Regression\SVR;
use Phpml\SupportVectorMachine\Kernel;

/**
 * Service d'optimisation de prix basé sur l'IA
 * Utilise un modèle SVR (Support Vector Regression) pour prédire le prix optimal
 */
class PriceOptimizer
{
    private EntityManagerInterface $entityManager;
    private string $modelPath;
    private ?SVR $model = null;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
        $this->modelPath = __DIR__ . '/../../var/ai/pricing_model.pkl';
    }

    /**
     * Charge le modèle IA depuis le fichier (utilise unserialize)
     */
    private function loadModel(): ?SVR
    {
        if ($this->model !== null) {
            return $this->model;
        }

        if (!file_exists($this->modelPath)) {
            return null;
        }

        try {
            $serialized = file_get_contents($this->modelPath);
            $this->model = unserialize($serialized);
            return $this->model;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Sauvegarde le modèle dans un fichier (utilise serialize)
     */
    public function saveModel(SVR $model): void
    {
        $dir = dirname($this->modelPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        
        $serialized = serialize($model);
        file_put_contents($this->modelPath, $serialized);
    }

    /**
     * Récupère le prix recommandé pour un événement
     * 
     * @param Evenement $evenement L'événement pour lequel calculer le prix
     * @return float|null Le prix recommandé ou null si pas de modèle
     */
    public function getRecommendedPrice(Evenement $evenement): ?float
    {
        $model = $this->loadModel();
        
        if ($model === null) {
            return null;
        }

        // Calculer les features
        $features = $this->calculateFeatures($evenement);
        
        if ($features === null) {
            return null;
        }

        // Prédire le prix
        $predictedPrice = $model->predict($features);
        
        // Le prix ne peut pas être négatif ou supérieur au prix maximum * 2
        $maxPrice = $evenement->getPrix() * 2;
        $minPrice = $evenement->getPrix() * 0.5;
        
        return round(max($minPrice, min($maxPrice, $predictedPrice)), 2);
    }

    /**
     * Calcule les features pour la prédiction
     * 
     * Features: [jours_restants, taux_remplissage, type_evenement]
     * 
     * @return array|null
     */
    private function calculateFeatures(Evenement $evenement): ?array
    {
        // Feature 1: Nombre de jours avant l'événement
        // Utiliser getDateEvenement() comme défini dans l'entité
        $now = new \DateTime();
        $eventDate = $evenement->getDateEvenement();
        
        if ($eventDate === null || $eventDate <= $now) {
            return null; // Événement passé ou date null
        }
        
        $joursRestants = (int) $eventDate->diff($now)->days;
        
        // Feature 2: Taux de remplissage actuel
        $tauxRemplissage = $this->calculateTauxRemplissage($evenement);
        
        // Feature 3: Type d'événement (catégorie encodée)
        $typeEvenement = $this->encodeCategory($evenement->getCategorie());
        
        return [$joursRestants, $tauxRemplissage, $typeEvenement];
    }

    /**
     * Calcule le taux de remplissage actuel de l'événement
     */
    private function calculateTauxRemplissage(Evenement $evenement): float
    {
        $totalReserved = $this->entityManager->createQueryBuilder()
            ->select('SUM(r.nbPlaces)')
            ->from(Reservation::class, 'r')
            ->where('r.evenement = :evenement')
            ->andWhere('r.statut = :statut')
            ->setParameter('evenement', $evenement)
            ->setParameter('statut', 'acceptée')
            ->getQuery()
            ->getSingleScalarResult() ?? 0;

        $nbPlaces = $evenement->getNbPlaces();
        
        if ($nbPlaces === 0) {
            return 0;
        }

        return round(($totalReserved / $nbPlaces) * 100, 2);
    }

    /**
     * Encode la catégorie en valeur numérique
     * Utilise un hash simple pour convertir les catégories en nombres
     */
    private function encodeCategory(?string $categorie): int
    {
        if ($categorie === null) {
            return 0;
        }
        
        // Utiliser ord() des premiers caractères pour créer un nombre
        $hash = 0;
        $categorie = strtolower($categorie);
        
        for ($i = 0; $i < strlen($categorie); $i++) {
            $hash += ord($categorie[$i]);
        }
        
        // Normaliser entre 0 et 100
        return $hash % 100;
    }

    /**
     * Vérifie si le modèle est entraîné
     */
    public function isModelTrained(): bool
    {
        return file_exists($this->modelPath);
    }

    /**
     * Obtient des informations sur le modèle
     */
    public function getModelInfo(): array
    {
        if (!file_exists($this->modelPath)) {
            return [
                'trained' => false,
                'message' => 'Le modèle n\'est pas entraîné. Exécutez: php bin/console app:train-pricing'
            ];
        }

        return [
            'trained' => true,
            'path' => $this->modelPath,
            'size' => round(filesize($this->modelPath) / 1024, 2) . ' KB',
            'last_trained' => date('d/m/Y H:i', filemtime($this->modelPath))
        ];
    }

    /**
     * Calcule le "prix dynamique" basé sur des règles simples
     * Utilisé si le modèle IA n'est pas disponible
     * 
     * @return float
     */
    public function getDynamicPrice(Evenement $evenement): float
    {
        $basePrice = $evenement->getPrix();
        $tauxRemplissage = $this->calculateTauxRemplissage($evenement);
        
        // Calculer les jours restants
        $now = new \DateTime();
        $eventDate = $evenement->getDateEvenement();
        
        if ($eventDate === null) {
            return $basePrice;
        }
        
        $joursRestants = $eventDate > $now ? (int) $eventDate->diff($now)->days : 0;

        // Multiplicateur basé sur le remplissage
        // Plus la salle est pleine, plus le prix augmente
        $multiplicateurRemplissage = 1 + ($tauxRemplissage / 100) * 0.5; // +50% max
        
        // Multiplicateur basé sur le temps
        // Plus on s'approche de la date, plus le prix augmente
        $multiplicateurTemps = 1;
        if ($joursRestants < 7) {
            $multiplicateurTemps = 1.3;
        } elseif ($joursRestants < 14) {
            $multiplicateurTemps = 1.15;
        } elseif ($joursRestants < 30) {
            $multiplicateurTemps = 1.05;
        }

        $nouveauPrix = $basePrice * $multiplicateurRemplissage * $multiplicateurTemps;
        
        return round($nouveauPrix, 2);
    }
}
