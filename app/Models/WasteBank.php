<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Bank sampah tujuan pengajuan setoran (Tahap 4).
 */
final class WasteBank
{
    private const SELECT_WITH_COUNTS = 'SELECT b.id, b.name, b.slug, b.owner_user_id, b.address, b.city, b.phone, b.operating_hours,
               b.description, b.is_active, b.is_demo, b.created_at, b.updated_at,
               owner.name AS owner_name, owner.email AS owner_email,
               (SELECT COUNT(*)
                FROM waste_bank_categories bc
                JOIN waste_categories c ON c.id = bc.category_id
                WHERE bc.bank_id = b.id AND bc.is_active = 1 AND c.is_active = 1) AS accepted_category_count,
               (SELECT COUNT(*) FROM waste_submissions s WHERE s.bank_id = b.id) AS submission_count
        FROM waste_banks b
        LEFT JOIN users owner ON owner.id = b.owner_user_id';

    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare(self::SELECT_WITH_COUNTS . ' WHERE b.id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findBySlug(string $slug): ?array
    {
        $stmt = Database::connection()->prepare(self::SELECT_WITH_COUNTS . ' WHERE b.slug = ? LIMIT 1');
        $stmt->execute([$slug]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findByOwner(int $ownerUserId): ?array
    {
        $stmt = Database::connection()->prepare(self::SELECT_WITH_COUNTS . ' WHERE b.owner_user_id = ? LIMIT 1');
        $stmt->execute([$ownerUserId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Bank sampah aktif untuk pilihan pengajuan (siswa/masyarakat).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function allActive(): array
    {
        $stmt = Database::connection()->query(
            self::SELECT_WITH_COUNTS . ' WHERE b.is_active = 1 ORDER BY b.name ASC, b.id ASC'
        );
        return $stmt === false ? [] : $stmt->fetchAll();
    }

    /**
     * Semua bank sampah (aktif dan nonaktif) untuk pilihan filter Admin.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function allForFilter(): array
    {
        $stmt = Database::connection()->query(
            'SELECT id, name, is_active FROM waste_banks ORDER BY name ASC, id ASC'
        );
        return $stmt === false ? [] : $stmt->fetchAll();
    }

    /**
     * Daftar bank sampah berhalaman untuk Admin (pencarian + filter status).
     *
     * @param array{q?: string, status?: string} $filters
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int, total_pages: int}
     */
    public static function paginate(array $filters, int $page = 1, int $perPage = 15): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));

        $where = [];
        $params = [];

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $where[] = '(b.name LIKE ? OR b.city LIKE ? OR b.address LIKE ? OR b.description LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like);
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status === 'active') {
            $where[] = 'b.is_active = 1';
        } elseif ($status === 'inactive') {
            $where[] = 'b.is_active = 0';
        }

        $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $pdo = Database::connection();

        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM waste_banks b' . $whereSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $stmt = $pdo->prepare(
            self::SELECT_WITH_COUNTS . $whereSql . ' ORDER BY b.name ASC, b.id ASC LIMIT ? OFFSET ?'
        );
        $idx = 1;
        foreach ($params as $value) {
            $stmt->bindValue($idx++, $value);
        }
        $stmt->bindValue($idx++, $perPage, PDO::PARAM_INT);
        $stmt->bindValue($idx, $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * @param array{name: string, slug: string, address: string, city: ?string, phone: ?string, operating_hours: ?string, description: ?string, is_active: int, owner_user_id?: ?int} $data
     */
    public static function create(array $data): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO waste_banks (name, slug, owner_user_id, address, city, phone, operating_hours, description, is_active, is_demo)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0)'
        );
        $stmt->execute([
            $data['name'],
            $data['slug'],
            $data['owner_user_id'] ?? null,
            $data['address'],
            $data['city'],
            $data['phone'],
            $data['operating_hours'],
            $data['description'],
            $data['is_active'],
        ]);

        return (int) $pdo->lastInsertId();
    }

    /**
     * @param array{name: string, slug: string, address: string, city: ?string, phone: ?string, operating_hours: ?string, description: ?string, is_active: int} $data
     */
    public static function update(int $id, array $data): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE waste_banks
             SET name = ?, slug = ?, address = ?, city = ?, phone = ?, operating_hours = ?, description = ?, is_active = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $data['name'],
            $data['slug'],
            $data['address'],
            $data['city'],
            $data['phone'],
            $data['operating_hours'],
            $data['description'],
            $data['is_active'],
            $id,
        ]);
    }

    public static function setActive(int $id, int $isActive): void
    {
        $stmt = Database::connection()->prepare('UPDATE waste_banks SET is_active = ? WHERE id = ?');
        $stmt->execute([$isActive, $id]);
    }

    public static function slugExists(string $slug, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM waste_banks WHERE slug = ?';
        $params = [$slug];
        if ($exceptId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    public static function nameExists(string $name, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM waste_banks WHERE name = ?';
        $params = [$name];
        if ($exceptId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    public static function slugify(string $value): string
    {
        $slug = mb_strtolower(trim($value), 'UTF-8');
        $slug = preg_replace('/[^a-z0-9]+/u', '-', $slug) ?? '';
        $slug = trim($slug, '-');
        return $slug === '' ? 'bank-sampah' : mb_substr($slug, 0, 130);
    }

    public static function countActive(): int
    {
        return (int) Database::connection()->query('SELECT COUNT(*) FROM waste_banks WHERE is_active = 1')->fetchColumn();
    }
}
