<?php
declare(strict_types=1);

use App\Core\Session;

if (!function_exists('e')) {
    function e(string|null $str): string {
        return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8', false);
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string {
        $url = rtrim($_ENV['APP_URL'] ?? '', '/');
        return $url . '/' . ltrim($path, '/');
    }
}

if (!function_exists('url')) {
    function url(string $path): string {
        $url = rtrim($_ENV['APP_URL'] ?? '', '/');
        return $url . '/' . ltrim($path, '/');
    }
}

if (!function_exists('old')) {
    function old(string $key, $default = '') {
        $old = Session::getFlash('old');
        return $old[$key] ?? $default;
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string {
        $token = Session::csrfToken();
        return '<input type="hidden" name="_csrf_token" value="' . e($token) . '">';
    }
}

if (!function_exists('flash')) {
    function flash(string $type, string $message = null) {
        if ($message === null) {
            return Session::getFlash($type);
        }
        Session::flash($type, $message);
    }
}

if (!function_exists('auth_user')) {
    function auth_user(): ?array {
        return [
            'id' => Session::get('user_id'),
            'name' => Session::get('user_name'),
            'email' => Session::get('user_email'),
            'role' => Session::get('user_role'),
            'avatar' => Session::get('user_avatar')
        ];
    }
}

if (!function_exists('is_auth')) {
    function is_auth(): bool {
        return Session::has('user_id');
    }
}

if (!function_exists('redirect_to')) {
    function redirect_to(string $url) {
        header("Location: " . $url);
        exit;
    }
}

if (!function_exists('dd')) {
    function dd(...$vars) {
        echo '<pre style="background:#222;color:#0f0;padding:10px;">';
        foreach ($vars as $var) {
            var_dump($var);
        }
        echo '</pre>';
        die(1);
    }
}
