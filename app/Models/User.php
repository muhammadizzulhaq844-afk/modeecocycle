<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class User
{
    private const SELECT_WITH_RELATIONS = 'SELECT u.id, u.role_id, u.school_id, u.class_id, u.name, u.email,
               u.password_hash, u.phone, u.eco_points_balance, u.session_version, u.is_active, u.is_demo,
               u.last_login_at, u.created_at, u.updated_at,
               r.name AS role_name, r.label AS role_label,
               s.name AS school_name, c.name AS class_name
        FROM users u
        JOIN roles r ON r.id = u.role_id
        LEFT JOIN schools s ON s.id = u.school_id
        LEFT JOIN classes c ON c.id = u.class_id';

    /**
     * @return array<string, mixed>|null
     */
    public static function findWithRole(int $id): ?array
    {
        $stmt = Database::connection()->prepare(self::SELECT_WITH_RELATIONS . ' WHERE u.id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findByEmail(string $email): ?array
    {
        $stmt = Database::connection()->prepare(self::SELECT_WITH_RELATIONS . ' WHERE u.email = ? LIMIT 1');
        $stmt->execute([$email]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @param array{role_id: int, school_id: ?int, class_id: ?int, name: string, email: string, password_hash: string, phone: ?string, is_active: int, is_demo: int} $data
     */
    public static function create(array $data): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO users (role_id, school_id, class_id, name, email, password_hash, phone, eco_points_balance, is_active, is_demo)
             VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?, ?)'
        );
        $stmt->execute([
            $data['role_id'],
            $data['school_id'],
            $data['class_id'],
            $data['name'],
            $data['email'],
            $data['password_hash'],
            $data['phone'],
            $data['is_active'],
            $data['is_demo'],
        ]);

        return (int) $pdo->lastInsertId();
    }

    public static function updatePasswordHash(int $id, string $hash): void
    {
        $stmt = Database::connection()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $stmt->execute([$hash, $id]);
    }

    /**
     * Perbarui kata sandi dan naikkan session_version agar seluruh sesi lama tidak berlaku.
     */
    public static function updatePasswordAndBumpSessionVersion(int $id, string $hash): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE users SET password_hash = ?, session_version = session_version + 1 WHERE id = ?');
        $stmt->execute([$hash, $id]);

        $verStmt = $pdo->prepare('SELECT session_version FROM users WHERE id = ? LIMIT 1');
        $verStmt->execute([$id]);
        return (int) $verStmt->fetchColumn();
    }

    /**
     * Ambil baris user untuk dikunci di dalam transaksi.
     *
     * @return array<string, mixed>|null
     */
    public static function findForUpdate(int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT id, role_id, password_hash, session_version, is_active FROM users WHERE id = ? LIMIT 1 FOR UPDATE'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Perbarui data profil milik pengguna sendiri (dibatasi nama & telepon).
     */
    public static function updateProfile(int $id, string $name, ?string $phone): void
    {
        $stmt = Database::connection()->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?');
        $stmt->execute([$name, $phone, $id]);
    }

    /**
     * Perbarui data pengguna oleh Admin.
     *
     * @param array{role_id: int, school_id: ?int, class_id: ?int, name: string, email: string, phone: ?string, is_active: int} $data
     */
    public static function updateByAdmin(int $id, array $data): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE users
             SET role_id = ?, school_id = ?, class_id = ?, name = ?, email = ?, phone = ?, is_active = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $data['role_id'],
            $data['school_id'],
            $data['class_id'],
            $data['name'],
            $data['email'],
            $data['phone'],
            $data['is_active'],
            $id,
        ]);
    }

    /**
     * Aktifkan atau nonaktifkan akun. Saat dinonaktifkan, session_version ikut dinaikkan
     * supaya sesi lama tetap tidak hidup kembali jika akun diaktifkan ulang.
     */
    public static function setActive(int $id, int $isActive): void
    {
        if ($isActive === 0) {
            $stmt = Database::connection()->prepare(
                'UPDATE users SET is_active = 0, session_version = session_version + 1 WHERE id = ?'
            );
            $stmt->execute([$id]);
            return;
        }

        $stmt = Database::connection()->prepare('UPDATE users SET is_active = 1 WHERE id = ?');
        $stmt->execute([$id]);
    }

    /**
     * Daftar pengguna berhalaman dengan pencarian dan filter role/status untuk Admin.
     *
     * @param array{q?: string, role?: string, status?: string} $filters
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int, total_pages: int}
     */
    public static function paginateAdmin(array $filters, int $page = 1, int $perPage = 15): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));

        $where = [];
        $params = [];

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $where[] = '(LOWER(u.name) LIKE ? OR LOWER(u.email) LIKE ?)';
            $like = '%' . strtolower($search) . '%';
            $params[] = $like;
            $params[] = $like;
        }

        $role = trim((string) ($filters['role'] ?? ''));
        if ($role === 'pengguna') {
            $where[] = "r.name IN ('siswa', 'masyarakat')";
        } elseif ($role !== '' && in_array($role, ['admin', 'guru', 'siswa', 'masyarakat', 'penerima'], true)) {
            $where[] = 'r.name = ?';
            $params[] = $role;
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status === 'active') {
            $where[] = 'u.is_active = 1';
        } elseif ($status === 'inactive') {
            $where[] = 'u.is_active = 0';
        }

        $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $pdo = Database::connection();

        $countStmt = $pdo->prepare(
            'SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id' . $whereSql
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $sql = self::SELECT_WITH_RELATIONS . $whereSql . ' ORDER BY u.created_at DESC, u.id DESC LIMIT ? OFFSET ?';
        $stmt = $pdo->prepare($sql);
        $idx = 1;
        foreach ($params as $value) {
            $stmt->bindValue($idx++, $value);
        }
        $stmt->bindValue($idx++, $perPage, \PDO::PARAM_INT);
        $stmt->bindValue($idx, $offset, \PDO::PARAM_INT);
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
     * Riwayat audit log terkait satu pengguna (sebagai target entitas).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function recentAuditLogs(int $userId, int $limit = 10): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT a.id, a.action, a.metadata, a.ip_address, a.created_at,
                    actor.name AS actor_name, actor.email AS actor_email
             FROM audit_logs a
             LEFT JOIN users actor ON actor.id = a.user_id
             WHERE a.entity_type = ? AND a.entity_id = ?
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, 'user');
        $stmt->bindValue(2, $userId, \PDO::PARAM_INT);
        $stmt->bindValue(3, max(1, min(50, $limit)), \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function touchLastLogin(int $id): void
    {
        $stmt = Database::connection()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?');
        $stmt->execute([$id]);
    }

    /**
     * Jumlah pengguna aktif per role (default tanpa akun demo).
     *
     * @return array<string, int>
     */
    public static function countsByRole(bool $includeDemo = false): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT r.name AS role_name, COUNT(u.id) AS total
             FROM roles r
             LEFT JOIN users u ON u.role_id = r.id AND u.is_active = 1 AND (u.is_demo = 0 OR ? = 1)
             GROUP BY r.id, r.name
             ORDER BY r.id'
        );
        $stmt->execute([$includeDemo ? 1 : 0]);

        $counts = [];
        foreach ($stmt->fetchAll() as $row) {
            $counts[(string) $row['role_name']] = (int) $row['total'];
        }
        return $counts;
    }

    public static function countDemoUsers(): int
    {
        return (int) Database::connection()->query('SELECT COUNT(*) FROM users WHERE is_demo = 1')->fetchColumn();
    }
}
