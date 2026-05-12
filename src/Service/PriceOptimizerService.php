<?php

namespace App\Service;

use App\Entity\Evenement;
use App\Entity\Reservation;
use Doctrine\ORM\EntityManagerInterface;
use Phpml\Regression\LeastSquares;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class PriceOptimizerService
{
    private EntityManagerInterface $entityManager;
    private string $modelPath;
    private ?LeastSquares $model = null;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
        $this->modelPath = dirname(__DIR__, 2) . '/var/ai/pricing_model.pkl';
    }

    /**
     * Get the recommended price for an event based on current fill rate and time remaining
     * 
     * @param Evenement $evenement The event to price
     * @return float The recommended price in TND
     */
    public function getRecommendedPrice(Evenement $evenement): float
    {
        // Load or build the model
        $model = $this->loadModel();
        
        if ($model === null) {
            // If model doesn't exist, return the current price
            return $evenement->getPrix() ?? 0.0;
        }

        // Calculate current fill rate
        $tauxRemplissage = $this->calculateFillRate($evenement);
        
        // Calculate days remaining until event
        $joursRestants = $this->calculateDaysRemaining($evenement);
        
        // Encode event type
        $typeEvenement = $this->encodeEventType($evenement->getCategorie());

        // Prepare features for prediction
        $features = [
            max(0, round($joursRestants, 0)),  // Days remaining (at least 0)
            round($tauxRemplissage, 2),          // Current fill rate
            $typeEvenement                       // Event type
        ];

        // Get prediction from model
        $predictedPrice = $model->predict($features);

        // Apply business logic to ensure reasonable price
        $minPrice = $evenement->getPrix() * 0.5;  // Minimum 50% of base price
        $maxPrice = $evenement->getPrix() * 2.0;  // Maximum 200% of base price
        
        // Clamp the predicted price within reasonable bounds
        $recommendedPrice = max($minPrice, min($maxPrice, $predictedPrice));
        
        return round($recommendedPrice, 2);
    }

    /**
     * Get pricing recommendation with detailed analysis
     * 
     * @param Evenement $evenement The event to analyze
     * @return array Detailed pricing analysis
     */
    public function getPricingAnalysis(Evenement $evenement): array
    {
        $recommendedPrice = $this->getRecommendedPrice($evenement);
        $currentPrice = $evenement->getPrix() ?? 0;
        $tauxRemplissage = $this->calculateFillRate($evenement);
        $joursRestants = $this->calculateDaysRemaining($evenement);
        
        // Determine pricing strategy
        $strategy = $this->determineStrategy($tauxRemplissage, $joursRestants);
        
        // Calculate potential revenue
        $nbPlaces = $evenement->getNbPlaces() ?? 0;
        $reservedPlaces = $this->getReservedPlaces($evenement);
        $placesRemaining = max(0, $nbPlaces - $reservedPlaces);
        
        $potentialRevenueCurrent = $reservedPlaces * $currentPrice;
        $potentialRevenueRecommended = $reservedPlaces * $recommendedPrice;
        $additionalRevenue = $potentialRevenueRecommended - $potentialRevenueCurrent;
        
        return [
            'event_id' => $evenement->getId(),
            'event_title' => $evenement->getTitre(),
            'current_price' => $currentPrice,
            'recommended_price' => $recommendedPrice,
            'price_change' => $recommendedPrice - $currentPrice,
            'price_change_percent' => $currentPrice > 0 ? round(($recommendedPrice - $currentPrice) / $currentPrice * 100, 1) : 0,
            'fill_rate' => round($tauxRemplissage, 1),
            'days_remaining' => round($joursRestants, 0),
            'places_reserved' => $reservedPlaces,
            'places_remaining' => $placesRemaining,
            'total_places' => $nbPlaces,
            'strategy' => $strategy['strategy'],
            'strategy_description' => $strategy['description'],
            'potential_revenue_current' => round($potentialRevenueCurrent, 2),
            'potential_revenue_recommended' => round($potentialRevenueRecommended, 2),
            'additional_revenue' => round($additionalRevenue, 2),
            'sweet_spot_analysis' => $this->analyzeSweetSpot($tauxRemplissage, $joursRestants),
            'model_loaded' => $this->model !== null
        ];
    }

    /**
     * Analyze the "sweet spot" - balance between price and demand
     * 
     * @param float $tauxRemplissage Current fill rate
     * @param float $joursRestants Days remaining
     * @return array Sweet spot analysis
     */
    private function analyzeSweetSpot(float $tauxRemplissage, float $joursRestants): array
    {
        $analysis = [];
        
        // Analyze price sensitivity
        if ($tauxRemplissage < 30) {
            $analysis['demand_level'] = 'low';
            $analysis['recommendation'] = 'Prix trop élevé = salle vide. Envisager une baisse.';
        } elseif ($tauxRemplissage >= 30 && $tauxRemplissage < 70) {
            $analysis['demand_level'] = 'moderate';
            $analysis['recommendation'] = 'Zone optimale - équilibre prix/demande trouvé.';
        } else {
            $analysis['demand_level'] = 'high';
            $analysis['recommendation'] = 'Prix trop bas = perte de profit potentiel. Augmenter!';
        }
        
        // Time pressure analysis
        if ($joursRestants > 14) {
            $analysis['time_pressure'] = 'low';
            $analysis['time_strategy'] = 'Temps disponible - optimiser le prix progressivement.';
        } elseif ($joursRestants > 3) {
            $analysis['time_pressure'] = 'moderate';
            $analysis['time_strategy'] = 'Commencer à ajuster le prix vers la hausse.';
        } else {
            $analysis['time_pressure'] = 'high';
            $analysis['time_strategy'] = 'Urgence! Dernière chance d\'optimiser les revenus.';
        }
        
        return $analysis;
    }

    /**
     * Determine pricing strategy based on fill rate and time
     * 
     * @param float $tauxRemplissage Current fill rate
     * @param float $joursRestants Days remaining
     * @return array Strategy details
     */
    private function determineStrategy(float $tauxRemplissage, float $joursRestants): array
    {
        // Sweet spot: 50-80% fill rate, 7-21 days before event
        if ($tauxRemplissage >= 50 && $tauxRemplissage <= 80 && $joursRestants >= 7 && $joursRestants <= 21) {
            return [
                'strategy' => 'OPTIMAL',
                'description' => 'Vous êtes dans la zone optimale! Maintenez le prix ou augmentez légèrement.'
            ];
        }
        
        // Low fill rate
        if ($tauxRemplissage < 30) {
            if ($joursRestants > 14) {
                return [
                    'strategy' => 'ATTRACTIVE',
                    'description' => 'Basse demande avec du temps. Réduisez le prix pour attirer plus de monde.'
                ];
            } else {
                return [
                    'strategy' => 'DISCOUNT',
                    'description' => 'Urgence! Appliquez une promotion significative.'
                ];
            }
        }
        
        // High fill rate
        if ($tauxRemplissage > 80) {
            if ($joursRestants > 7) {
                return [
                    'strategy' => 'PREMIUM',
                    'description' => 'Forte demande! Vous pouvez augmentez le prix.'
                ];
            } else {
                return [
                    'strategy' => 'MAXIMIZE',
                    'description' => 'Almost sold out! Maximisez les revenus sur les dernières places.'
                ];
            }
        }
        
        // Default
        return [
            'strategy' => 'STABLE',
            'description' => 'Situation stable. Maintenez le prix actuel.'
        ];
    }

    /**
     * Calculate the current fill rate of an event
     * 
     * @param Evenement $evenement
     * @return float Fill rate percentage
     */
    public function calculateFillRate(Evenement $evenement): float
    {
        $nbPlaces = $evenement->getNbPlaces();
        
        if (!$nbPlaces || $nbPlaces <= 0) {
            return 0.0;
        }
        
        $reservedPlaces = $this->getReservedPlaces($evenement);
        
        return ($reservedPlaces / $nbPlaces) * 100;
    }

    /**
     * Get the number of reserved places for an event
     * 
     * @param Evenement $evenement
     * @return int Number of reserved places
     */
    private function getReservedPlaces(Evenement $evenement): int
    {
        $result = $this->entityManager->createQueryBuilder()
            ->select('SUM(r.numberOfTickets)')
            ->from(Reservation::class, 'r')
            ->where('r.evenement = :evenement')
            ->andWhere('r.status IN (:statuts)')
            ->setParameter('evenement', $evenement)
            ->setParameter('statuts', ['PENDING', 'CONFIRMED', 'en attente', 'acceptée'])
            ->getQuery()
            ->getSingleScalarResult();
        
        return (int) ($result ?? 0);
    }

    /**
     * Calculate days remaining until the event
     * 
     * @param Evenement $evenement
     * @return float Days remaining (can be negative if event has passed)
     */
    public function calculateDaysRemaining(Evenement $evenement): float
    {
        $dateEvenement = $evenement->getDateEvenement();
        
        if (!$dateEvenement) {
            return 0.0;
        }
        
        $now = new \DateTimeImmutable();
        $diff = $dateEvenement->getTimestamp() - $now->getTimestamp();
        
        return $diff / (24 * 3600); // Convert to days
    }

    /**
     * Encode event category as numeric value
     * 
     * @param string|null $categorie
     * @return int
     */
    private function encodeEventType(?string $categorie): int
    {
        if (!$categorie) return 0;
        
        $categorie = strtolower($categorie);
        
        $mapping = [
            'concert' => 0,
            'exposition' => 1,
            'theatre' => 2,
            'spectacle' => 3,
            'conference' => 4,
            'autre' => 5,
        ];
        
        foreach ($mapping as $key => $value) {
            if (strpos($categorie, $key) !== false) {
                return $value;
            }
        }
        
        return 5; // Default: autre
    }

    /**
     * Load the trained model from file
     * 
     * @return LeastSquares|null
     */
    private function loadModel(): ?LeastSquares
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
     * Check if the model is loaded and ready
     * 
     * @return bool
     */
    public function isModelLoaded(): bool
    {
        return $this->loadModel() !== null;
    }

    /**
     * Get model path for debugging
     * 
     * @return string
     */
    public function getModelPath(): string
    {
        return $this->modelPath;
    }

    /**
     * Check if model file exists
     * 
     * @return bool
     */
    public function modelExists(): bool
    {
        return file_exists($this->modelPath);
    }
}
