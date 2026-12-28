<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Kategori sampah yang diterima tiap bank sampah beserta tarif poin per satuan (Tahap 4).
 */
final class WasteBankCategory
{
    /**
     * Kategori aktif yang diterima (aktif) oleh satu bank sampah.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function acceptedByBank(int $bankId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT c.id AS category_id, c.name, c.slug, c.description, c.unit,
                    bc.eco_points_per_unit
             FROM waste_bank_categories bc
             JOIN waste_categories c ON c.id = bc.category_id
             WHERE bc.bank_id = ? AND bc.is_active = 1 AND c.is_active = 1
             ORDER BY c.name ASC, c.id ASC'
        );
        $stmt->execute([$bankId]);
        return $stmt->fetchAll();
    }

    /**
     * Pasangan bank-kategori yang berlaku untuk pengajuan baru (mapping & kategori aktif).
     *
     * @return array<string, mixed>|null
     */
    public static function acceptedRate(int $bankId, int $categoryId): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT bc.id, bc.bank_id, bc.category_id, bc.eco_points_per_unit, c.name AS category_name,
                    c.unit, c.is_active AS category_is_active
             FROM waste_bank_categories bc
             JOIN waste_categories c ON c.id = bc.category_id
             WHERE bc.bank_id = ? AND bc.category_id = ? AND bc.is_active = 1 AND c.is_active = 1
             LIMIT 1'
        );
        $stmt->execute([$bankId, $categoryId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Semua kategori global dengan status penerimaan di satu bank (halaman kelola Admin).
     * mapping_id NULL berarti kategori belum pernah dipasang ke bank ini.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function allForBankAdmin(int $bankId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT c.id AS category_id, c.name, c.slug, c.unit, c.is_active AS category_is_active,
                    c.eco_points_per_unit AS default_points,
                    bc.id AS mapping_id, bc.eco_points_per_unit AS bank_points, bc.is_active AS bank_is_active
             FROM waste_categories c
             LEFT JOIN waste_bank_categories bc ON bc.category_id = c.id AND bc.bank_id = ?
             ORDER BY c.name ASC, c.id ASC'
        );
        $stmt->execute([$bankId]);
        return $stmt->fetchAll();
    }

    /**
     * Tambah atau perbarui kategori yang diterima bank beserta tarif poinnya.
     */
    public static function upsert(int $bankId, int $categoryId, float|string $pointsPerUnit, int $isActive): void
    {
        $conflict = Database::isPostgres()
            ? 'ON CONFLICT (bank_id, category_id) DO UPDATE SET eco_points_per_unit = EXCLUDED.eco_points_per_unit, is_active = EXCLUDED.is_active'
            : 'ON DUPLICATE KEY UPDATE eco_points_per_unit = VALUES(eco_points_per_unit), is_active = VALUES(is_active)';
        $stmt = Database::connection()->prepare(
            'INSERT INTO waste_bank_categories (bank_id, category_id, eco_points_per_unit, is_active)
             VALUES (?, ?, ?, ?)
             ' . $conflict
        );
        $stmt->execute([
            $bankId,
            $categoryId,
            number_format((float) $pointsPerUnit, 2, '.', ''),
            $isActive,
        ]);
    }

    public static function countAccepted(int $bankId): int
    {
        $stmt = Database::connection()->prepare(
            'SELECT COUNT(*)
             FROM waste_bank_categories bc
             JOIN waste_categories c ON c.id = bc.category_id
             WHERE bc.bank_id = ? AND bc.is_active = 1 AND c.is_active = 1'
        );
        $stmt->execute([$bankId]);
        return (int) $stmt->fetchColumn();
    }
}
