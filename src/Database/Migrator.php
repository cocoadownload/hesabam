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

    /**
     * Inspect whether the target database already contains Hesabam tables/data.
     *
     * @return array{has_data:bool,has_users:bool,tables:array<int,string>,user_count:int,company_count:int}
     */
    public static function inspectDatabase(PDO $pdo, ?string $driver = null): array
    {
        $driver = Connection::normalizeDriver($driver ?? (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME));
        $knownTables = [
            'migrations',
            'users',
            'api_tokens',
            'companies',
            'company_members',
            'company_expenses',
            'company_expense_payments',
            'company_expense_shares',
            'company_deposits',
            'personal_expenses',
            'system_settings',
            'registration_invites',
            'company_tags',
        ];
        $placeholders = implode(', ', array_fill(0, count($knownTables), '?'));

        if ($driver === 'pgsql') {
            $sql = "SELECT table_name FROM information_schema.tables WHERE table_schema = current_schema() AND table_name IN ({$placeholders})";
        } else {
            $sql = "SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ({$placeholders})";
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($knownTables);
        $tables = array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []);

        $hasUsers = in_array('users', $tables, true);
        $userCount = 0;
        $companyCount = 0;

        if ($hasUsers) {
            try {
                $userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
            } catch (\Throwable) {
                $userCount = 0;
            }
        }
        if (in_array('companies', $tables, true)) {
            try {
                $companyCount = (int) $pdo->query('SELECT COUNT(*) FROM companies')->fetchColumn();
            } catch (\Throwable) {
                $companyCount = 0;
            }
        }

        return [
            'has_data' => count($tables) > 0,
            'has_users' => $hasUsers,
            'tables' => $tables,
            'user_count' => $userCount,
            'company_count' => $companyCount,
        ];
    }

    /**
     * Drop all Hesabam tables in foreign-key-safe order for a clean reinstall.
     */
    public static function dropAllTables(PDO $pdo, ?string $driver = null): void
    {
        $driver = Connection::normalizeDriver($driver ?? (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME));
        $tables = [
            'company_tags',
            'registration_invites',
            'system_settings',
            'personal_expenses',
            'company_deposits',
            'company_expense_shares',
            'company_expense_payments',
            'company_expenses',
            'company_members',
            'companies',
            'api_tokens',
            'users',
            'migrations',
        ];

        if ($driver === 'pgsql') {
            foreach ($tables as $table) {
                $pdo->exec("DROP TABLE IF EXISTS \"{$table}\" CASCADE");
            }
            return;
        }

        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        try {
            foreach ($tables as $table) {
                $pdo->exec("DROP TABLE IF EXISTS `{$table}`");
            }
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        }
    }
}
