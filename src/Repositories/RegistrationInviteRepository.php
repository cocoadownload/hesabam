<?php

declare(strict_types=1);

namespace Hesabam\Repositories;

use Hesabam\Database\Connection;
use Hesabam\Database\Dialect;
use PDO;

final class RegistrationInviteRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Connection::get();
    }

    public function all(): array
    {
        return $this->pdo->query(
            'SELECT ri.*,
                    u.name AS used_user_name,
                    u.username AS used_username,
                    c.name AS creator_name
             FROM registration_invites ri
             LEFT JOIN users u ON u.id = ri.used_by_user_id
             LEFT JOIN users c ON c.id = ri.created_by
             ORDER BY ri.used_at IS NOT NULL ASC, ri.id DESC'
        )->fetchAll();
    }

    /**
     * Add an allowed email or username for pre-authorized registration.
     */
    public function add(string $identifier, ?string $note, ?int $createdBy): bool
    {
        $clean = strtolower(trim($identifier));
        if ($clean === '') {
            return false;
        }
        $cleanNote = ($note !== null && trim($note) !== '') ? trim($note) : null;

        $stmt = $this->pdo->prepare('SELECT id, used_at FROM registration_invites WHERE identifier = :idn LIMIT 1');
        $stmt->execute([':idn' => $clean]);
        $existing = $stmt->fetch();
        if ($existing) {
            if ($existing['used_at'] === null && $cleanNote !== null) {
                $upd = $this->pdo->prepare('UPDATE registration_invites SET note = :note WHERE id = :id');
                $upd->execute([':note' => $cleanNote, ':id' => (int) $existing['id']]);
            }
            return false;
        }

        Dialect::insertAndGetId(
            $this->pdo,
            'INSERT INTO registration_invites (identifier, note, created_by) VALUES (:idn, :note, :uid)',
            [
                ':idn' => $clean,
                ':note' => $cleanNote,
                ':uid' => $createdBy,
            ],
            'registration_invites_id_seq'
        );
        return true;
    }

    public function findActiveMatch(string $username, string $email): ?array
    {
        $u = strtolower(trim($username));
        $e = strtolower(trim($email));
        if ($u === '' && $e === '') {
            return null;
        }

        $stmt = $this->pdo->prepare(
            'SELECT * FROM registration_invites
             WHERE used_at IS NULL
               AND (identifier = :u OR (:e <> \'\' AND identifier = :e2))
             ORDER BY id ASC
             LIMIT 1'
        );
        $stmt->execute([':u' => $u, ':e' => $e, ':e2' => $e]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function markUsed(int $inviteId, int $userId): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE registration_invites SET used_by_user_id = :uid, used_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $stmt->execute([':uid' => $userId, ':id' => $inviteId]);
    }

    public function delete(int $inviteId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM registration_invites WHERE id = :id');
        $stmt->execute([':id' => $inviteId]);
    }
}
