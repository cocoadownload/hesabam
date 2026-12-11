<?php

declare(strict_types=1);

namespace Hesabam\Database;

use Hesabam\Support\Env;
use PDO;
use RuntimeException;

final class Connection
{
    private static ?PDO $pdo = null;
    private static string $activeDriver = '';

    public static function get(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $driver = self::normalizeDriver((string) Env::get('DB_DRIVER', 'mysql'));
        $host = (string) Env::get('DB_HOST', '127.0.0.1');
        $port = (string) Env::get('DB_PORT', $driver === 'pgsql' ? '5432' : '3306');
        $dbName = (string) Env::get('DB_NAME', '');
        $user = (string) Env::get('DB_USER', '');
        $pass = (string) Env::get('DB_PASS', '');
        $charset = (string) Env::get('DB_CHARSET', 'utf8mb4');

        self::$pdo = self::create($driver, $host, $port, $dbName, $user, $pass, $charset);
        self::$activeDriver = $driver;
        return self::$pdo;
    }

    public static function driver(): string
    {
        if (self::$activeDriver !== '') {
            return self::$activeDriver;
        }
        return self::normalizeDriver((string) Env::get('DB_DRIVER', 'mysql'));
    }

    public static function reset(): void
    {
        self::$pdo = null;
        self::$activeDriver = '';
    }

    public static function normalizeDriver(string $driver): string
    {
        $d = strtolower(trim($driver));
        if ($d === 'postgres' || $d === 'postgresql' || $d === 'pgsql') {
            return 'pgsql';
        }
        if ($d === 'mysql' || $d === 'mariadb') {
            return 'mysql';
        }
        throw new RuntimeException("Unsupported DB driver: {$driver}");
    }

    public static function create(
        string $driver,
        string $host,
        string $port,
        string $dbName,
        string $user,
        string $pass,
        string $charset = 'utf8mb4'
    ): PDO {
        $driver = self::normalizeDriver($driver);
        if ($dbName === '') {
            throw new RuntimeException('Database name cannot be empty.');
        }

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        if ($driver === 'pgsql') {
            $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $host, $port ?: '5432', $dbName);
            $pdo = new PDO($dsn, $user, $pass, $options);
            $pdo->exec("SET client_encoding TO 'UTF8'");
            return $pdo;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $host,
            $port ?: '3306',
            $dbName,
            $charset ?: 'utf8mb4'
        );
        $pdo = new PDO($dsn, $user, $pass, $options);
        $pdo->exec('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');
        return $pdo;
    }

    private static string $lastError = '';

    public static function isSchemaReady(?PDO $pdo = null): bool
    {
        try {
            $db = $pdo ?? self::get();
            $db->query('SELECT 1 FROM users LIMIT 1');
            self::$lastError = '';
            return true;
        } catch (\Throwable $e) {
            self::$lastError = $e->getMessage();
            return false;
        }
    }

    public static function lastError(): string
    {
        return self::$lastError;
    }
}
