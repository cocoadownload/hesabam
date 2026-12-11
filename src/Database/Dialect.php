<?php

declare(strict_types=1);

namespace Hesabam\Database;

use PDO;

final class Dialect
{
    public static function isPgsql(?PDO $pdo = null): bool
    {
        if ($pdo !== null) {
            return $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql';
        }
        return Connection::driver() === 'pgsql';
    }

    public static function insertAndGetId(PDO $pdo, string $sql, array $params = [], ?string $sequence = null): int
    {
        if (self::isPgsql($pdo) && !stripos($sql, 'RETURNING')) {
            $sql = rtrim($sql, " \t\n\r;") . ' RETURNING id';
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return (int) $stmt->fetchColumn();
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        if ($sequence !== null && self::isPgsql($pdo)) {
            return (int) $pdo->lastInsertId($sequence);
        }
        return (int) $pdo->lastInsertId();
    }
}
