<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Serve Static Assets Directly
|--------------------------------------------------------------------------
| Allow PHP's built-in development server to serve CSS, JavaScript,
| images and fonts without passing them through the application router.
*/

$requestPath = parse_url(
    $_SERVER['REQUEST_URI'] ?? '/',
    PHP_URL_PATH
);

$requestPath = rawurldecode($requestPath ?: '/');

$staticExtensions = [
    'css',
    'js',
    'png',
    'jpg',
    'jpeg',
    'gif',
    'svg',
    'ico',
    'webp',
    'woff',
    'woff2',
    'ttf',
    'eot'
];

$extension = strtolower(
    pathinfo($requestPath, PATHINFO_EXTENSION)
);

if (in_array($extension, $staticExtensions, true)) {
    $publicDirectory = realpath(__DIR__);

    $requestedFile = realpath(
        __DIR__ . DIRECTORY_SEPARATOR .
        ltrim($requestPath, '/\\')
    );

    if (
        $publicDirectory !== false &&
        $requestedFile !== false &&
        str_starts_with(
            $requestedFile,
            $publicDirectory . DIRECTORY_SEPARATOR
        ) &&
        is_file($requestedFile)
    ) {
        return false;
    }
}

/*
|--------------------------------------------------------------------------
| Application Bootstrap
|--------------------------------------------------------------------------
*/

use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Helpers\Config;

require_once dirname(__DIR__) . '/bootstrap/app.php';

try {
    $router = new Router();

    require BASE_PATH . '/routes/web.php';

    $request = new Request();

    $router->dispatch($request);

} catch (Throwable $exception) {
    error_log(
        'Application error: ' . $exception->getMessage()
    );

    if (Config::get('debug', false)) {
        http_response_code(500);

        echo '<h1>Application Error</h1>';
        echo '<pre>' .
            htmlspecialchars(
                $exception->getMessage(),
                ENT_QUOTES,
                'UTF-8'
            ) .
            '</pre>';
    } else {
        Response::serverError();
    }
}
