<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Services\SystemSettingsService;
use DateTimeImmutable;
use DateTimeInterface;
use Throwable;

final class Settings
{
    private static ?array $cache = null;

    private static function load(): void
    {
        if (self::$cache !== null) {
            return;
        }

        self::$cache = [];

        try {
            self::$cache = (new SystemSettingsService())->getAll();
        } catch (Throwable $exception) {
            error_log(
                'Unable to load application settings: ' .
                $exception->getMessage()
            );
        }
    }

    public static function get(
        string $key,
        ?string $default = null
    ): ?string {
        self::load();

        $value = self::$cache[$key] ?? null;

        return $value === null ? $default : (string) $value;
    }

    public static function all(): array
    {
        self::load();

        return self::$cache;
    }

    public static function appName(): string
    {
        return self::get('app_name', 'Bumwoni SACCO')
            ?: 'Bumwoni SACCO';
    }

    public static function organizationName(): string
    {
        return self::get(
            'organization_name',
            'BUMWONI CO-OPERATIVE SAVING AND CREDIT SOCIETY LTD'
        ) ?: 'BUMWONI CO-OPERATIVE SAVING AND CREDIT SOCIETY LTD';
    }

    public static function logo(): string
    {
        return self::get(
            'organization_logo',
            '/assets/images/logo.png'
        ) ?: '/assets/images/logo.png';
    }

    public static function currencyCode(): string
    {
        return self::get('currency_code', 'UGX') ?: 'UGX';
    }

    public static function currencySymbol(): string
    {
        return self::get('currency_symbol', 'UGX') ?: 'UGX';
    }

    public static function money(
        int|float|string|null $amount,
        ?string $symbol = null
    ): string {
        $amount = is_numeric($amount) ? (float) $amount : 0.0;
        $symbol = $symbol ?? self::currencySymbol();

        return $symbol . ' ' . number_format($amount, 2);
    }

    public static function dateFormat(): string
    {
        $format = self::get('date_format', 'd/m/Y');

        return in_array(
            $format,
            ['d/m/Y', 'Y-m-d', 'm/d/Y'],
            true
        ) ? $format : 'd/m/Y';
    }

    public static function formatDate(
        DateTimeInterface|string|null $date,
        ?string $format = null
    ): string {
        if ($date === null || $date === '') {
            return '—';
        }

        try {
            $dateObject = $date instanceof DateTimeInterface
                ? $date
                : new DateTimeImmutable((string) $date);

            return $dateObject->format($format ?? self::dateFormat());
        } catch (Throwable) {
            return is_string($date) ? $date : '—';
        }
    }

    public static function timezone(): string
    {
        $timezone = self::get('timezone', 'Africa/Kampala')
            ?: 'Africa/Kampala';

        try {
            new \DateTimeZone($timezone);

            return $timezone;
        } catch (Throwable) {
            return 'Africa/Kampala';
        }
    }

    public static function applyTimezone(): void
    {
        date_default_timezone_set(self::timezone());
    }
}
