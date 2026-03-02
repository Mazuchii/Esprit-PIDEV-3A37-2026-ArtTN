<?php
// Debug script to test if the app boots properly
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Starting debug...<br>";

require_once dirname(__DIR__).'/vendor/autoload_runtime.php';

echo "Autoloader loaded<br>";

// Try to get the kernel
$kernel = new \App\Kernel('dev', true);
$kernel->boot();

echo "Kernel booted<br>";

$container = $kernel->getContainer();
echo "Container loaded<br>";

// Try to get the router
$router = $container->get('router');
echo "Router loaded<br>";

echo "Debug complete - application is working!";
