<?php
declare(strict_types=1);

namespace App\Core;

class Session {
    public static function start(): void {
        if (session_status() === PHP_SESSION_NONE) {
            $config = require dirname(__DIR__, 2) . '/config/app.php';
            $sessionConfig = $config['session'] ?? [];
            
            session_set_cookie_params([
                'lifetime' => ($sessionConfig['lifetime'] ?? 120) * 60,
                'path' => '/',
                'domain' => '',
                'secure' => isset($_SERVER['HTTPS']),
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
            
            if (isset($sessionConfig['name'])) {
                session_name($sessionConfig['name']);
            }
            
            session_start();
        }
    }

    public static function set(string $key, $value): void {
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, $default = null) {
        return $_SESSION[$key] ?? $default;
    }

    public static function has(string $key): bool {
        return isset($_SESSION[$key]);
    }

    public static function delete(string $key): void {
        unset($_SESSION[$key]);
    }

    public static function flash(string $key, $value = null) {
        if ($value === null) {
            return self::getFlash($key);
        }
        $_SESSION['_flash'][$key] = $value;
    }

    public static function getFlash(string $key) {
        if (isset($_SESSION['_flash'][$key])) {
            $value = $_SESSION['_flash'][$key];
            unset($_SESSION['_flash'][$key]);
            return $value;
        }
        return null;
    }

    public static function destroy(): void {
        self::start();
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
    }

    public static function regenerate(): void {
        session_regenerate_id(true);
    }

    public static function csrfToken(): string {
        if (!self::has('_csrf_token')) {
            self::set('_csrf_token', bin2hex(random_bytes(32)));
        }
        return self::get('_csrf_token');
    }

    public static function verifyCsrf(?string $token): bool {
        if (!$token || !self::has('_csrf_token')) {
            return false;
        }
        return hash_equals(self::get('_csrf_token'), $token);
    }
}
