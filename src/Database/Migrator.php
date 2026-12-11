<?php

declare(strict_types=1);

namespace Hesabam\Database;

use Hesabam\Support\Env;
use PDO;

final class Migrator
{
    /**
     * Run pending migrations for the given PDO driver.
     *
     * @return array<int, string> List of applied migration filenames
     */
    public static function migrate(PDO $pdo, ?string $driver = null): array
    {
        $driver = Connection::normalizeDriver($driver ?? (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME));
        $dir = Env::rootPath() . '/database/migrations/' . $driver;
        if (!is_dir($dir)) {
            throw new \RuntimeException("Migration directory not found: {$dir}");
        }

        $files = glob($dir . '/*.sql');
        if ($files === false) {
            return [];
        }
        sort($files);

        $applied = self::appliedMigrations($pdo);
        $newlyApplied = [];

        foreach ($files as $file) {
            $name = basename($file);
            if (in_array($name, $applied, true)) {
                continue;
            }
            $sql = file_get_contents($file);
            if ($sql === false) {
                throw new \RuntimeException("Unable to read migration: {$file}");
            }

            $statements = self::splitStatements($sql);
            foreach ($statements as $statement) {
                $pdo->exec($statement);
            }

            $stmt = $pdo->prepare('INSERT INTO migrations (migration) VALUES (:migration)');
            $stmt->execute([':migration' => $name]);
            $newlyApplied[] = $name;
        }

        return $newlyApplied;
    }

    /**
     * @return array<int, string>
     */
    private static function appliedMigrations(PDO $pdo): array
    {
        try {
            $rows = $pdo->query('SELECT migration FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
            return array_map('strval', $rows ?: []);
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array<int, string>
     */
    public static function splitStatements(string $sql): array
    {
        $lines = preg_split('/\r\n|\n|\r/', $sql) ?: [];
        $filtered = [];
        foreach ($lines as $line) {
            $trimmed = ltrim($line);
            if (str_starts_with($trimmed, '--')) {
                continue;
            }
            $filtered[] = $line;
        }
        $clean = implode("\n", $filtered);
        $parts = explode(';', $clean);
        $statements = [];
        foreach ($parts as $part) {
            $stmt = trim($part);
            if ($stmt !== '') {
                $statements[] = $stmt;
            }
        }
        return $statements;
    }
}
