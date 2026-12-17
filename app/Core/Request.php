<?php

declare(strict_types=1);

namespace App\Core;

class Request
{
    private string $method;
    private string $uri;

    public function __construct()
    {
        $this->method = strtoupper(
            $_SERVER['REQUEST_METHOD'] ?? 'GET'
        );

        $this->uri = parse_url(
            $_SERVER['REQUEST_URI'] ?? '/',
            PHP_URL_PATH
        ) ?: '/';

        $this->uri = '/' . trim($this->uri, '/');

        if ($this->uri !== '/') {
            $this->uri = rtrim($this->uri, '/');
        }
    }

    public function method(): string
    {
        return $this->method;
    }

    public function uri(): string
    {
        return $this->uri;
    }

    public function input(
        string $key,
        mixed $default = null
    ): mixed {
        $data = $this->all();

        return $data[$key] ?? $default;
    }

    public function all(): array
    {
        $data = $_GET;

        if ($this->method === 'POST') {
            $data = array_merge($data, $_POST);
        }

        return $data;
    }

    public function ip(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }

    public function userAgent(): string
    {
        return $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    }

    public function isAjax(): bool
    {
        return strtolower(
            $_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''
        ) === 'xmlhttprequest';
    }
}
