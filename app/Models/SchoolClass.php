<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Model tabel classes (kelas di sekolah).
 * Nama kelas "SchoolClass" karena "Class" adalah kata kunci PHP.
 */
final class SchoolClass
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        return Database::connection()->query(
            'SELECT c.id, c.school_id, c.name, c.is_demo, s.name AS school_name
             FROM classes c
             JOIN schools s ON s.id = c.school_id
             ORDER BY s.name ASC, c.name ASC'
        )->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT id, school_id, name, is_demo FROM classes WHERE id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Daftar kelas dalam satu sekolah beserta jumlah siswa aktif.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function bySchool(int $schoolId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT c.id, c.school_id, c.name, COUNT(r.id) AS student_count
             FROM classes c
             LEFT JOIN users u ON u.class_id = c.id AND u.is_active = 1
             LEFT JOIN roles r ON r.id = u.role_id AND r.name = ?
             WHERE c.school_id = ?
             GROUP BY c.id, c.school_id, c.name
             ORDER BY c.name'
        );
        $stmt->execute(['siswa', $schoolId]);
        return $stmt->fetchAll();
    }

    public static function countReal(): int
    {
        return (int) Database::connection()->query('SELECT COUNT(*) FROM classes WHERE is_demo = 0')->fetchColumn();
    }
}
