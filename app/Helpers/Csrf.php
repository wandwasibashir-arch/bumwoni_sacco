<?php

declare(strict_types=1);

namespace App\Helpers;

class Csrf
{
    public static function token(): string
    {
        Session::start();

        $token = Session::get('_csrf_token');

        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            Session::put('_csrf_token', $token);
        }

        return $token;
    }

    public static function verify(?string $token): bool
    {
        if (!is_string($token) || $token === '') {
            return false;
        }

        $storedToken = Session::get('_csrf_token');

        return is_string($storedToken) &&
            $storedToken !== '' &&
            hash_equals($storedToken, $token);
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_token" value="' .
            htmlspecialchars(
                self::token(),
                ENT_QUOTES,
                'UTF-8'
            ) .
            '">';
    }

    public static function regenerate(): void
    {
        Session::start();

        Session::put(
            '_csrf_token',
            bin2hex(random_bytes(32))
        );
    }
}
