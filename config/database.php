<?php
declare(strict_types=1);

// Read environment variables with local development defaults.
function databaseEnvironment(
    string $name,
    string $default
): string {
    $value = getenv($name);

    return $value === false ? $default : $value;
}

// Database configuration.
define('DB_HOST', databaseEnvironment('BANNERPRO_DB_HOST', '127.0.0.1'));
define('DB_PORT', databaseEnvironment('BANNERPRO_DB_PORT', '3306'));
define('DB_NAME', databaseEnvironment('BANNERPRO_DB_NAME', 'bannerpro'));
define('DB_USER', databaseEnvironment('BANNERPRO_DB_USER', 'root'));
define('DB_PASS', databaseEnvironment('BANNERPRO_DB_PASS', ''));

// Create and reuse a secure PDO database connection.
function getDB(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST
            . ';port=' . DB_PORT
            . ';dbname=' . DB_NAME
            . ';charset=utf8mb4';

        try {
            $pdo = new PDO(
                $dsn,
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $exception) {
            // Log technical details without exposing credentials.
            error_log($exception->getMessage());

            throw new RuntimeException(
                'Database connection failed.'
            );
        }
    }

    return $pdo;
}
