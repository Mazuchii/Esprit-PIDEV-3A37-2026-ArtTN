<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class GeminiOfferGeneratorService
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        #[Autowire('%env(string:GEMINI_API_KEY)%')]
        private readonly string $apiKey,
        #[Autowire('%env(string:GEMINI_MODEL)%')]
        private readonly string $model,
    ) {
    }

    public function generate(string $title, string $prompt): ?string
    {
        $title = trim($title);
        $prompt = trim($prompt);

        if ($title === '' || trim($this->apiKey) === '') {
            return null;
        }

        $instruction = <<<PROMPT
Tu es un expert RH francophone pour Museum Digital.
Redige une offre d'emploi riche, professionnelle et directement publiable.

Contraintes:
- Reponds uniquement avec le texte de l'offre, sans markdown.
- Ecris en francais clair, naturel et convaincant.
- Structure avec des sections: Presentation du poste, Missions principales, Profil recherche, Competences attendues, Ce que nous offrons.
- Adapte le texte au domaine culturel, museal, artistique ou numerique quand c'est pertinent.
- Evite les phrases vagues. Sois concret.
- Longueur cible: 220 a 320 mots.

Titre du poste: {$title}
Informations et mots-cles fournis par l'administrateur: {$prompt}
PROMPT;

        try {
            $response = $this->httpClient->request('POST', sprintf(
                'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
                rawurlencode($this->model)
            ), [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'x-goog-api-key' => $this->apiKey,
                ],
                'json' => [
                    'contents' => [
                        [
                            'role' => 'user',
                            'parts' => [
                                ['text' => $instruction],
                            ],
                        ],
                    ],
                    'generationConfig' => [
                        'temperature' => 0.72,
                        'topP' => 0.9,
                        'maxOutputTokens' => 850,
                    ],
                ],
                'timeout' => 18,
            ]);

            $payload = $response->toArray(false);
            $text = (string) ($payload['candidates'][0]['content']['parts'][0]['text'] ?? '');
            $text = trim($text);

            return $text !== '' ? $text : null;
        } catch (TransportExceptionInterface|\Throwable) {
            return null;
        }
    }
}
