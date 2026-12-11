<?php

declare(strict_types=1);

namespace Hesabam\Repositories;

use Hesabam\Database\Connection;
use Hesabam\Database\Dialect;
use PDO;

final class PersonalExpenseRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Connection::get();
    }

    public function listForUser(
        int $userId,
        ?string $fromDate = null,
        ?string $toDate = null,
        ?string $search = null,
        ?string $category = null
    ): array {
        $sql = 'SELECT * FROM personal_expenses WHERE user_id = :uid';
        $params = [':uid' => $userId];

        if ($fromDate !== null && $fromDate !== '') {
            $sql .= ' AND expense_date >= :from_date';
            $params[':from_date'] = $fromDate;
        }
        if ($toDate !== null && $toDate !== '') {
            $sql .= ' AND expense_date <= :to_date';
            $params[':to_date'] = $toDate;
        }
        if ($category !== null && $category !== '') {
            $sql .= ' AND category = :cat';
            $params[':cat'] = $category;
        }
        if ($search !== null && trim($search) !== '') {
            $sql .= ' AND (LOWER(title) LIKE :q1 OR LOWER(COALESCE(notes, \'\')) LIKE :q2)';
            $term = '%' . mb_strtolower(trim($search), 'UTF-8') . '%';
            $params[':q1'] = $term;
            $params[':q2'] = $term;
        }

        $sql .= ' ORDER BY expense_date DESC, id DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$r) {
            $r['id'] = (int) $r['id'];
            $r['user_id'] = (int) $r['user_id'];
            $r['amount'] = (int) $r['amount'];
        }
        unset($r);

        return $rows;
    }

    public function sumRange(int $userId, string $fromDate, string $toDate): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COALESCE(SUM(amount), 0) FROM personal_expenses
             WHERE user_id = :uid AND expense_date >= :from_d AND expense_date <= :to_d'
        );
        $stmt->execute([
            ':uid' => $userId,
            ':from_d' => $fromDate,
            ':to_d' => $toDate,
        ]);
        return (int) $stmt->fetchColumn();
    }

    public function categoryBreakdown(int $userId, string $fromDate, string $toDate): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT category, SUM(amount) AS total, COUNT(*) AS item_count
             FROM personal_expenses
             WHERE user_id = :uid AND expense_date >= :from_d AND expense_date <= :to_d
             GROUP BY category
             ORDER BY total DESC'
        );
        $stmt->execute([
            ':uid' => $userId,
            ':from_d' => $fromDate,
            ':to_d' => $toDate,
        ]);
        return $stmt->fetchAll();
    }

    public function create(int $userId, string $title, string $category, int $amount, string $expenseDate, ?string $notes): int
    {
        return Dialect::insertAndGetId(
            $this->pdo,
            'INSERT INTO personal_expenses (user_id, title, category, amount, expense_date, notes)
             VALUES (:uid, :title, :cat, :amt, :date, :notes)',
            [
                ':uid' => $userId,
                ':title' => trim($title),
                ':cat' => trim($category) ?: 'روزمره',
                ':amt' => $amount,
                ':date' => $expenseDate,
                ':notes' => $notes !== null ? trim($notes) : null,
            ],
            'personal_expenses_id_seq'
        );
    }

    public function delete(int $id, int $userId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM personal_expenses WHERE id = :id AND user_id = :uid');
        $stmt->execute([':id' => $id, ':uid' => $userId]);
    }
}
