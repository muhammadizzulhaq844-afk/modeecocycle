<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Item pengajuan setoran sampah (satu kategori per baris, Tahap 4).
 */
final class WasteSubmissionItem
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function bySubmission(int $submissionId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT i.id, i.submission_id, i.category_id, i.unit, i.estimated_weight, i.actual_weight,
                    i.points_per_unit, i.points_awarded, i.created_at,
                    c.name AS category_name, c.slug AS category_slug
             FROM waste_submission_items i
             JOIN waste_categories c ON c.id = i.category_id
             WHERE i.submission_id = ?
             ORDER BY i.id ASC'
        );
        $stmt->execute([$submissionId]);
        return $stmt->fetchAll();
    }

    /**
     * Baris item mentah yang dikunci untuk verifikasi/penyelesaian.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function forUpdate(int $submissionId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM waste_submission_items WHERE submission_id = ? ORDER BY id ASC FOR UPDATE'
        );
        $stmt->execute([$submissionId]);
        return $stmt->fetchAll();
    }

    /**
     * @param array{submission_id: int, category_id: int, unit: string, estimated_weight: float|string, points_per_unit: float|string} $data
     */
    public static function create(array $data): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO waste_submission_items
             (submission_id, category_id, unit, estimated_weight, actual_weight, points_per_unit, points_awarded)
             VALUES (?, ?, ?, ?, NULL, ?, 0)'
        );
        $stmt->execute([
            (int) $data['submission_id'],
            (int) $data['category_id'],
            (string) $data['unit'],
            number_format((float) $data['estimated_weight'], 2, '.', ''),
            number_format((float) $data['points_per_unit'], 2, '.', ''),
        ]);

        return (int) $pdo->lastInsertId();
    }

    public static function setActualWeight(int $itemId, float $actualWeight): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE waste_submission_items SET actual_weight = ?, points_awarded = 0 WHERE id = ?'
        );
        $stmt->execute([number_format($actualWeight, 2, '.', ''), $itemId]);
    }

    public static function setPointsAwarded(int $itemId, int $points): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE waste_submission_items SET points_awarded = ? WHERE id = ?'
        );
        $stmt->execute([max(0, $points), $itemId]);
    }
}
