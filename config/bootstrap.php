<?php

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

// Load cached env vars if the .env.local.php file exists
// Skip if no .env or the runtime is already loaded
if (is_array($env = @include dirname(__DIR__).'/.env.local.php') && file_exists(dirname(__DIR__).'/.env')) {
    $_SERVER += $env;
    $_ENV += $env;
} elseif (!isset($_ENV['APP_ENV']) && !isset($_SERVER['APP_ENV'])) {
    if (!class_exists(Dotenv::class)) {
        throw new \RuntimeException('Please run "composer require symfony/dotenv" to load the ".env" files.');
    }
    
    (new Dotenv())->loadEnv(dirname(__DIR__).'/.env');
}
