<?php
// Debug script to test Stripe configuration
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once dirname(__DIR__).'/config/bootstrap.php';

echo "<h1>Stripe Configuration Test</h1>";

// Load Symfony environment
$kernel = new \App\Kernel('dev', true);
$kernel->boot();
$container = $kernel->getContainer();

// Get environment variables
echo "<h2>Environment Variables:</h2>";
echo "<pre>";
echo "STRIPE_SECRET_KEY from _ENV: " . (isset($_ENV['STRIPE_SECRET_KEY']) ? var_export($_ENV['STRIPE_SECRET_KEY'], true) : 'NOT SET') . "\n";
echo "STRIPE_SECRET_KEY from _SERVER: " . (isset($_SERVER['STRIPE_SECRET_KEY']) ? var_export($_SERVER['STRIPE_SECRET_KEY'], true) : 'NOT SET') . "\n";
echo "STRIPE_SECRET_KEY from getenv: " . (getenv('STRIPE_SECRET_KEY') ? var_export(getenv('STRIPE_SECRET_KEY'), true) : 'NOT SET') . "\n";
echo "APP_URL from _ENV: " . (isset($_ENV['APP_URL']) ? var_export($_ENV['APP_URL'], true) : 'NOT SET') . "\n";
echo "</pre>";

// Try to get from Symfony container
echo "<h2>Symfony Container:</h2>";
try {
    $dotenv = $container->get('dotenv');
    echo "Dotenv loaded: YES<br>";
} catch (\Exception $e) {
    echo "Dotenv error: " . $e->getMessage() . "<br>";
}

// Test PaymentService
echo "<h2>Testing PaymentService:</h2>";
$paymentService = $container->get(\App\Service\PaymentService::class);
echo "PaymentService loaded: YES<br>";
echo "Is Stripe configured: " . ($paymentService->isConfigured() ? 'YES' : 'NO') . "<br>";

// Try to create a test payment link
echo "<h2>Testing Payment Link Creation:</h2>";
$testItems = [
    ['name' => 'Test Product', 'price' => 10.00, 'quantity' => 1, 'description' => 'Test']
];
$result = $paymentService->createPaymentLink($testItems, 'TEST-001', 'test@test.com');
echo "<pre>";
print_r($result);
echo "</pre>";
