<?php

declare(strict_types=1);

namespace Hesabam\Repositories;

use Hesabam\Database\Connection;
use Hesabam\Database\Dialect;
use PDO;

final class DepositRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Connection::get();
    }

    public function listByCompany(int $companyId, ?string $fromDate = null, ?string $toDate = null): array
    {
        $sql = 'SELECT d.*, fu.name AS from_user_name, tu.name AS to_user_name
                FROM company_deposits d
                INNER JOIN users fu ON fu.id = d.from_user_id
                LEFT JOIN users tu ON tu.id = d.to_user_id
                WHERE d.company_id = :cid';
        $params = [':cid' => $companyId];

        if ($fromDate !== null && $fromDate !== '') {
            $sql .= ' AND d.deposit_date >= :from_date';
            $params[':from_date'] = $fromDate;
        }
        if ($toDate !== null && $toDate !== '') {
            $sql .= ' AND d.deposit_date <= :to_date';
            $params[':to_date'] = $toDate;
        }
        $sql .= ' ORDER BY d.deposit_date DESC, d.id DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$r) {
            $r['id'] = (int) $r['id'];
            $r['company_id'] = (int) $r['company_id'];
            $r['from_user_id'] = (int) $r['from_user_id'];
            $r['to_user_id'] = $r['to_user_id'] !== null ? (int) $r['to_user_id'] : null;
            $r['amount'] = (int) $r['amount'];
        }
        unset($r);
        return $rows;
    }

    public function find(int $depositId, int $companyId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM company_deposits WHERE id = :id AND company_id = :cid');
        $stmt->execute([':id' => $depositId, ':cid' => $companyId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(
        int $companyId,
        int $fromUserId,
        string $targetType,
        ?int $toUserId,
        int $amount,
        string $depositDate,
        string $title,
        ?string $notes,
        int $createdBy
    ): int {
        return Dialect::insertAndGetId(
            $this->pdo,
            'INSERT INTO company_deposits (company_id, from_user_id, target_type, to_user_id, amount, deposit_date, title, notes, created_by)
             VALUES (:cid, :from_uid, :ttype, :to_uid, :amt, :date, :title, :notes, :cby)',
            [
                ':cid' => $companyId,
                ':from_uid' => $fromUserId,
                ':ttype' => $targetType === 'person' ? 'person' : 'shared_fund',
                ':to_uid' => $targetType === 'person' ? $toUserId : null,
                ':amt' => $amount,
                ':date' => $depositDate,
                ':title' => trim($title) ?: 'واریزی',
                ':notes' => $notes !== null ? trim($notes) : null,
                ':cby' => $createdBy,
            ],
            'company_deposits_id_seq'
        );
    }

    public function delete(int $depositId, int $companyId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM company_deposits WHERE id = :id AND company_id = :cid');
        $stmt->execute([':id' => $depositId, ':cid' => $companyId]);
    }
}
