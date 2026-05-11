<?php

namespace App\Service;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

/**
 * Service de modération utilisant l'API OpenAI
 * 
 * Cette classe utilise l'API de modération d'OpenAI pour analyser le contenu
 * et détecter la toxicité, le spam, et autres contenus inappropriés.
 * 
 * L'API est gratuite pour la modération: https://platform.openai.com/docs/guides/moderation
 */
class OpenAIModerationService
{
    private string $apiKey;
    private string $apiEndpoint;
    private Client $httpClient;
    
    // Seuil pour considérer un contenu comme toxique (0-1)
    private const TOXICITY_THRESHOLD = 0.5;
    
    public function __construct(ParameterBagInterface $parameterBag)
    {
        // Récupérer la clé API depuis les paramètres
        $this->apiKey = $parameterBag->get('openai_api_key') ?? '';
        
        // Endpoint de l'API de modération OpenAI
        $this->apiEndpoint = 'https://api.openai.com/v1/moderations';
        
        // Initialiser le client HTTP
        $this->httpClient = new Client([
            'timeout' => 30,
            'headers' => [
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ]
        ]);
    }
    
    /**
     * Analyse le contenu avec l'API OpenAI Moderation
     * 
     * @param string $content Le contenu à analyser
     * @return array ['score' => float, 'flagged' => bool, 'categories' => array, 'success' => bool, 'error' => string|null]
     */
    public function analyze(string $content): array
    {
        // Vérifier si la clé API est configurée
        if (empty($this->apiKey)) {
            return [
                'score' => 0,
                'flagged' => false,
                'categories' => [],
                'success' => false,
                'error' => 'OpenAI API key not configured. Please add openai_api_key to your parameters.'
            ];
        }
        
        // Vérifier si le contenu est vide
        if (empty(trim($content))) {
            return [
                'score' => 0,
                'flagged' => false,
                'categories' => [],
                'success' => true,
                'error' => null
            ];
        }
        
        try {
            // Appeler l'API OpenAI
            $response = $this->httpClient->post($this->apiEndpoint, [
                'json' => [
                    'input' => $content
                ]
            ]);
            
            // Parser la réponse
            $data = json_decode($response->getBody()->getContents(), true);
            
            if (!isset($data['results']) || empty($data['results'])) {
                return [
                    'score' => 0,
                    'flagged' => false,
                    'categories' => [],
                    'success' => false,
                    'error' => 'Invalid response from OpenAI API'
                ];
            }
            
            $result = $data['results'][0];
            
            // Extraire les informations de modération
            $flagged = $result['flagged'] ?? false;
            $categoryScores = $result['category_scores'] ?? [];
            $categories = $result['categories'] ?? [];
            
            // Calculer un score global de toxicité (0-100)
            // On prend le maximum des scores de toxicité
            $toxicCategories = [
                'hate' => $categoryScores['hate'] ?? 0,
                'hate/threatening' => $categoryScores['hate/threatening'] ?? 0,
                'harassment' => $categoryScores['harassment'] ?? 0,
                'harassment/threatening' => $categoryScores['harassment/threatening'] ?? 0,
                'self-harm' => $categoryScores['self-harm'] ?? 0,
                'self-harm/intent' => $categoryScores['self-harm/intent'] ?? 0,
                'self-harm/instructions' => $categoryScores['self-harm/instructions'] ?? 0,
                'sexual' => $categoryScores['sexual'] ?? 0,
                'sexual/minors' => $categoryScores['sexual/minors'] ?? 0,
                'violence' => $categoryScores['violence'] ?? 0,
                'violence/graphic' => $categoryScores['violence/graphic'] ?? 0,
            ];
            
            // Le score de toxicité est le maximum de tous les scores
            $maxToxicity = max(array_values($toxicCategories));
            $score = round((1 - $maxToxicity) * 100, 2); // Convertir en score 0-100 (100 = OK, 0 = toxique)
            
            return [
                'score' => $score,
                'flagged' => $flagged,
                'categories' => $categories,
                'category_scores' => $categoryScores,
                'success' => true,
                'error' => null
            ];
            
        } catch (RequestException $e) {
            // Gérer les erreurs de requête
            $errorMessage = $e->getMessage();
            
            // Essayer de parser le message d'erreur JSON
            if ($e->hasResponse()) {
                $responseBody = $e->getResponse()->getBody()->getContents();
                $errorData = json_decode($responseBody, true);
                if (isset($errorData['error']['message'])) {
                    $errorMessage = $errorData['error']['message'];
                }
            }
            
            return [
                'score' => 0,
                'flagged' => false,
                'categories' => [],
                'success' => false,
                'error' => 'OpenAI API error: ' . $errorMessage
            ];
        } catch (\Exception $e) {
            return [
                'score' => 0,
                'flagged' => false,
                'categories' => [],
                'success' => false,
                'error' => 'Error: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Vérifie rapidement si le contenu est approprié
     * 
     * @param string $content Le contenu à vérifier
     * @return bool True si le contenu est approprié, False sinon
     */
    public function isContentSafe(string $content): bool
    {
        $result = $this->analyze($content);
        
        if (!$result['success']) {
            // En cas d'erreur, on laisse passer le contenu
            // mais on log l'erreur
            return true;
        }
        
        return !$result['flagged'];
    }
    
    /**
     * Définit la clé API (pour les tests ou injection)
     * 
     * @param string $apiKey La clé API OpenAI
     */
    public function setApiKey(string $apiKey): void
    {
        $this->apiKey = $apiKey;
        
        // Recréer le client avec la nouvelle clé
        $this->httpClient = new Client([
            'timeout' => 30,
            'headers' => [
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ]
        ]);
    }
    
    /**
     * Vérifie si l'API est configurée
     * 
     * @return bool True si la clé API est configurée
     */
    public function isConfigured(): bool
    {
        return !empty($this->apiKey);
    }
}
