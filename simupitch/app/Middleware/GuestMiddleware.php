<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Session;
use App\Core\Response;

class GuestMiddleware {
    public function handle(callable $next): void {
        if (Session::has('user_id')) {
            Response::redirect('/dashboard')->send();
            exit;
        }
        
        $next();
    }
}
