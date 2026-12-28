<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;
use PDOException;

/**
 * Layanan koin Eco (Bank Sampah Digital).
 * Aturan wajib:
 *   - Koin hanya untuk role pengguna (masyarakat/siswa) dan guru.
 *   - Koin dihitung dari berat aktual yang diverifikasi Penerima x tarif snapshot item.
 *   - Saldo koin dicatat per penerima; koin hanya dapat ditukar ke penerima asal.
 *   - Saldo pengguna dan buku besar selalu diperbarui dalam transaksi yang sama.
 */
final class PointService
{
    public const ELIGIBLE_ROLES = ['siswa', 'masyarakat', 'pengguna', 'guru'];
    public const LEDGER_REFERENCE_TYPE = 'waste_submission';

    public static function isEligibleRole(string $roleName): bool
    {
        return in_array($roleName, self::ELIGIBLE_ROLES, true);
    }

    /**
     * Poin = round(berat/jumlah x tarif per satuan), memakai pembulatan setengah ke atas.
     */
    public static function calculatePoints(float|int|string $quantity, float|int|string $pointsPerUnit): int
    {
        if (!is_numeric($quantity) || !is_numeric($pointsPerUnit)) {
            return 0;
        }
        $qty = (float) $quantity;
        $rate = (float) $pointsPerUnit;
        if ($qty <= 0 || $rate <= 0) {
            return 0;
        }

        return (int) round($qty * $rate, 0, PHP_ROUND_HALF_UP);
    }

    /**
     * Berikan koin setoran kepada penyetor pada saldo penerima terkait.
     * Wajib dipanggil di dalam transaksi yang sudah mengunci baris pengajuan (FOR UPDATE).
     *
     * @param array<string, mixed> $submission baris waste_submissions (id, user_id, receiver_id, status)
     * @param array<int, array<string, mixed>> $items baris waste_submission_items (actual_weight, points_per_unit)
     * @return array{ok: true, amount: int, balance_after: int, user_id: int}|array{ok: false, error: string}
     */
    public static function awardSubmissionReward(PDO $pdo, array $submission, array $items, ?int $createdBy = null, string $ip = '0.0.0.0'): array
    {
        $submissionId = (int) ($submission['id'] ?? 0);
        $userId = (int) ($submission['user_id'] ?? 0);
        $penerimaId = (int) ($submission['receiver_id'] ?? 0);
        if ($submissionId <= 0 || $userId <= 0 || $items === []) {
            return ['ok' => false, 'error' => 'Data pengajuan setoran tidak valid.'];
        }
        if ($penerimaId <= 0) {
            return ['ok' => false, 'error' => 'Pengajuan belum terhubung ke penerima setoran.'];
        }

        // Kunci baris pengguna agar dua penyelesaian bersamaan tidak menimpa saldo.
        $userStmt = $pdo->prepare(
            'SELECT u.id, u.eco_points_balance, r.name AS role_name
             FROM users u
             JOIN roles r ON r.id = u.role_id
             WHERE u.id = ?
             LIMIT 1 FOR UPDATE'
        );
        $userStmt->execute([$userId]);
        $user = $userStmt->fetch();
        if ($user === false) {
            return ['ok' => false, 'error' => 'Penyetor tidak ditemukan.'];
        }

        if (!self::isEligibleRole((string) $user['role_name'])) {
            return ['ok' => false, 'error' => 'Koin Eco hanya diberikan kepada pengguna atau guru.'];
        }

        $points = 0;
        foreach ($items as $item) {
            $actual = $item['actual_weight'] ?? null;
            if ($actual === null || !is_numeric($actual) || (float) $actual <= 0) {
                return ['ok' => false, 'error' => 'Berat aktual semua kategori wajib diisi sebelum koin diberikan.'];
            }
            $points += self::calculatePoints((string) $actual, (string) ($item['points_per_unit'] ?? '0'));
        }

        $coinBalance = self::lockReceiverBalance($pdo, $userId, $penerimaId);
        if ($coinBalance === null) {
            return ['ok' => false, 'error' => 'Penerima setoran tidak ditemukan.'];
        }
        if ($points <= 0) {
            return ['ok' => true, 'amount' => 0, 'balance_after' => $coinBalance, 'user_id' => $userId];
        }

        $existingStmt = $pdo->prepare(
            'SELECT id FROM eco_point_transactions
             WHERE reference_type = ? AND reference_id = ? AND user_id = ? LIMIT 1'
        );
        $existingStmt->execute([self::LEDGER_REFERENCE_TYPE, $submissionId, $userId]);
        if ($existingStmt->fetch() !== false) {
            return ['ok' => false, 'error' => 'Koin untuk pengajuan ini sudah pernah diberikan.'];
        }

        $balanceAfter = $coinBalance + $points;
        $insert = $pdo->prepare(
            "INSERT INTO eco_point_transactions
             (user_id, penerima_id, amount, balance_after, type, reference_type, reference_id, description, created_by, created_at)
             VALUES (?, ?, ?, ?, 'deposit_reward', ?, ?, ?, ?, NOW())"
        );
        try {
            $insert->execute([
                $userId,
                $penerimaId,
                $points,
                $balanceAfter,
                self::LEDGER_REFERENCE_TYPE,
                $submissionId,
                'Koin setoran sampah #' . $submissionId,
                $createdBy,
            ]);
        } catch (PDOException $e) {
            // Unique index (reference_type, reference_id, user_id) mencegah hadiah ganda.
            if (in_array((string) $e->getCode(), ['23000', '23505'], true)) {
                return ['ok' => false, 'error' => 'Koin untuk pengajuan ini sudah pernah diberikan.'];
            }
            throw $e;
        }

        $pdo->prepare('UPDATE penerima_coin_balances SET balance = ? WHERE user_id = ? AND penerima_id = ?')
            ->execute([$balanceAfter, $userId, $penerimaId]);
        $pdo->prepare('UPDATE users SET eco_points_balance = eco_points_balance + ? WHERE id = ?')
            ->execute([$points, $userId]);

        return ['ok' => true, 'amount' => $points, 'balance_after' => $balanceAfter, 'user_id' => $userId];
    }

    /**
     * Tambah/kurangi saldo koin pengguna pada satu penerima (dipakai saat tarik koin).
     * Wajib dipanggil di dalam transaksi yang sudah mengunci baris.
     *
     * @return array{ok: true, balance_after: int}|array{ok: false, error: string}
     */
    public static function adjustReceiverCoins(PDO $pdo, int $userId, int $penerimaId, int $delta): array
    {
        $current = self::lockReceiverBalance($pdo, $userId, $penerimaId);
        if ($current === null) {
            return ['ok' => false, 'error' => 'Penerima setoran tidak ditemukan.'];
        }
        $after = $current + $delta;
        if ($after < 0) {
            return ['ok' => false, 'error' => 'Saldo koin pada penerima ini tidak mencukupi.'];
        }

        $pdo->prepare('UPDATE penerima_coin_balances SET balance = ? WHERE user_id = ? AND penerima_id = ?')
            ->execute([$after, $userId, $penerimaId]);
        $balanceSql = Database::isPostgres()
            ? 'UPDATE users SET eco_points_balance = GREATEST(eco_points_balance + ?, 0) WHERE id = ?'
            : 'UPDATE users SET eco_points_balance = GREATEST(CAST(eco_points_balance AS SIGNED) + ?, 0) WHERE id = ?';
        $stmt = $pdo->prepare($balanceSql);
        $stmt->execute([$delta, $userId]);

        return ['ok' => true, 'balance_after' => $after];
    }

    /**
     * Kunci baris saldo koin (user, penerima) dan kembalikan saldo saat ini.
     */
    private static function lockReceiverBalance(PDO $pdo, int $userId, int $penerimaId): ?int
    {
        $check = $pdo->prepare('SELECT id FROM users WHERE id = ? LIMIT 1');
        $check->execute([$penerimaId]);
        if ($check->fetchColumn() === false) {
            return null;
        }

        $insertBalanceSql = Database::isPostgres()
            ? 'INSERT INTO penerima_coin_balances (user_id, penerima_id, balance) VALUES (?, ?, 0) ON CONFLICT (user_id, penerima_id) DO NOTHING'
            : 'INSERT IGNORE INTO penerima_coin_balances (user_id, penerima_id, balance) VALUES (?, ?, 0)';
        $pdo->prepare($insertBalanceSql)->execute([$userId, $penerimaId]);

        $stmt = $pdo->prepare(
            'SELECT balance FROM penerima_coin_balances WHERE user_id = ? AND penerima_id = ? LIMIT 1 FOR UPDATE'
        );
        $stmt->execute([$userId, $penerimaId]);
        $value = $stmt->fetchColumn();
        return $value === false ? 0 : (int) $value;
    }
}
