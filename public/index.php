<?php

use App\Kernel;
use Symfony\Component\HttpFoundation\Request;

// Set UTF-8 encoding
ini_set('default_charset', 'UTF-8');
mb_internal_encoding('UTF-8');

require_once dirname(__DIR__).'/vendor/autoload.php';

if (is_file(dirname(__DIR__).'/.env')) {
    (new Symfony\Component\Dotenv\Dotenv())->load(dirname(__DIR__).'/.env');
}

$kernel = new Kernel('dev', true);
$kernel->boot();

$request = Request::createFromGlobals();
$response = $kernel->handle($request);

$response->send();

$kernel->terminate($request, $response);
