<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class TranslationService
{
    public function __construct(private HttpClientInterface $httpClient)
    {
    }

    public function translateToArabic(string $text): string
    {
        $text = trim($text);
        if ($text === '') {
            return '';
        }

        try {
            $response = $this->httpClient->request('GET', 'https://api.mymemory.translated.net/get', [
                'query' => [
                    'q' => substr($text, 0, 450),
                    'langpair' => 'fr|ar',
                ],
                'timeout' => 8,
            ]);

            $payload = $response->toArray(false);

            return (string) ($payload['responseData']['translatedText'] ?? $text);
        } catch (TransportExceptionInterface|\Throwable) {
            return $text;
        }
    }
}
