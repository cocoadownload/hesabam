<?php

declare(strict_types=1);

namespace Hesabam\Repositories;

use Hesabam\Database\Connection;
use Hesabam\Database\Dialect;
use PDO;

final class CompanyRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Connection::get();
    }

    /**
     * @param array<int, string> $selectedTags
     * @return array<int, string>
     */
    public static function normalizeTags(array $selectedTags, string $customTagsRaw = ''): array
    {
        $customParts = trim($customTagsRaw) !== ''
            ? (preg_split('/[\r\n,،;]+/u', $customTagsRaw) ?: [])
            : [];

        $merged = array_merge($selectedTags, $customParts);
        $result = [];
        $seen = [];
        foreach ($merged as $t) {
            $clean = trim((string) $t);
            if ($clean === '') {
                continue;
            }
            $clean = mb_substr($clean, 0, 60);
            $key = mb_strtolower($clean, 'UTF-8');
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $result[] = $clean;
            }
        }
        return $result;
    }

    public function forUser(int $userId, bool $isSuperAdmin = false, ?string $tagFilter = null): array
    {
        $tag = $tagFilter !== null ? trim($tagFilter) : '';
        $hasTag = $tag !== '';

        if ($isSuperAdmin) {
            $sql = 'SELECT c.*, COALESCE(cm.role, \'admin\') AS member_role,
                    (SELECT COUNT(*) FROM company_members cm2 WHERE cm2.company_id = c.id) AS member_count
                    FROM companies c
                    LEFT JOIN company_members cm ON cm.company_id = c.id AND cm.user_id = :uid';
            $params = [':uid' => $userId];
            if ($hasTag) {
                $sql .= ' WHERE EXISTS (SELECT 1 FROM company_tags ct WHERE ct.company_id = c.id AND ct.tag_name = :tag)';
                $params[':tag'] = $tag;
            }
            $sql .= ' ORDER BY c.id ASC';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $this->attachTags($stmt->fetchAll());
        }

        $sql = 'SELECT c.*, cm.role AS member_role,
                (SELECT COUNT(*) FROM company_members cm2 WHERE cm2.company_id = c.id) AS member_count
                FROM companies c
                INNER JOIN company_members cm ON cm.company_id = c.id
                WHERE cm.user_id = :uid';
        $params = [':uid' => $userId];
        if ($hasTag) {
            $sql .= ' AND EXISTS (SELECT 1 FROM company_tags ct WHERE ct.company_id = c.id AND ct.tag_name = :tag)';
            $params[':tag'] = $tag;
        }
        $sql .= ' ORDER BY c.id ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $this->attachTags($stmt->fetchAll());
    }

    /**
     * Return distinct tags and how many accessible groups use each tag.
     *
     * @return array<int, array{tag_name:string, group_count:int}>
     */
    public function allTagsForUser(int $userId, bool $isSuperAdmin = false): array
    {
        if ($isSuperAdmin) {
            $rows = $this->pdo->query(
                'SELECT ct.tag_name, COUNT(*) AS group_count
                 FROM company_tags ct
                 GROUP BY ct.tag_name
                 ORDER BY group_count DESC, ct.tag_name ASC'
            )->fetchAll();
            return array_map(static fn(array $r): array => [
                'tag_name' => (string) $r['tag_name'],
                'group_count' => (int) $r['group_count'],
            ], $rows);
        }

        $stmt = $this->pdo->prepare(
            'SELECT ct.tag_name, COUNT(*) AS group_count
             FROM company_tags ct
             INNER JOIN company_members cm ON cm.company_id = ct.company_id
             WHERE cm.user_id = :uid
             GROUP BY ct.tag_name
             ORDER BY group_count DESC, ct.tag_name ASC'
        );
        $stmt->execute([':uid' => $userId]);
        $rows = $stmt->fetchAll();
        return array_map(static fn(array $r): array => [
            'tag_name' => (string) $r['tag_name'],
            'group_count' => (int) $r['group_count'],
        ], $rows);
    }

    public function findForUser(int $companyId, int $userId, bool $isSuperAdmin = false): ?array
    {
        if ($isSuperAdmin) {
            $stmt = $this->pdo->prepare(
                'SELECT c.*, COALESCE(cm.role, \'admin\') AS member_role
                 FROM companies c
                 LEFT JOIN company_members cm ON cm.company_id = c.id AND cm.user_id = :uid
                 WHERE c.id = :cid'
            );
            $stmt->execute([':cid' => $companyId, ':uid' => $userId]);
            $row = $stmt->fetch();
            if (!$row) {
                return null;
            }
            return $this->attachTags([$row])[0];
        }

        $stmt = $this->pdo->prepare(
            'SELECT c.*, cm.role AS member_role
             FROM companies c
             INNER JOIN company_members cm ON cm.company_id = c.id
             WHERE c.id = :cid AND cm.user_id = :uid'
        );
        $stmt->execute([':cid' => $companyId, ':uid' => $userId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        return $this->attachTags([$row])[0];
    }

    /**
     * @param array<int, int> $initialMemberIds
     * @param array<int, string> $tags
     */
    public function create(
        string $name,
        string $groupType,
        ?string $description,
        string $currency,
        string $calendar,
        int $createdBy,
        array $initialMemberIds = [],
        array $tags = []
    ): int {
        $cleanTags = $tags !== []
            ? self::normalizeTags($tags)
            : self::normalizeTags($groupType !== '' ? [$groupType] : []);
        $primaryType = $cleanTags[0] ?? ($groupType !== '' ? trim($groupType) : 'گروه');

        $this->pdo->beginTransaction();
        try {
            $companyId = Dialect::insertAndGetId(
                $this->pdo,
                'INSERT INTO companies (name, group_type, description, currency, calendar, created_by) VALUES (:name, :gtype, :desc, :cur, :cal, :uid)',
                [
                    ':name' => trim($name),
                    ':gtype' => $primaryType,
                    ':desc' => $description !== null ? trim($description) : null,
                    ':cur' => $currency ?: 'تومان',
                    ':cal' => $calendar ?: 'jalali',
                    ':uid' => $createdBy,
                ],
                'companies_id_seq'
            );

            $stmt = $this->pdo->prepare('INSERT INTO company_members (company_id, user_id, role) VALUES (:cid, :uid, :role)');
            $stmt->execute([
                ':cid' => $companyId,
                ':uid' => $createdBy,
                ':role' => 'admin',
            ]);

            $seen = [$createdBy => true];
            foreach ($initialMemberIds as $mid) {
                $uid = (int) $mid;
                if ($uid <= 0 || isset($seen[$uid])) {
                    continue;
                }
                $seen[$uid] = true;
                $stmt->execute([
                    ':cid' => $companyId,
                    ':uid' => $uid,
                    ':role' => 'member',
                ]);
            }

            $this->syncTags($companyId, $cleanTags);

            $this->pdo->commit();
            return $companyId;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @param array<int, string> $tags
     */
    public function updateSettings(
        int $companyId,
        string $name,
        string $groupType,
        ?string $description,
        string $currency,
        string $calendar,
        ?array $tags = null
    ): void {
        $cleanTags = $tags !== null
            ? self::normalizeTags($tags)
            : self::normalizeTags($groupType !== '' ? [$groupType] : []);
        $primaryType = $cleanTags[0] ?? ($groupType !== '' ? trim($groupType) : 'گروه');

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'UPDATE companies SET name = :name, group_type = :gtype, description = :desc, currency = :cur, calendar = :cal WHERE id = :id'
            );
            $stmt->execute([
                ':name' => trim($name),
                ':gtype' => $primaryType,
                ':desc' => $description !== null ? trim($description) : null,
                ':cur' => $currency ?: 'تومان',
                ':cal' => $calendar ?: 'jalali',
                ':id' => $companyId,
            ]);

            $this->syncTags($companyId, $cleanTags);
            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @param array<int, array<string, mixed>> $companies
     * @return array<int, array<string, mixed>>
     */
    private function attachTags(array $companies): array
    {
        if ($companies === []) {
            return [];
        }
        $ids = array_map(static fn(array $c): int => (int) $c['id'], $companies);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->pdo->prepare("SELECT company_id, tag_name FROM company_tags WHERE company_id IN ({$placeholders}) ORDER BY id ASC");
        $stmt->execute($ids);
        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int) $row['company_id']][] = (string) $row['tag_name'];
        }

        foreach ($companies as &$company) {
            $cid = (int) $company['id'];
            $tags = $map[$cid] ?? [];
            if ($tags === [] && !empty($company['group_type']) && $company['group_type'] !== 'گروه') {
                $tags = [(string) $company['group_type']];
            }
            $company['tags'] = $tags;
        }
        return $companies;
    }

    /**
     * @param array<int, string> $tags
     */
    private function syncTags(int $companyId, array $tags): void
    {
        $del = $this->pdo->prepare('DELETE FROM company_tags WHERE company_id = :cid');
        $del->execute([':cid' => $companyId]);

        if ($tags === []) {
            return;
        }
        $ins = $this->pdo->prepare('INSERT INTO company_tags (company_id, tag_name) VALUES (:cid, :tag)');
        foreach ($tags as $tag) {
            $ins->execute([':cid' => $companyId, ':tag' => $tag]);
        }
    }

    public function delete(int $companyId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM companies WHERE id = :id');
        $stmt->execute([':id' => $companyId]);
    }

    public function members(int $companyId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT u.id, u.name, u.username, u.email, u.must_change_password, cm.role, cm.joined_at
             FROM company_members cm
             INNER JOIN users u ON u.id = cm.user_id
             WHERE cm.company_id = :cid
             ORDER BY cm.role ASC, u.id ASC'
        );
        $stmt->execute([':cid' => $companyId]);
        return $stmt->fetchAll();
    }

    public function addOrUpdateMember(int $companyId, int $userId, string $role = 'member'): void
    {
        $role = $role === 'admin' ? 'admin' : 'member';
        $stmt = $this->pdo->prepare('SELECT id FROM company_members WHERE company_id = :cid AND user_id = :uid');
        $stmt->execute([':cid' => $companyId, ':uid' => $userId]);
        $existing = $stmt->fetchColumn();

        if ($existing) {
            $upd = $this->pdo->prepare('UPDATE company_members SET role = :role WHERE id = :id');
            $upd->execute([':role' => $role, ':id' => (int) $existing]);
            return;
        }

        $ins = $this->pdo->prepare('INSERT INTO company_members (company_id, user_id, role) VALUES (:cid, :uid, :role)');
        $ins->execute([':cid' => $companyId, ':uid' => $userId, ':role' => $role]);
    }

    public function removeMember(int $companyId, int $userId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM company_members WHERE company_id = :cid AND user_id = :uid');
        $stmt->execute([':cid' => $companyId, ':uid' => $userId]);
    }

    public function isMember(int $companyId, int $userId): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM company_members WHERE company_id = :cid AND user_id = :uid');
        $stmt->execute([':cid' => $companyId, ':uid' => $userId]);
        return (bool) $stmt->fetchColumn();
    }
}
