<?php

declare(strict_types=1);

namespace App\Core;

class Response
{
    public static function send(
        string $content,
        int $statusCode = 200
    ): void {
        http_response_code($statusCode);

        echo $content;
    }

    public static function redirect(
        string $url,
        int $statusCode = 302
    ): never {
        header('Location: ' . $url, true, $statusCode);
        exit;
    }

    public static function json(
        array $data,
        int $statusCode = 200
    ): void {
        http_response_code($statusCode);

        header('Content-Type: application/json; charset=UTF-8');

        echo json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        exit;
    }

    public static function notFound(): void
    {
        http_response_code(404);

        echo '404 - Page not found';
    }

    public static function serverError(): void
    {
        http_response_code(500);

        echo '500 - Internal server error';
    }
}
