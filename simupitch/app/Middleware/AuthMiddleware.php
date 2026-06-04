<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Session;
use App\Core\Response;

class AuthMiddleware {
    public function handle(callable $next): void {
        if (!Session::has('user_id')) {
            Session::flash('error', 'Debes iniciar sesión para continuar.');
            Response::redirect('/login')->send();
            exit;
        }
        
        $next();
    }
}
