<?php

declare(strict_types=1);

namespace App\Helpers;

class Config
{
    /**
     * Retrieve a configuration value using dot notation.
     *
     * Example: Config::get('session.idle_timeout')
     */
    public static function get(
        string $key,
        mixed $default = null
    ): mixed {
        $config = $GLOBALS['app_config'] ?? [];

        $segments = explode('.', $key);

        foreach ($segments as $segment) {
            if (
                !is_array($config) ||
                !array_key_exists($segment, $config)
            ) {
                return $default;
            }

            $config = $config[$segment];
        }

        return $config;
    }
}
