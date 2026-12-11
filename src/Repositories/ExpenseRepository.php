<?php

declare(strict_types=1);

namespace Hesabam\Repositories;

use Hesabam\Database\Connection;
use Hesabam\Database\Dialect;
use Hesabam\Domain\SettlementCalculator;
use PDO;

final class ExpenseRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Connection::get();
    }

    public function listByCompany(int $companyId, ?string $fromDate = null, ?string $toDate = null): array
    {
        $sql = 'SELECT e.*, u.name AS creator_name
                FROM company_expenses e
                LEFT JOIN users u ON u.id = e.created_by
                WHERE e.company_id = :cid';
        $params = [':cid' => $companyId];

        if ($fromDate !== null && $fromDate !== '') {
            $sql .= ' AND e.expense_date >= :from_date';
            $params[':from_date'] = $fromDate;
        }
        if ($toDate !== null && $toDate !== '') {
            $sql .= ' AND e.expense_date <= :to_date';
            $params[':to_date'] = $toDate;
        }
        $sql .= ' ORDER BY e.expense_date DESC, e.id DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $expenses = $stmt->fetchAll();

        if ($expenses === []) {
            return [];
        }

        $ids = array_map(static fn(array $r): int => (int) $r['id'], $expenses);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $pStmt = $this->pdo->prepare(
            "SELECT p.*, u.name AS user_name
             FROM company_expense_payments p
             LEFT JOIN users u ON u.id = p.user_id
             WHERE p.expense_id IN ({$placeholders})
             ORDER BY p.id ASC"
        );
        $pStmt->execute($ids);
        $paymentsByExpense = [];
        foreach ($pStmt->fetchAll() as $row) {
            $paymentsByExpense[(int) $row['expense_id']][] = [
                'payer_type' => (string) $row['payer_type'],
                'user_id' => $row['user_id'] !== null ? (int) $row['user_id'] : null,
                'user_name' => $row['payer_type'] === 'shared_fund' ? 'حساب مشترک' : (string) ($row['user_name'] ?? 'نامشخص'),
                'amount' => (int) $row['amount'],
            ];
        }

        $sStmt = $this->pdo->prepare(
            "SELECT s.*, u.name AS user_name
             FROM company_expense_shares s
             INNER JOIN users u ON u.id = s.user_id
             WHERE s.expense_id IN ({$placeholders})
             ORDER BY s.id ASC"
        );
        $sStmt->execute($ids);
        $sharesByExpense = [];
        foreach ($sStmt->fetchAll() as $row) {
            $sharesByExpense[(int) $row['expense_id']][] = [
                'user_id' => (int) $row['user_id'],
                'user_name' => (string) $row['user_name'],
                'share_amount' => (int) $row['share_amount'],
            ];
        }

        foreach ($expenses as &$e) {
            $eid = (int) $e['id'];
            $e['id'] = $eid;
            $e['company_id'] = (int) $e['company_id'];
            $e['total_amount'] = (int) $e['total_amount'];
            $e['payments'] = $paymentsByExpense[$eid] ?? [];
            $e['shares'] = $sharesByExpense[$eid] ?? [];
        }
        unset($e);

        return $expenses;
    }

    public function find(int $expenseId, int $companyId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM company_expenses WHERE id = :id AND company_id = :cid');
        $stmt->execute([':id' => $expenseId, ':cid' => $companyId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $pStmt = $this->pdo->prepare('SELECT * FROM company_expense_payments WHERE expense_id = :eid ORDER BY id ASC');
        $pStmt->execute([':eid' => $expenseId]);
        $row['payments'] = $pStmt->fetchAll();

        $sStmt = $this->pdo->prepare('SELECT * FROM company_expense_shares WHERE expense_id = :eid ORDER BY id ASC');
        $sStmt->execute([':eid' => $expenseId]);
        $row['shares'] = $sStmt->fetchAll();

        return $row;
    }

    /**
     * @param array<int, array{payer_type:string, user_id:?int, amount:int}> $payments
     * @param array<int, int> $participantUserIds
     */
    public function create(
        int $companyId,
        string $title,
        string $category,
        int $totalAmount,
        string $expenseDate,
        ?string $notes,
        int $createdBy,
        array $payments,
        array $participantUserIds
    ): int {
        $shares = SettlementCalculator::splitEqually($totalAmount, $participantUserIds);

        $this->pdo->beginTransaction();
        try {
            $expenseId = Dialect::insertAndGetId(
                $this->pdo,
                'INSERT INTO company_expenses (company_id, title, category, total_amount, expense_date, notes, created_by)
                 VALUES (:cid, :title, :cat, :total, :date, :notes, :uid)',
                [
                    ':cid' => $companyId,
                    ':title' => trim($title),
                    ':cat' => trim($category) ?: 'عمومی',
                    ':total' => $totalAmount,
                    ':date' => $expenseDate,
                    ':notes' => $notes !== null ? trim($notes) : null,
                    ':uid' => $createdBy,
                ],
                'company_expenses_id_seq'
            );

            $pStmt = $this->pdo->prepare(
                'INSERT INTO company_expense_payments (expense_id, payer_type, user_id, amount)
                 VALUES (:eid, :ptype, :uid, :amt)'
            );
            foreach ($payments as $p) {
                $pStmt->execute([
                    ':eid' => $expenseId,
                    ':ptype' => $p['payer_type'],
                    ':uid' => $p['payer_type'] === 'shared_fund' ? null : $p['user_id'],
                    ':amt' => $p['amount'],
                ]);
            }

            $sStmt = $this->pdo->prepare(
                'INSERT INTO company_expense_shares (expense_id, user_id, share_amount)
                 VALUES (:eid, :uid, :amt)'
            );
            foreach ($shares as $uid => $shareAmount) {
                $sStmt->execute([
                    ':eid' => $expenseId,
                    ':uid' => $uid,
                    ':amt' => $shareAmount,
                ]);
            }

            $this->pdo->commit();
            return $expenseId;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function delete(int $expenseId, int $companyId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM company_expenses WHERE id = :id AND company_id = :cid');
        $stmt->execute([':id' => $expenseId, ':cid' => $companyId]);
    }
}
