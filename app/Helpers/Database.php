<?php

declare(strict_types=1);

namespace App\Helpers;

use PDO;
use PDOException;
use RuntimeException;

class Database
{
    private static ?PDO $connection = null;

    /**
     * Get the application's database connection.
     */
    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $config = require BASE_PATH . '/config/database.php';

        $host = $config['host'];
        $port = $config['port'];
        $database = $config['database'];
        $username = $config['username'];
        $password = $config['password'];
        $charset = $config['charset'];

        if (
            $database === '' ||
            $username === ''
        ) {
            throw new RuntimeException(
                'Database configuration is incomplete.'
            );
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $host,
            $port,
            $database,
            $charset
        );

        try {
            self::$connection = new PDO(
                $dsn,
                $username,
                $password,
                $config['options']
            );

            return self::$connection;

        } catch (PDOException $exception) {
            error_log(
                'Database connection failed: ' .
                $exception->getMessage()
            );

            throw new RuntimeException(
                'Unable to connect to the application database.',
                0,
                $exception
            );
        }
    }

    /**
     * Close the current database connection.
     */
    public static function disconnect(): void
    {
        self::$connection = null;
    }
}
