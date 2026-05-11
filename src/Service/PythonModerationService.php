<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Psr\Log\LoggerInterface;

/**
 * Service de modération utilisant le serveur Python Flask
 * Compatible avec le système Java - utilise le même serveur Python
 */
class PythonModerationService
{
    private const API_URL = 'http://localhost:5001/moderate';
    private const HEALTH_URL = 'http://localhost:5001/health';
    private const TIMEOUT = 5; // 5 seconds timeout

    private HttpClientInterface $httpClient;
    private LoggerInterface $logger;

    public function __construct(HttpClientInterface $httpClient, LoggerInterface $logger)
    {
        $this->httpClient = $httpClient;
        $this->logger = $logger;
    }

    /**
     * Analyse le texte via le serveur Python Flask
     * 
     * @param string $text Le texte à analyser
     * @return array ['label' => string, 'is_toxic' => bool, 'is_spam' => bool, 'status' => string]
     */
    public function moderateText(string $text): array
    {
        try {
            $response = $this->httpClient->request('POST', self::API_URL, [
                'json' => ['text' => $text],
                'timeout' => self::TIMEOUT,
                'headers' => [
                    'Content-Type' => 'application/json',
                ],
            ]);

            $statusCode = $response->getStatusCode();
            
            if ($statusCode !== 200) {
                $this->logger->error('Python moderation API returned non-200 status', [
                    'status_code' => $statusCode,
                    'text' => substr($text, 0, 100),
                ]);
                return $this->getFallbackResult();
            }

            $data = $response->toArray();
            
            // Convertir le résultat Python en format Symfony
            return [
                'label' => $data['label'] ?? 'normal',
                'is_toxic' => $data['is_toxic'] ?? false,
                'is_spam' => $data['is_spam'] ?? false,
                'status' => $this->convertLabelToStatus($data['label'] ?? 'normal'),
            ];

        } catch (\Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface $e) {
            $this->logger->error('Failed to connect to Python moderation server', [
                'error' => $e->getMessage(),
                'text' => substr($text, 0, 100),
            ]);
            return $this->getFallbackResult();
            
        } catch (\Exception $e) {
            $this->logger->error('Error during moderation', [
                'error' => $e->getMessage(),
                'text' => substr($text, 0, 100),
            ]);
            return $this->getFallbackResult();
        }
    }

    /**
     * Vérifie si le serveur Python est disponible
     * 
     * @return bool
     */
    public function isServerAvailable(): bool
    {
        try {
            $response = $this->httpClient->request('GET', self::HEALTH_URL, [
                'timeout' => 2,
            ]);
            
            $data = $response->toArray();
            return ($data['status'] ?? '') === 'ok';
            
        } catch (\Exception $e) {
            $this->logger->warning('Python moderation server health check failed', [
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Convertit le label Python en statut Symfony
     * 
     * @param string $label
     * @return string
     */
    private function convertLabelToStatus(string $label): string
    {
        return match($label) {
            'normal' => 'approved',
            'toxique', 'toxic' => 'rejected',
            'spam' => 'rejected',
            default => 'pending',
        };
    }

    /**
     * Résultat par défaut en cas d'erreur (approuve par défaut pour ne pas bloquer)
     * 
     * @return array
     */
    private function getFallbackResult(): array
    {
        return [
            'label' => 'normal',
            'is_toxic' => false,
            'is_spam' => false,
            'status' => 'approved',
        ];
    }

    /**
     * Analyse avec détails (compatible avec l'ancienne interface)
     * 
     * @param string $text
     * @return array
     */
    public function analyze(string $text): array
    {
        $result = $this->moderateText($text);
        
        $reasons = [];
        if ($result['is_toxic']) {
            $reasons[] = 'Contenu toxique détecté';
        }
        if ($result['is_spam']) {
            $reasons[] = 'Spam détecté';
        }
        
        // Calculer un score pour compatibilité (100 = bon, 0 = mauvais)
        $score = 100;
        if ($result['is_toxic']) {
            $score = 10; // Très mauvais score pour toxique
        } elseif ($result['is_spam']) {
            $score = 20; // Mauvais score pour spam
        }
        
        return [
            'score' => $score,
            'status' => $result['status'],
            'reasons' => $reasons,
            'label' => $result['label'],
            'is_toxic' => $result['is_toxic'],
            'is_spam' => $result['is_spam'],
        ];
    }
}
