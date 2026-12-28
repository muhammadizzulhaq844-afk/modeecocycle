<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class School
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        return Database::connection()->query(
            'SELECT id, name, npsn, is_demo FROM schools ORDER BY name ASC, id ASC'
        )->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM schools WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function countReal(): int
    {
        return (int) Database::connection()->query('SELECT COUNT(*) FROM schools WHERE is_demo = 0')->fetchColumn();
    }

    /**
     * Jumlah siswa aktif di satu sekolah.
     */
    public static function countStudents(int $schoolId): int
    {
        $stmt = Database::connection()->prepare(
            'SELECT COUNT(*)
             FROM users u
             JOIN roles r ON r.id = u.role_id
             WHERE u.school_id = ? AND u.is_active = 1 AND r.name = ?'
        );
        $stmt->execute([$schoolId, 'siswa']);
        return (int) $stmt->fetchColumn();
    }
}
