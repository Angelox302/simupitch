<?php
declare(strict_types=1);

namespace App\Core;

class Response {
    private int $statusCode;
    private string $content;
    private array $headers = [];

    public function __construct(int $statusCode = 200, string $content = '') {
        $this->statusCode = $statusCode;
        $this->content = $content;
    }

    public function withHeader(string $name, string $value): self {
        $this->headers[$name] = $value;
        return $this;
    }

    public function send(): void {
        http_response_code($this->statusCode);
        foreach ($this->headers as $name => $value) {
            header("{$name}: {$value}");
        }
        echo $this->content;
    }

    public static function redirect(string $url, int $statusCode = 302): self {
        $response = new self($statusCode);
        $response->withHeader('Location', $url);
        return $response;
    }

    public static function json($data, int $statusCode = 200): self {
        $response = new self($statusCode, json_encode($data));
        $response->withHeader('Content-Type', 'application/json');
        return $response;
    }

    public static function back(): self {
        $url = $_SERVER['HTTP_REFERER'] ?? '/';
        return self::redirect($url);
    }
}
