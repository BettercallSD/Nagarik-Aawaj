<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;

final class Database
{
    private static ?PDO $connection = null;

    /** Opens the connection on first use and then reuses it for the whole request. */
    public static function connection(): PDO
    {
        if (self::$connection === null) {
            try {
                self::$connection = self::connect(Config::get('DB_NAME', 'nagarik_awaaz'));
            } catch (PDOException $e) {
                error_log('Database connection failed: ' . $e->getMessage());
                throw new HttpException(503, 'database_unavailable', 'The database is not available.', previous: $e);
            }
        }

        return self::$connection;
    }

    /** Pass null to connect before the database itself exists (used by bin/migrate.php). */
    public static function connect(?string $database): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;charset=utf8mb4',
            Config::get('DB_HOST', '127.0.0.1'),
            Config::get('DB_PORT', '3306')
        );
        if ($database !== null) {
            $dsn .= ";dbname=$database";
        }

        $pdo = new PDO($dsn, Config::get('DB_USER', 'root'), Config::get('DB_PASSWORD'), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Use MySQL's real prepared statements: SQL and values travel separately.
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => 5,
        ]);
        // Read and write every timestamp in UTC, whatever the server's clock is set to.
        $pdo->exec("SET time_zone = '+00:00'");

        return $pdo;
    }
}
