<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/vendor/autoload.php';

require_once BASE_PATH . '/app/Helpers/Env.php';

use App\Helpers\Env;

// Load environment variables.
Env::load(BASE_PATH . '/.env');

// Load application configuration.
$appConfig = require BASE_PATH . '/config/app.php';

// Set application timezone.
date_default_timezone_set($appConfig['timezone']);

// Error reporting.
if ($appConfig['debug']) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
}

// Register application autoloader.
spl_autoload_register(
    static function (string $class): void {
        $prefix = 'App\\';

        if (!str_starts_with($class, $prefix)) {
            return;
        }

        $relativeClass = substr($class, strlen($prefix));

        $file = BASE_PATH . '/app/' .
            str_replace('\\', '/', $relativeClass) .
            '.php';

        if (is_file($file)) {
            require_once $file;
        }
    }
);

// Store configuration globally for application access.
$GLOBALS['app_config'] = $appConfig;

// Start the secure application session.
\App\Helpers\Session::start();
// Start the secure application session.
\App\Helpers\Session::start();

// Apply the database-configured timezone.
// Falls back to Africa/Kampala if settings cannot be loaded.
\App\Helpers\Settings::applyTimezone();

return $appConfig;


return $appConfig;
