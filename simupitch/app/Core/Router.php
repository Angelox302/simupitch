<?php
declare(strict_types=1);

namespace App\Core;

class Router {
    private array $routes = [];

    public function get(string $path, callable|string $handler, array $middleware = []): void {
        $this->addRoute('GET', $path, $handler, $middleware);
    }

    public function post(string $path, callable|string $handler, array $middleware = []): void {
        $this->addRoute('POST', $path, $handler, $middleware);
    }

    private function addRoute(string $method, string $path, callable|string $handler, array $middleware): void {
        // Convert {param} to named regex groups
        $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[a-zA-Z0-9_-]+)', $path);
        $pattern = "#^" . $pattern . "$#";

        $this->routes[] = [
            'method' => $method,
            'pattern' => $pattern,
            'handler' => $handler,
            'middleware' => $middleware
        ];
    }

    public function dispatch(string $method, string $uri): Response {
        $parsedUrl = parse_url($uri);
        $path = $parsedUrl['path'] ?? '/';

        foreach ($this->routes as $route) {
            if ($route['method'] === $method && preg_match($route['pattern'], $path, $matches)) {
                
                // Run middleware
                $this->runMiddleware($route['middleware']);

                // Extract params
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

                // Execute handler
                return $this->executeHandler($route['handler'], $params);
            }
        }

        // 404
        $view = new View();
        return new Response(404, $view->render('errors/404'));
    }

    private function runMiddleware(array $middlewares): void {
        foreach ($middlewares as $mwName) {
            $class = match($mwName) {
                'auth' => \App\Middleware\AuthMiddleware::class,
                'guest' => \App\Middleware\GuestMiddleware::class,
                'csrf' => \App\Middleware\CsrfMiddleware::class,
                default => null
            };
            
            if ($class) {
                $mw = new $class();
                $mw->handle(function() {}); // Next closure doesn't do much in this simple implementation
            }
        }
    }

    private function executeHandler(callable|string $handler, array $params): Response {
        if (is_callable($handler)) {
            $result = call_user_func_array($handler, $params);
        } else {
            [$controllerName, $method] = explode('@', $handler);
            $controllerClass = "App\\Controllers\\{$controllerName}";
            
            if (!class_exists($controllerClass)) {
                throw new \Exception("Controller {$controllerClass} not found");
            }
            
            $controller = new $controllerClass();
            if (!method_exists($controller, $method)) {
                throw new \Exception("Method {$method} not found in {$controllerClass}");
            }
            
            $result = call_user_func_array([$controller, $method], $params);
        }

        if ($result instanceof Response) {
            return $result;
        }

        if (is_array($result) || is_object($result)) {
            return Response::json($result);
        }

        return new Response(200, (string)$result);
    }
}
