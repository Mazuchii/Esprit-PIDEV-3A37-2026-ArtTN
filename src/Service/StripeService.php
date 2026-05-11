<?php

namespace App\Service;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class StripeService
{
    private const FALLBACK_PAYMENT_LINK = 'https://buy.stripe.com/test_00wdR8dKUf1DfY5b3c7g400';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly LoggerInterface $logger,
        #[Autowire('%env(STRIPE_SECRET_KEY)%')]
        private readonly string $stripeSecretKey,
    ) {
    }

    public function createPaymentLink(
        float $amount,
        string $currency,
        int $orderId,
        string $successUrl,
        string $cancelUrl
    ): string {
        if (!$this->stripeSecretKey) {
            $this->logger->error('Stripe secret key is not configured. Using fallback payment link.', [
                'order_id' => $orderId,
            ]);

            return self::FALLBACK_PAYMENT_LINK;
        }

        $unitAmount = (int) round($amount * 100);
        if ($unitAmount <= 0) {
            throw new \InvalidArgumentException('Payment amount must be greater than zero.');
        }

        $payload = [
            'line_items[0][price_data][currency]' => strtolower($currency),
            'line_items[0][price_data][product_data][name]' => 'Commande Museum Digital #' . $orderId,
            'line_items[0][price_data][unit_amount]' => (string) $unitAmount,
            'line_items[0][quantity]' => '1',
            'payment_method_types[0]' => 'card',
            'after_completion[type]' => 'redirect',
            'after_completion[redirect][url]' => $successUrl,
        ];

        try {
            $this->logger->info('Stripe payment link REST call', [
                'order_id' => $orderId,
                'amount' => $amount,
                'currency' => $currency,
                'success_url' => $successUrl,
                'cancel_url' => $cancelUrl,
            ]);

            $response = $this->httpClient->request('POST', 'https://api.stripe.com/v1/payment_links', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->stripeSecretKey,
                    'Content-Type' => 'application/x-www-form-urlencoded',
                ],
                'body' => $payload,
            ]);

            $statusCode = $response->getStatusCode();
            $content = $response->getContent(false);
            $data = json_decode($content, true);

            $this->logger->info('Stripe payment link API response', [
                'order_id' => $orderId,
                'status_code' => $statusCode,
                'response' => $data ?? $content,
            ]);

            if ($statusCode < 200 || $statusCode >= 300 || !is_array($data) || empty($data['url'])) {
                $this->logger->error('Stripe payment link creation failed. Using fallback payment link.', [
                    'order_id' => $orderId,
                    'status_code' => $statusCode,
                    'response' => $data ?? $content,
                    'fallback_payment_link' => self::FALLBACK_PAYMENT_LINK,
                ]);

                return self::FALLBACK_PAYMENT_LINK;
            }

            $this->logger->info('Stripe payment link generated', [
                'order_id' => $orderId,
                'payment_link_url' => $data['url'],
            ]);

            return (string) $data['url'];
        } catch (TransportExceptionInterface $exception) {
            $this->logger->error('Stripe payment link transport error', [
                'order_id' => $orderId,
                'error' => $exception->getMessage(),
                'fallback_payment_link' => self::FALLBACK_PAYMENT_LINK,
            ]);

            return self::FALLBACK_PAYMENT_LINK;
        }
    }
}
