<?php
// Direct test to see if we can get any output
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('output_buffering', 0);
ini_set('implicit_flush', 1);

echo "Starting direct test...<br>";
echo str_repeat(' ', 4096); // Flush buffer
flush();

require_once dirname(__DIR__).'/vendor/autoload.php';

use Symfony\Component\Dotenv\Dotenv;
$projectDir = dirname(__DIR__);
if (is_file($projectDir . '/.env')) {
    (new Dotenv())->load($projectDir . '/.env');
}

echo "Loading Kernel...<br>";
echo str_repeat(' ', 4096);
flush();

require_once $projectDir . '/src/Kernel.php';

$kernel = new \App\Kernel('dev', true);
$kernel->boot();

echo "Kernel booted, getting container...<br>";
echo str_repeat(' ', 4096);
flush();

$container = $kernel->getContainer();
$request = \Symfony\Component\HttpFoundation\Request::createFromGlobals();

echo "Creating request handled...<br>";
echo str_repeat(' ', 4096);
flush();

$response = $kernel->handle($request);

echo "Response status: " . $response->getStatusCode() . "<br>";
echo "Response content length: " . strlen($response->getContent()) . "<br>";
echo str_repeat(' ', 4096);
flush();

echo "Outputting content:<br>";
echo $response->getContent();
