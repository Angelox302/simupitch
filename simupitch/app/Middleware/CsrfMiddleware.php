<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Session;
use App\Core\Response;

class CsrfMiddleware {
    public function handle(callable $next): void {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($method === 'POST' && isset($_POST['_method'])) {
            $method = strtoupper($_POST['_method']);
        }

        if (in_array($method, ['POST', 'PUT', 'DELETE'])) {
            $token = $_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
            if (!Session::verifyCsrf($token)) {
                if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                    Response::json(['error' => 'Token CSRF inválido o expirado'], 419)->send();
                } else {
                    Session::flash('error', 'Token de seguridad inválido o expirado. Por favor intenta nuevamente.');
                    Response::back()->send();
                }
                exit;
            }
        }
        
        $next();
    }
}
