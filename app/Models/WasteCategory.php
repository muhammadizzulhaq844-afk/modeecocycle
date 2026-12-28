<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use PDOException;

final class WasteCategory
{
    public const UNITS = ['kg', 'item', 'liter'];

    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM waste_categories WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Semua kategori aktif (untuk pilihan form setoran).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function allActive(): array
    {
        $stmt = Database::connection()->query(
            'SELECT id, name, slug, description, unit, eco_points_per_unit FROM waste_categories WHERE is_active = 1 ORDER BY name ASC, id ASC'
        );
        return $stmt === false ? [] : $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findBySlug(string $slug): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM waste_categories WHERE slug = ? LIMIT 1');
        $stmt->execute([$slug]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Daftar kategori sampah berhalaman dengan pencarian dan filter status.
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
            $where[] = '(name LIKE ? OR slug LIKE ? OR description LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status === 'active') {
            $where[] = 'is_active = 1';
        } elseif ($status === 'inactive') {
            $where[] = 'is_active = 0';
        }

        $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $pdo = Database::connection();

        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM waste_categories' . $whereSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $stmt = $pdo->prepare(
            'SELECT * FROM waste_categories' . $whereSql . ' ORDER BY name ASC, id ASC LIMIT ? OFFSET ?'
        );
        $idx = 1;
        foreach ($params as $value) {
            $stmt->bindValue($idx++, $value);
        }
        $stmt->bindValue($idx++, $perPage, PDO::PARAM_INT);
        $stmt->bindValue($idx, $offset, PDO::PARAM_INT);
        $stmt->execute();

        $items = $stmt->fetchAll();
        $usageMap = self::usageCountsForIds(array_map(static fn (array $r): int => (int) $r['id'], $items));
        foreach ($items as &$item) {
            $item['usage_count'] = $usageMap[(int) $item['id']] ?? 0;
        }
        unset($item);

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * @param array{name: string, slug: string, description: ?string, unit: string, eco_points_per_unit: float|string, is_active: int} $data
     */
    public static function create(array $data): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO waste_categories (name, slug, description, unit, eco_points_per_unit, is_active)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['name'],
            $data['slug'],
            $data['description'],
            $data['unit'],
            number_format((float) $data['eco_points_per_unit'], 2, '.', ''),
            $data['is_active'],
        ]);

        return (int) $pdo->lastInsertId();
    }

    /**
     * @param array{name: string, slug: string, description: ?string, unit: string, eco_points_per_unit: float|string, is_active: int} $data
     */
    public static function update(int $id, array $data): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE waste_categories
             SET name = ?, slug = ?, description = ?, unit = ?, eco_points_per_unit = ?, is_active = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $data['name'],
            $data['slug'],
            $data['description'],
            $data['unit'],
            number_format((float) $data['eco_points_per_unit'], 2, '.', ''),
            $data['is_active'],
            $id,
        ]);
    }

    public static function setActive(int $id, int $isActive): void
    {
        $stmt = Database::connection()->prepare('UPDATE waste_categories SET is_active = ? WHERE id = ?');
        $stmt->execute([$isActive, $id]);
    }

    /**
     * Hitung jumlah item pengajuan setoran yang memakai kategori ini.
     */
    public static function usageCount(int $id): int
    {
        if (!self::submissionItemsTableExists()) {
            return 0;
        }

        $stmt = Database::connection()->prepare('SELECT COUNT(*) FROM waste_submission_items WHERE category_id = ?');
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Hitung berapa bank sampah yang memasang kategori ini (termasuk nonaktif).
     */
    public static function bankUsageCount(int $id): int
    {
        $stmt = Database::connection()->prepare('SELECT COUNT(*) FROM waste_bank_categories WHERE category_id = ?');
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @param array<int, int> $ids
     * @return array<int, int>
     */
    public static function usageCountsForIds(array $ids): array
    {
        if ($ids === [] || !self::submissionItemsTableExists()) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = Database::connection()->prepare(
            "SELECT category_id, COUNT(*) AS total FROM waste_submission_items WHERE category_id IN ($placeholders) GROUP BY category_id"
        );
        $stmt->execute($ids);

        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int) $row['category_id']] = (int) $row['total'];
        }
        return $map;
    }

    /**
     * Hapus kategori hanya jika tidak dipakai item pengajuan dan tidak dipasang di bank sampah mana pun.
     */
    public static function deleteIfUnused(int $id): bool
    {
        try {
            return Database::transaction(static function (PDO $pdo) use ($id): bool {
                $lock = $pdo->prepare('SELECT id FROM waste_categories WHERE id = ? LIMIT 1 FOR UPDATE');
                $lock->execute([$id]);
                if ($lock->fetch() === false) {
                    return false;
                }

                if (self::usageCount($id) > 0 || self::bankUsageCount($id) > 0) {
                    return false;
                }

                $del = $pdo->prepare('DELETE FROM waste_categories WHERE id = ?');
                $del->execute([$id]);
                return $del->rowCount() > 0;
            });
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                return false;
            }
            throw $e;
        }
    }

    public static function countAll(): int
    {
        return (int) Database::connection()->query('SELECT COUNT(*) FROM waste_categories')->fetchColumn();
    }

    public static function countActive(): int
    {
        return (int) Database::connection()->query('SELECT COUNT(*) FROM waste_categories WHERE is_active = 1')->fetchColumn();
    }

    /**
     * Ubah nama kategori menjadi slug aman untuk URL/identifier unik.
     */
    public static function slugify(string $value): string
    {
        $slug = mb_strtolower(trim($value), 'UTF-8');
        $slug = preg_replace('/[^a-z0-9]+/u', '-', $slug) ?? '';
        $slug = trim($slug, '-');
        return $slug === '' ? 'kategori' : mb_substr($slug, 0, 100);
    }

    private static function submissionItemsTableExists(): bool
    {
        $pdo = Database::connection();
        if (Database::isPostgres()) {
            $stmt = $pdo->prepare(
                'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = ?'
            );
            $stmt->execute(['waste_submission_items']);
            return (int) $stmt->fetchColumn() > 0;
        }
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?'
        );
        $stmt->execute([(string) config('database.name'), 'waste_submission_items']);
        return (int) $stmt->fetchColumn() > 0;
    }
}
