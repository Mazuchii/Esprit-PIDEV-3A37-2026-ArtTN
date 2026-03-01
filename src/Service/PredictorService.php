<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Service de prédiction d'affluence
 * Consomme l'API Python FastAPI pour prédire le nombre de billets vendus
 */
class PredictorService
{
    private HttpClientInterface $httpClient;
    private string $apiUrl;
    private int $timeout;

    public function __construct(
        HttpClientInterface $httpClient,
        string $predictorApiUrl = 'http://localhost:8001',
        int $timeout = 30  # Timeout configuré dans framework.yaml (30 secondes)
    ) {
        $this->httpClient = $httpClient;
        $this->apiUrl = $predictorApiUrl;
        $this->timeout = $timeout;
    }

    /**
     * Obtient la prédiction d'affluence pour un événement
     *
     * @param string $typeEvent Type d'événement (concert, exposition, theatre, festival, conference, spectacle)
     * @param float $prix Prix du billet
     * @param int $joursRestants Jours restants avant l'événement
     * @return array Résultat de la prédiction
     * @throws \Exception Si l'API n'est pas disponible
     */
    public function getPrediction(string $typeEvent, float $prix, int $joursRestants): array
    {
        try {
            $response = $this->httpClient->request(
                'GET',
                $this->apiUrl . '/ai/predict',
                [
                    'query' => [
                        'type_event' => $typeEvent,
                        'prix' => $prix,
                        'jours' => $joursRestants,
                    ],
                    'timeout' => $this->timeout,
                ]
            );

            $statusCode = $response->getStatusCode();

            if ($statusCode !== 200) {
                throw new \Exception("API erreur: Code {$statusCode}");
            }

            $content = $response->getContent();
            $data = json_decode($content, true);

            return [
                'success' => true,
                'billets_predits' => $data['billets_predits'] ?? 0,
                'confiance' => $data['confiance'] ?? 'inconnue',
                'message' => $data['message'] ?? '',
                'type_event' => $typeEvent,
                'prix' => $prix,
                'jours_restants' => $joursRestants,
            ];

        } catch (\Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface $e) {
            return [
                'success' => false,
                'error' => 'API non disponible',
                'message' => 'Le service de prédiction est temporairement indisponible. Veuillez réessayer plus tard.',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Erreur lors de la prédiction: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Vérifie si l'API de prédiction est disponible
     *
     * @return bool
     */
    public function isApiAvailable(): bool
    {
        try {
            $response = $this->httpClient->request(
                'GET',
                $this->apiUrl . '/health',
                ['timeout' => $this->timeout]
            );

            return $response->getStatusCode() === 200;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Obtient le statut de l'API
     *
     * @return array
     */
    public function getStatus(): array
    {
        try {
            $response = $this->httpClient->request(
                'GET',
                $this->apiUrl . '/health',
                ['timeout' => $this->timeout]
            );

            $data = json_decode($response->getContent(), true);

            return [
                'available' => $response->getStatusCode() === 200,
                'status' => $data['status'] ?? 'unknown',
                'model_loaded' => $data['model_loaded'] ?? false,
            ];
        } catch (\Exception $e) {
            return [
                'available' => false,
                'status' => 'error',
                'model_loaded' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Prédictions par lot
     *
     * @param array $predictions Tableau de prédictions
     * @return array
     */
    public function batchPredict(array $predictions): array
    {
        try {
            $response = $this->httpClient->request(
                'POST',
                $this->apiUrl . '/ai/batch_predict',
                [
                    'json' => $predictions,
                    'timeout' => 60,  # 60 seconds for batch operations
                ]
            );

            $data = json_decode($response->getContent(), true);

            return [
                'success' => $response->getStatusCode() === 200,
                'predictions' => $data['predictions'] ?? [],
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'predictions' => [],
            ];
        }
    }
}
