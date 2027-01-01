<?php

declare(strict_types=1);

namespace Rugatech\Dearth;

use PDO;
use PDOException;

final class Database
{
    private static ?PDO $connection = null;

    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                Config::get('database.host'),
                Config::get('database.port'),
                Config::get('database.database'),
                Config::get('database.charset')
            );

            try {
                self::$connection = new PDO(
                    $dsn,
                    Config::get('database.username'),
                    Config::get('database.password'),
                    Config::get('database.options')
                );
            } catch (PDOException $exception) {
                $driverCode = $exception->errorInfo[1] ?? $exception->getCode();
                $reason = match ((string) $driverCode) {
                    '1045' => 'Access denied: check MySQL credentials and account permissions',
                    '1044' => 'Access denied to the configured database',
                    '1049' => 'Configured database does not exist',
                    '2002', '2003' => 'Unable to reach the MySQL server',
                    default => 'MySQL connection failed',
                };

                error_log(sprintf(
                    'Database connection error: %s (code %s).',
                    $reason,
                    ctype_digit((string) $driverCode) ? (string) $driverCode : 'unknown'
                ));
                throw $exception;
            }
        }

        return self::$connection;
    }
}
