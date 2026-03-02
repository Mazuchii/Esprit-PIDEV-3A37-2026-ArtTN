<?php

namespace App\Service;

use Stripe\StripeClient;
use Stripe\Exception\ApiErrorException;

class PaymentService
{
    private ?StripeClient $stripeClient = null;
    private string $webhookSecret;

    public function __construct()
    {
        // Get Stripe keys from environment using Symfony's environment variable handling
        $stripeSecretKey = $_ENV['STRIPE_SECRET_KEY'] ?? $_SERVER['STRIPE_SECRET_KEY'] ?? getenv('STRIPE_SECRET_KEY');
        $this->webhookSecret = $_ENV['STRIPE_WEBHOOK_SECRET'] ?? $_SERVER['STRIPE_WEBHOOK_SECRET'] ?? getenv('STRIPE_WEBHOOK_SECRET') ?? '';
        
        // Store whether Stripe is configured
        $this->stripeClient = null;
        
        if (!empty($stripeSecretKey)) {
            $this->stripeClient = new StripeClient($stripeSecretKey);
        }
    }

    /**
     * Check if Stripe is configured
     */
    public function isConfigured(): bool
    {
        return $this->stripeClient !== null;
    }

    /**
     * Create a payment link for the order
     */
    public function createPaymentLink(array $items, string $orderNumber, string $customerEmail): array
    {
        // Check if Stripe is configured
        if (!$this->stripeClient) {
            return [
                'success' => false,
                'error' => 'Stripe is not configured. Please set STRIPE_SECRET_KEY in your .env file.',
                'configured' => false,
            ];
        }

        $lineItems = [];
        $totalAmount = 0;

        foreach ($items as $item) {
            $unitAmount = (int)($item['price'] * 100); // Convert to cents
            $totalAmount += $unitAmount * $item['quantity'];
            
            $lineItems[] = [
                'price_data' => [
                    'currency' => 'usd',
                    'product_data' => [
                        'name' => $item['name'],
                        'description' => $item['description'] ?? '',
                    ],
                    'unit_amount' => $unitAmount,
                ],
                'quantity' => $item['quantity'],
            ];
        }

        try {
            // Create a checkout session with payment link
            $session = $this->stripeClient->checkout->sessions->create([
                'payment_method_types' => ['card'],
                'line_items' => $lineItems,
                'mode' => 'payment',
                'success_url' => $_ENV['APP_URL'] ?? 'http://127.0.0.1:8004' . '/payment/success?session_id={CHECKOUT_SESSION_ID}&order=' . urlencode($orderNumber),
                'cancel_url' => $_ENV['APP_URL'] ?? 'http://127.0.0.1:8004' . '/payment/cancel?order=' . urlencode($orderNumber),
                'customer_email' => $customerEmail,
                'metadata' => [
                    'order_number' => $orderNumber,
                ],
            ]);

            return [
                'success' => true,
                'payment_url' => $session->url,
                'session_id' => $session->id,
            ];
        } catch (ApiErrorException $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Create a simple payment link (Payment Link API - older approach)
     */
    public function createSimplePaymentLink(float $amount, string $productName, string $orderNumber): array
    {
        // Check if Stripe is configured
        if (!$this->stripeClient) {
            return [
                'success' => false,
                'error' => 'Stripe is not configured. Please set STRIPE_SECRET_KEY in your .env file.',
                'configured' => false,
            ];
        }

        $unitAmount = (int)($amount * 100); // Convert to cents

        try {
            // Create a checkout session instead (more modern approach)
            $session = $this->stripeClient->checkout->sessions->create([
                'payment_method_types' => ['card'],
                'line_items' => [
                    [
                        'price_data' => [
                            'currency' => 'usd',
                            'product_data' => [
                                'name' => $productName,
                            ],
                            'unit_amount' => $unitAmount,
                        ],
                        'quantity' => 1,
                    ],
                ],
                'mode' => 'payment',
                'success_url' => ($_ENV['APP_URL'] ?? 'http://127.0.0.1:8004') . '/payment/success?session_id={CHECKOUT_SESSION_ID}&order=' . urlencode($orderNumber),
                'cancel_url' => ($_ENV['APP_URL'] ?? 'http://127.0.0.1:8004') . '/payment/cancel',
            ]);

            return [
                'success' => true,
                'payment_url' => $session->url,
                'session_id' => $session->id,
            ];
        } catch (ApiErrorException $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Verify payment session
     */
    public function verifyPayment(string $sessionId): array
    {
        try {
            $session = $this->stripeClient->checkout->sessions->retrieve($sessionId);
            
            return [
                'success' => true,
                'payment_status' => $session->payment_status,
                'payment_intent' => $session->payment_intent,
            ];
        } catch (ApiErrorException $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get Stripe instance for webhooks
     */
    public function getStripeClient(): ?StripeClient
    {
        return $this->stripeClient;
    }
}
