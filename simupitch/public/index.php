<?php
declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;
use App\Core\Router;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

// Load environment variables
$dotenv = Dotenv::createImmutable(dirname(__DIR__));
$dotenv->safeLoad();

// Start Session
Session::start();

// Initialize Request
$request = new Request();

// Initialize Router
$router = new Router();

// Load Routes
require_once __DIR__ . '/../config/routes.php';

// Dispatch
try {
    $response = $router->dispatch($request->method(), $request->uri());
    $response->send();
} catch (\Exception $e) {
    if (filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
        dd($e->getMessage(), $e->getTrace());
    }
    
    $response = new Response(500);
    $response->withHeader('Content-Type', 'text/html');
    echo "<h1>500 Internal Server Error</h1>";
    exit;
}
