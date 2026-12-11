<?php

declare(strict_types=1);

namespace Hesabam\Repositories;

use Hesabam\Database\Connection;
use Hesabam\Database\Dialect;
use Hesabam\Support\Security;
use PDO;

final class TokenRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Connection::get();
    }

    public function issue(int $userId, string $deviceName = 'mobile-app'): string
    {
        $generated = Security::generateApiToken();
        Dialect::insertAndGetId(
            $this->pdo,
            'INSERT INTO api_tokens (user_id, name, token_hash) VALUES (:uid, :name, :hash)',
            [
                ':uid' => $userId,
                ':name' => trim($deviceName) ?: 'mobile-app',
                ':hash' => $generated['hash'],
            ],
            'api_tokens_id_seq'
        );
        return $generated['plain'];
    }

    public function findUserByPlainToken(string $plainToken): ?array
    {
        $hash = Security::hashApiToken($plainToken);
        $stmt = $this->pdo->prepare(
            'SELECT u.id, u.name, u.username, u.email, u.is_super_admin, u.must_change_password,
                    u.default_currency, u.default_calendar, u.number_digits, t.id AS token_id
             FROM api_tokens t
             INNER JOIN users u ON u.id = t.user_id
             WHERE t.token_hash = :hash
               AND (t.expires_at IS NULL OR t.expires_at > CURRENT_TIMESTAMP)
             LIMIT 1'
        );
        $stmt->execute([':hash' => $hash]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $upd = $this->pdo->prepare('UPDATE api_tokens SET last_used_at = CURRENT_TIMESTAMP WHERE id = :id');
        $upd->execute([':id' => (int) $row['token_id']]);
        return $row;
    }

    public function revoke(string $plainToken): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM api_tokens WHERE token_hash = :hash');
        $stmt->execute([':hash' => Security::hashApiToken($plainToken)]);
    }
}
