<?php
declare(strict_types=1);

namespace App\Core;

class Controller {
    protected Request $request;
    protected View $view;

    public function __construct() {
        $this->request = new Request();
        $this->view = new View();
    }

    protected function render(string $view, array $data = [], string $layout = 'main'): Response {
        $content = $this->view->render($view, $data, $layout);
        return new Response(200, $content);
    }

    protected function redirect(string $url): Response {
        return Response::redirect($url);
    }

    protected function json($data, int $statusCode = 200): Response {
        return Response::json($data, $statusCode);
    }

    protected function back(): Response {
        return Response::back();
    }

    protected function flash(string $type, string $message): void {
        Session::flash($type, $message);
    }
}
