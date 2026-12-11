<?php

declare(strict_types=1);

namespace Hesabam\Repositories;

use Hesabam\Database\Connection;
use Hesabam\Database\Dialect;
use Hesabam\Support\Security;
use PDO;

final class UserRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Connection::get();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, name, username, email, is_super_admin, must_change_password, default_currency, default_calendar, number_digits, created_at FROM users WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByLogin(string $login): ?array
    {
        $clean = strtolower(trim($login));
        if ($clean === '') {
            return null;
        }
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE username = :u OR LOWER(email) = :e LIMIT 1');
        $stmt->execute([':u' => $clean, ':e' => $clean]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByUsername(string $username): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, name, username, email FROM users WHERE username = :u LIMIT 1');
        $stmt->execute([':u' => strtolower(trim($username))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $clean = strtolower(trim($email));
        if ($clean === '') {
            return null;
        }
        $stmt = $this->pdo->prepare('SELECT id, name, username, email FROM users WHERE LOWER(email) = :e LIMIT 1');
        $stmt->execute([':e' => $clean]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function all(): array
    {
        return $this->pdo->query('SELECT id, name, username, email, is_super_admin, must_change_password, default_currency, default_calendar, number_digits, created_at FROM users ORDER BY id ASC')->fetchAll();
    }

    public function allWithStats(): array
    {
        return $this->pdo->query(
            'SELECT u.id, u.name, u.username, u.email, u.is_super_admin, u.must_change_password,
                    u.default_currency, u.default_calendar, u.number_digits, u.created_at,
                    (SELECT COUNT(*) FROM company_members cm WHERE cm.user_id = u.id) AS group_count
             FROM users u
             ORDER BY u.id ASC'
        )->fetchAll();
    }

    public function create(
        string $name,
        string $username,
        ?string $email,
        string $password,
        bool $isSuperAdmin = false,
        bool $mustChangePassword = false,
        ?string $defaultCurrency = null,
        ?string $defaultCalendar = null,
        ?string $numberDigits = null
    ): int {
        $sys = (new SettingsRepository($this->pdo))->allSystem();
        $cur = ($defaultCurrency !== null && trim($defaultCurrency) !== '') ? trim($defaultCurrency) : $sys['default_currency'];
        $cal = ($defaultCalendar === 'gregorian') ? 'gregorian' : ($defaultCalendar === 'jalali' ? 'jalali' : $sys['default_calendar']);
        $dig = ($numberDigits === 'latin') ? 'latin' : ($numberDigits === 'persian' ? 'persian' : $sys['number_digits']);

        $emailVal = ($email !== null && trim($email) !== '') ? strtolower(trim($email)) : null;
        return Dialect::insertAndGetId(
            $this->pdo,
            'INSERT INTO users (name, username, email, password_hash, is_super_admin, must_change_password, default_currency, default_calendar, number_digits)
             VALUES (:name, :username, :email, :hash, :admin, :must_change, :cur, :cal, :dig)',
            [
                ':name' => trim($name),
                ':username' => strtolower(trim($username)),
                ':email' => $emailVal,
                ':hash' => Security::hashPassword($password),
                ':admin' => $isSuperAdmin ? 1 : 0,
                ':must_change' => $mustChangePassword ? 1 : 0,
                ':cur' => $cur,
                ':cal' => $cal,
                ':dig' => $dig,
            ],
            'users_id_seq'
        );
    }

    public function generateUniqueUsername(string $prefix = 'u'): string
    {
        for ($i = 0; $i < 20; ++$i) {
            $candidate = $prefix . random_int(1000, 9999);
            if ($this->findByUsername($candidate) === null) {
                return $candidate;
            }
        }
        return $prefix . bin2hex(random_bytes(3));
    }

    /**
     * Create a user with an initial 4-digit numeric PIN and enforce changing it on first login.
     *
     * @return array{id:int, name:string, username:string, pin:string}
     */
    public function createWithPin(
        string $name,
        ?string $username = null,
        ?string $email = null,
        bool $isSuperAdmin = false
    ): array {
        $cleanName = trim($name);
        $cleanUsername = ($username !== null && trim($username) !== '')
            ? strtolower(trim($username))
            : $this->generateUniqueUsername();
        $pin = Security::generateFourDigitPin();
        $id = $this->create($cleanName, $cleanUsername, $email, $pin, $isSuperAdmin, true);

        return [
            'id' => $id,
            'name' => $cleanName,
            'username' => $cleanUsername,
            'pin' => $pin,
        ];
    }

    public function createQuickMember(string $name): int
    {
        return $this->createWithPin($name)['id'];
    }

    public function updateProfile(int $userId, string $name, string $username, ?string $email): void
    {
        $emailVal = ($email !== null && trim($email) !== '') ? strtolower(trim($email)) : null;
        $stmt = $this->pdo->prepare(
            'UPDATE users SET name = :name, username = :username, email = :email, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $stmt->execute([
            ':name' => trim($name),
            ':username' => strtolower(trim($username)),
            ':email' => $emailVal,
            ':id' => $userId,
        ]);
    }

    public function updatePassword(int $userId, string $newPassword, bool $clearMustChange = true): void
    {
        $sql = $clearMustChange
            ? 'UPDATE users SET password_hash = :hash, must_change_password = 0, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
            : 'UPDATE users SET password_hash = :hash, updated_at = CURRENT_TIMESTAMP WHERE id = :id';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':hash' => Security::hashPassword($newPassword),
            ':id' => $userId,
        ]);
    }

    public function completeFirstLogin(int $userId, string $name, string $username, ?string $email, string $newPassword): void
    {
        $emailVal = ($email !== null && trim($email) !== '') ? strtolower(trim($email)) : null;
        $stmt = $this->pdo->prepare(
            'UPDATE users SET name = :name, username = :username, email = :email, password_hash = :hash, must_change_password = 0, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $stmt->execute([
            ':name' => trim($name),
            ':username' => strtolower(trim($username)),
            ':email' => $emailVal,
            ':hash' => Security::hashPassword($newPassword),
            ':id' => $userId,
        ]);
    }

    public function updateAdminUser(int $userId, string $name, string $username, ?string $email, bool $isSuperAdmin): void
    {
        $emailVal = ($email !== null && trim($email) !== '') ? strtolower(trim($email)) : null;
        $stmt = $this->pdo->prepare(
            'UPDATE users SET name = :name, username = :username, email = :email, is_super_admin = :admin, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $stmt->execute([
            ':name' => trim($name),
            ':username' => strtolower(trim($username)),
            ':email' => $emailVal,
            ':admin' => $isSuperAdmin ? 1 : 0,
            ':id' => $userId,
        ]);
    }

    public function resetToFourDigitPin(int $userId): string
    {
        $pin = Security::generateFourDigitPin();
        $stmt = $this->pdo->prepare(
            'UPDATE users SET password_hash = :hash, must_change_password = 1, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $stmt->execute([
            ':hash' => Security::hashPassword($pin),
            ':id' => $userId,
        ]);
        return $pin;
    }

    public function updatePreferences(int $userId, string $currency, string $calendar, string $numberDigits): void
    {
        $cur = trim($currency) !== '' ? mb_substr(trim($currency), 0, 30) : 'تومان';
        $cal = $calendar === 'gregorian' ? 'gregorian' : 'jalali';
        $dig = $numberDigits === 'latin' ? 'latin' : 'persian';

        $stmt = $this->pdo->prepare(
            'UPDATE users SET default_currency = :cur, default_calendar = :cal, number_digits = :dig, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $stmt->execute([
            ':cur' => $cur,
            ':cal' => $cal,
            ':dig' => $dig,
            ':id' => $userId,
        ]);
    }

    public function delete(int $userId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM users WHERE id = :id');
        $stmt->execute([':id' => $userId]);
    }
}
