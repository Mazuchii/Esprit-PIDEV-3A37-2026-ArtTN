<?php

namespace App\Service;

use App\Entity\Produit;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Component\HttpFoundation\Response;

class SalesPredictionService
{
    private HttpClientInterface $httpClient;
    private string $pythonApiUrl;

    public function __construct(HttpClientInterface $httpClient, string $pythonApiUrl)
    {
        $this->httpClient = $httpClient;
        $this->pythonApiUrl = rtrim($pythonApiUrl, '/');
    }

    /**
     * Prédit les ventes pour un produit donné
     */
    public function predictSales(Produit $produit, ?int $mois = null): array
    {
        if ($mois === null) {
            $mois = (int) date('n');
        }

        try {
            $url = sprintf('%s/produit/%d/predict/%d', 
                $this->pythonApiUrl, 
                $produit->getId(), 
                $mois
            );

            $response = $this->httpClient->request('GET', $url, [
                'timeout' => 30,  # Utilise le timeout configuré dans framework.yaml
                'headers' => [
                    'Accept' => 'application/json',
                ]
            ]);

            $statusCode = $response->getStatusCode();
            
            if ($statusCode !== Response::HTTP_OK) {
                return [
                    'error' => 'Erreur API IA',
                    'status' => $statusCode,
                    'predicted_sales' => 0,
                    'success' => false
                ];
            }

            $prediction = $response->toArray();

            return [
                'produit_id' => $produit->getId(),
                'nom' => $produit->getNom(),
                'mois' => $mois,
                'nom_mois' => $this->getMonthName($mois),
                'predicted_sales' => round(floatval($prediction['prediction_ventes'] ?? 0), 2),
                'confiance' => $prediction['confiance'] ?? 'N/A',
                'tendance' => $prediction['tendance'] ?? 'N/A',
                'modele' => $prediction['modele'] ?? 'inconnu',
                'success' => true
            ];

        } catch (\Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface $e) {
            return [
                'error' => 'Service IA indisponible',
                'message' => $e->getMessage(),
                'predicted_sales' => 0,
                'success' => false
            ];
        } catch (\Exception $e) {
            return [
                'error' => 'Erreur de communication avec l\'API IA',
                'message' => $e->getMessage(),
                'predicted_sales' => 0,
                'success' => false
            ];
        }
    }

    /**
     * Prédit les ventes pour tous les mois de l'année
     */
    public function predictSalesYear(Produit $produit): array
    {
        $predictions = [];
        
        for ($mois = 1; $mois <= 12; $mois++) {
            $prediction = $this->predictSales($produit, $mois);
            if (isset($prediction['predicted_sales'])) {
                $predictions[] = [
                    'mois' => $mois,
                    'nom_mois' => $this->getMonthName($mois),
                    'ventes' => $prediction['predicted_sales'],
                    'confiance' => $prediction['confiance'] ?? 'N/A',
                    'tendance' => $prediction['tendance'] ?? 'N/A'
                ];
            }
        }
        
        return [
            'produit_id' => $produit->getId(),
            'produit_nom' => $produit->getNom(),
            'predictions' => $predictions
        ];
    }

    /**
     * Obtient le meilleur mois de vente pour un produit
     */
    public function getBestMonth(Produit $produit): array
    {
        $predictions = $this->predictSalesYear($produit);
        
        if (empty($predictions['predictions'])) {
            return [
                'error' => 'Aucune prédiction disponible',
                'success' => false
            ];
        }
        
        $best = null;
        $maxVentes = -1;
        
        foreach ($predictions['predictions'] as $pred) {
            if ($pred['ventes'] > $maxVentes) {
                $maxVentes = $pred['ventes'];
                $best = $pred;
            }
        }
        
        return [
            'produit_id' => $produit->getId(),
            'produit_nom' => $produit->getNom(),
            'meilleur_mois' => $best['mois'],
            'nom_mois' => $best['nom_mois'],
            'ventes_prevues' => $best['ventes'],
            'confiance' => $best['confiance'],
            'success' => true
        ];
    }

    /**
     * Obtient le pire mois de vente pour un produit
     */
    public function getWorstMonth(Produit $produit): array
    {
        $predictions = $this->predictSalesYear($produit);
        
        if (empty($predictions['predictions'])) {
            return [
                'error' => 'Aucune prédiction disponible',
                'success' => false
            ];
        }
        
        $worst = null;
        $minVentes = PHP_FLOAT_MAX;
        
        foreach ($predictions['predictions'] as $pred) {
            if ($pred['ventes'] < $minVentes) {
                $minVentes = $pred['ventes'];
                $worst = $pred;
            }
        }
        
        return [
            'produit_id' => $produit->getId(),
            'produit_nom' => $produit->getNom(),
            'pire_mois' => $worst['mois'],
            'nom_mois' => $worst['nom_mois'],
            'ventes_prevues' => $worst['ventes'],
            'confiance' => $worst['confiance'],
            'success' => true
        ];
    }

    /**
     * Calcule la moyenne des ventes prédites
     */
    public function getAveragePrediction(Produit $produit): array
    {
        $predictions = $this->predictSalesYear($produit);
        
        if (empty($predictions['predictions'])) {
            return [
                'error' => 'Aucune prédiction disponible',
                'success' => false
            ];
        }
        
        $total = 0;
        $count = count($predictions['predictions']);
        
        foreach ($predictions['predictions'] as $pred) {
            $total += $pred['ventes'];
        }
        
        return [
            'produit_id' => $produit->getId(),
            'produit_nom' => $produit->getNom(),
            'moyenne_ventes' => round($total / $count, 2),
            'nombre_mois' => $count,
            'success' => true
        ];
    }

    /**
     * Vérifie si le service IA est disponible
     */
    public function healthCheck(): array
    {
        try {
            $response = $this->httpClient->request('GET', $this->pythonApiUrl . '/health', [
                'timeout' => 5
            ]);
            
            if ($response->getStatusCode() === Response::HTTP_OK) {
                $data = $response->toArray();
                return [
                    'status' => 'healthy',
                    'service' => 'IA disponible',
                    'model_loaded' => $data['model_loaded'] ?? false,
                    'success' => true
                ];
            }
            
            return [
                'status' => 'unhealthy',
                'service' => 'IA indisponible',
                'success' => false
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'service' => 'Connexion impossible',
                'message' => $e->getMessage(),
                'success' => false
            ];
        }
    }

    /**
     * Obtient les informations de l'API IA
     */
    public function getApiInfo(): array
    {
        try {
            $response = $this->httpClient->request('GET', $this->pythonApiUrl . '/', [
                'timeout' => 5
            ]);
            
            if ($response->getStatusCode() === Response::HTTP_OK) {
                return $response->toArray();
            }
            
            return [
                'error' => 'Impossible de récupérer les informations',
                'success' => false
            ];
        } catch (\Exception $e) {
            return [
                'error' => 'Connexion impossible',
                'message' => $e->getMessage(),
                'success' => false
            ];
        }
    }

    /**
     * Prédiction avec paramètres personnalisés
     */
    public function predictWithCustomParams(Produit $produit, int $mois, float $prixPersonnalise): array
    {
        try {
            // Note: Cette fonctionnalité nécessite une route dédiée dans Flask
            $url = sprintf('%s/produit/%d/predict/%d?prix=%.2f', 
                $this->pythonApiUrl, 
                $produit->getId(), 
                $mois,
                $prixPersonnalise
            );

            $response = $this->httpClient->request('GET', $url, [
                'timeout' => 10
            ]);

            if ($response->getStatusCode() !== Response::HTTP_OK) {
                throw new \Exception('Erreur API');
            }

            $prediction = $response->toArray();

            return [
                'produit_id' => $produit->getId(),
                'nom' => $produit->getNom(),
                'mois' => $mois,
                'prix_test' => $prixPersonnalise,
                'predicted_sales' => round(floatval($prediction['prediction_ventes'] ?? 0), 2),
                'success' => true
            ];

        } catch (\Exception $e) {
            return [
                'error' => 'Erreur de prédiction personnalisée',
                'message' => $e->getMessage(),
                'success' => false
            ];
        }
    }

    /**
     * Obtient le nom du mois en français
     */
    private function getMonthName(int $mois): string
    {
        $moisNoms = [
            1 => 'Janvier', 
            2 => 'Février', 
            3 => 'Mars', 
            4 => 'Avril',
            5 => 'Mai', 
            6 => 'Juin', 
            7 => 'Juillet', 
            8 => 'Août',
            9 => 'Septembre', 
            10 => 'Octobre', 
            11 => 'Novembre', 
            12 => 'Décembre'
        ];
        
        return $moisNoms[$mois] ?? 'Inconnu';
    }

    /**
     * Formate les prédictions pour le template Twig
     */
    public function formatForTwig(Produit $produit): array
    {
        $prediction = $this->predictSales($produit);
        $bestMonth = $this->getBestMonth($produit);
        $yearly = $this->predictSalesYear($produit);
        
        return [
            'actuel' => $prediction,
            'meilleur_mois' => $bestMonth,
            'annuel' => $yearly,
            'health' => $this->healthCheck()
        ];
    }
}
