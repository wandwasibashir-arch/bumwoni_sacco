<?php

declare(strict_types=1);

namespace App\Core;

use ReflectionMethod;
use ReflectionNamedType;
use Throwable;

class Router
{
    private array $routes = [];

    public function get(string $uri, mixed $action): void
    {
        $this->addRoute('GET', $uri, $action);
    }

    public function post(string $uri, mixed $action): void
    {
        $this->addRoute('POST', $uri, $action);
    }

    private function addRoute(
        string $method,
        string $uri,
        mixed $action
    ): void {
        if (!is_callable($action)) {
            throw new \InvalidArgumentException(
                "Invalid route action for {$method} {$uri}. "
                . "Check that the controller method exists and is public."
            );
        }

        $uri = '/' . trim($uri, '/');

        if ($uri !== '/') {
            $uri = rtrim($uri, '/');
        }

        $this->routes[] = [
            'method' => strtoupper($method),
            'uri' => $uri,
            'action' => $action,
        ];
    }

    
public function dispatch(Request $request): void
{
    error_log(
        'REQUEST RECEIVED: ' .
        $request->method() . ' ' .
        $request->uri()
    );

    foreach ($this->routes as $route) {

        if ($route['method'] !== $request->method()) {
            continue;
        }

        $parameterNames = [];

        $template = preg_replace_callback(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/',
            static function (array $matches) use (&$parameterNames): string {
                $parameterNames[] = $matches[1];

                return '___ROUTE_PARAM_' . $matches[1] . '___';
            },
            $route['uri']
        );

        $pattern = preg_quote($template, '#');

        foreach ($parameterNames as $name) {
            $placeholder = preg_quote(
                '___ROUTE_PARAM_' . $name . '___',
                '#'
            );

            $pattern = str_replace(
                $placeholder,
                '(?P<' . $name . '>[^/]+)',
                $pattern
            );
        }

        if (!preg_match(
            '#^' . $pattern . '$#',
            $request->uri(),
            $matches
        )) {
            continue;
        }

        error_log(
            'ROUTE MATCHED: ' .
            $route['method'] . ' ' .
            $route['uri']
        );

        $parameters = [];

        foreach ($parameterNames as $name) {
            $parameters[] = rawurldecode($matches[$name]);
        }

        $action = $route['action'];

        if (is_array($action) && count($action) === 2) {

            $reflection = new ReflectionMethod(
                $action[0],
                $action[1]
            );

            $methodParameters = $reflection->getParameters();
            $arguments = [];

            if (!empty($methodParameters)) {
                $firstType = $methodParameters[0]->getType();

                if (
                    $firstType instanceof ReflectionNamedType
                    && $firstType->getName() === Request::class
                ) {
                    $arguments[] = $request;
                    array_shift($methodParameters);
                }
            }

            foreach ($parameters as $index => $value) {

                if (!isset($methodParameters[$index])) {
                    $arguments[] = $value;
                    continue;
                }

                $type = $methodParameters[$index]->getType();

                if ($type instanceof ReflectionNamedType) {
                    switch ($type->getName()) {
                        case 'int':
                            $value = (int) $value;
                            break;

                        case 'float':
                            $value = (float) $value;
                            break;

                        case 'string':
                            $value = (string) $value;
                            break;

                        case 'bool':
                            $value = filter_var(
                                $value,
                                FILTER_VALIDATE_BOOLEAN
                            );
                            break;
                    }
                }

                $arguments[] = $value;
            }

            $reflection->invokeArgs(
                is_object($action[0]) ? $action[0] : null,
                $arguments
            );

        } else {
            $action($request, ...$parameters);
        }

        return;
    }

    error_log('NO ROUTE MATCHED: ' . $request->uri());

    Response::notFound();
}

}
