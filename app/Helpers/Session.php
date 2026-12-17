<?php

declare(strict_types=1);

namespace App\Helpers;

class Session
{
    private static bool $started = false;

    public static function start(): void
    {
        if (self::$started || session_status() === PHP_SESSION_ACTIVE) {
            self::$started = true;
            return;
        }

        $name = (string) Config::get(
            'session.name',
            'BUMWONI_SACCO_SESSION'
        );

        session_name($name);

        $secure = (
            isset($_SERVER['HTTPS']) &&
            $_SERVER['HTTPS'] !== 'off'
        );

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');

        session_start();

        $now = time();

        $idleTimeout = (int) Config::get(
            'session.idle_timeout',
            1800
        );

        $absoluteTimeout = (int) Config::get(
            'session.absolute_timeout',
            28800
        );

        if (
            isset($_SESSION['_created_at'], $_SESSION['_last_activity']) &&
            (
                ($now - (int) $_SESSION['_last_activity']) > $idleTimeout ||
                ($now - (int) $_SESSION['_created_at']) > $absoluteTimeout
            )
        ) {
            self::destroy();
            session_start();
        }

        $_SESSION['_created_at'] ??= $now;
        $_SESSION['_last_activity'] = $now;

        self::$started = true;
    }

    public static function get(
        string $key,
        mixed $default = null
    ): mixed {
        self::start();

        return $_SESSION[$key] ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        self::start();
        unset($_SESSION[$key]);
    }

    public static function regenerate(): void
    {
        self::start();
        session_regenerate_id(true);
    }

    public static function flash(string $key, mixed $value): void
    {
        self::put('_flash_' . $key, $value);
    }

    public static function getFlash(
        string $key,
        mixed $default = null
    ): mixed {
        $flashKey = '_flash_' . $key;
        $value = self::get($flashKey, $default);
        self::forget($flashKey);

        return $value;
    }

    public static function destroy(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }

        session_destroy();
        self::$started = false;
    }
}
