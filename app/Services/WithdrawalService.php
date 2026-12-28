<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\AuditLog;
use App\Models\PenerimaProfile;
use App\Models\Withdrawal;
use PDOException;

/**
 * Penukaran koin menjadi uang:
 *   - request : pengguna/guru mengajukan tarik koin ke penerima asal koin (pending, koin ditahan).
 *   - approve : penerima menyetujui lalu sistem mengirim payout via Midtrans Iris
 *               (bila Midtrans belum dikonfigurasi, status menjadi "Siap Ditransfer").
 *   - manual  : penerima menandai transfer manual selesai.
 *   - reject  : penerima menolak; koin dikembalikan ke saldo.
 */
final class WithdrawalService
{
    public const MIN_COINS = 1;

    /**
     * @param array{penerima_id?: mixed, coins?: mixed, bank_code?: mixed, account_number?: mixed, account_name?: mixed} $data
     * @return array{ok: true, withdrawal_id: int}|array{ok: false, error: string}
     */
    public function request(int $userId, string $roleName, array $data, string $ip = '0.0.0.0'): array
    {
        if (!PointService::isEligibleRole($roleName)) {
            return ['ok' => false, 'error' => 'Hanya pengguna dan guru yang dapat menarik koin.'];
        }

        $penerimaId = (int) ($data['penerima_id'] ?? 0);
        $profile = $penerimaId > 0 ? PenerimaProfile::find($penerimaId) : null;
        if ($profile === null || (int) $profile['is_complete'] !== 1) {
            return ['ok' => false, 'error' => 'Penerima tujuan tidak ditemukan atau belum aktif.'];
        }

        $rawCoins = trim((string) ($data['coins'] ?? ''));
        if ($rawCoins === '' || !ctype_digit($rawCoins)) {
            return ['ok' => false, 'error' => 'Jumlah koin harus berupa angka bulat positif.'];
        }
        $coins = (int) $rawCoins;
        $minWithdraw = (int) $profile['min_withdraw'];
        if ($coins < self::MIN_COINS) {
            return ['ok' => false, 'error' => 'Jumlah koin minimal ' . self::MIN_COINS . '.'];
        }
        if ($coins < $minWithdraw) {
            return ['ok' => false, 'error' => 'Minimal penarikan di penerima ini adalah ' . $minWithdraw . ' koin.'];
        }

        $bankCode = strtolower(trim((string) ($data['bank_code'] ?? '')));
        if (!array_key_exists($bankCode, Withdrawal::BANK_CODES)) {
            return ['ok' => false, 'error' => 'Pilih bank atau dompet digital tujuan yang tersedia.'];
        }
        $accountNumber = preg_replace('/\s+/', '', (string) ($data['account_number'] ?? '')) ?? '';
        if (preg_match('/^[0-9]{4,30}$/', $accountNumber) !== 1) {
            return ['ok' => false, 'error' => 'Nomor rekening/dompet tujuan harus 4-30 digit angka.'];
        }
        $accountName = trim((string) ($data['account_name'] ?? ''));
        if (mb_strlen($accountName) < 3 || mb_strlen($accountName) > 100) {
            return ['ok' => false, 'error' => 'Nama pemilik rekening wajib diisi (3-100 karakter).'];
        }

        $rate = (float) $profile['coin_rate'];
        if ($rate <= 0) {
            $rate = 1.0;
        }
        $amount = round($coins * $rate, 2);

        try {
            $withdrawalId = Database::transaction(static function () use ($userId, $penerimaId, $coins, $rate, $amount, $bankCode, $accountNumber, $accountName, $ip): int {
                $pdo = Database::connection();
                $adjust = PointService::adjustReceiverCoins($pdo, $userId, $penerimaId, -$coins);
                if (!($adjust['ok'] ?? false)) {
                    return -1;
                }

                $id = Withdrawal::create([
                    'user_id' => $userId,
                    'penerima_id' => $penerimaId,
                    'coins' => $coins,
                    'rate' => $rate,
                    'amount_rupiah' => $amount,
                    'bank_code' => $bankCode,
                    'account_number' => $accountNumber,
                    'account_name' => $accountName,
                ]);

                $insert = $pdo->prepare(
                    "INSERT INTO eco_point_transactions
                     (user_id, penerima_id, amount, balance_after, type, reference_type, reference_id, description, created_by, created_at)
                     VALUES (?, ?, ?, ?, 'withdrawal', 'withdrawal', ?, ?, ?, NOW())"
                );
                $insert->execute([
                    $userId,
                    $penerimaId,
                    -$coins,
                    (int) $adjust['balance_after'],
                    $id,
                    'Tarik koin #' . $id . ' ke penerima',
                    $userId,
                ]);

                AuditLog::record($userId, 'withdrawal.requested', 'withdrawal', $id, [
                    'penerima_id' => $penerimaId,
                    'coins' => $coins,
                    'amount_rupiah' => $amount,
                ], $ip);

                return $id;
            });
        } catch (PDOException $e) {
            return ['ok' => false, 'error' => 'Gagal menyimpan pengajuan penarikan.'];
        }

        if ($withdrawalId <= 0) {
            return ['ok' => false, 'error' => 'Saldo koin Anda pada penerima ini tidak mencukupi.'];
        }

        return ['ok' => true, 'withdrawal_id' => $withdrawalId];
    }

    /**
     * Setujui pengajuan lalu kirim payout Midtrans bila tersedia.
     *
     * @return array{ok: bool, error?: string, status?: int, message?: string}
     */
    public function approve(int $withdrawalId, int $penerimaId, string $ip = '0.0.0.0'): array
    {
        $check = Withdrawal::find($withdrawalId);
        if ($check === null) {
            return ['ok' => false, 'status' => 404, 'error' => 'Pengajuan penarikan tidak ditemukan.'];
        }
        if ((int) $check['penerima_id'] !== $penerimaId) {
            return ['ok' => false, 'status' => 403, 'error' => 'Hanya penerima tujuan yang dapat memproses penarikan ini.'];
        }
        $status = (string) $check['status'];
        if (!in_array($status, ['pending', 'processing'], true)) {
            return ['ok' => false, 'error' => 'Pengajuan penarikan ini sudah diproses.'];
        }

        if ($status === 'pending') {
            $moved = Database::transaction(static function () use ($withdrawalId, $penerimaId, $ip): bool {
                if (!Withdrawal::markProcessing($withdrawalId, $penerimaId)) {
                    return false;
                }
                AuditLog::record($penerimaId, 'withdrawal.approved', 'withdrawal', $withdrawalId, [], $ip);
                return true;
            });
            if (!$moved) {
                return ['ok' => false, 'error' => 'Status pengajuan berubah; muat ulang halaman.'];
            }
        }

        $midtrans = new MidtransService();
        if (!$midtrans->isConfigured()) {
            return [
                'ok' => true,
                'message' => 'Pengajuan disetujui. Midtrans belum dikonfigurasi, jadi transfer manual lalu tekan "Tandai Sudah Transfer".',
            ];
        }

        $payout = $midtrans->payout(Withdrawal::find($withdrawalId) ?? $check);
        if (!($payout['ok'] ?? false)) {
            return [
                'ok' => false,
                'error' => 'Payout Midtrans gagal: ' . (string) ($payout['error'] ?? 'kesalahan tidak diketahui')
                    . '. Pengajuan tetap berstatus Siap Ditransfer; coba lagi atau kirim manual.',
            ];
        }

        Database::transaction(static function () use ($withdrawalId, $penerimaId, $payout, $ip): void {
            Withdrawal::markPaid($withdrawalId, $penerimaId, (string) $payout['reference_id'], false);
            AuditLog::record($penerimaId, 'withdrawal.paid', 'withdrawal', $withdrawalId, [
                'reference_id' => (string) $payout['reference_id'],
                'manual' => false,
            ], $ip);
        });

        return ['ok' => true, 'message' => 'Payout Midtrans berhasil dikirim (referensi ' . (string) $payout['reference_id'] . ').'];
    }

    /**
     * Tandai transfer manual selesai.
     *
     * @return array{ok: bool, error?: string, status?: int}
     */
    public function markPaidManually(int $withdrawalId, int $penerimaId, string $ip = '0.0.0.0'): array
    {
        $check = Withdrawal::find($withdrawalId);
        if ($check === null) {
            return ['ok' => false, 'status' => 404, 'error' => 'Pengajuan penarikan tidak ditemukan.'];
        }
        if ((int) $check['penerima_id'] !== $penerimaId) {
            return ['ok' => false, 'status' => 403, 'error' => 'Hanya penerima tujuan yang dapat memproses penarikan ini.'];
        }
        if (!in_array((string) $check['status'], ['pending', 'processing'], true)) {
            return ['ok' => false, 'error' => 'Pengajuan penarikan ini sudah diproses.'];
        }

        $ok = Database::transaction(static function () use ($withdrawalId, $penerimaId, $ip): bool {
            if (!Withdrawal::markPaid($withdrawalId, $penerimaId, null, true)) {
                return false;
            }
            AuditLog::record($penerimaId, 'withdrawal.paid', 'withdrawal', $withdrawalId, ['manual' => true], $ip);
            return true;
        });

        return $ok ? ['ok' => true] : ['ok' => false, 'error' => 'Status pengajuan berubah; muat ulang halaman.'];
    }

    /**
     * Tolak pengajuan dan kembalikan koin ke saldo pengguna pada penerima ini.
     *
     * @return array{ok: bool, error?: string, status?: int}
     */
    public function reject(int $withdrawalId, int $penerimaId, string $reason, string $ip = '0.0.0.0'): array
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 255) {
            return ['ok' => false, 'error' => 'Alasan penolakan wajib diisi dengan 5-255 karakter.'];
        }

        return Database::transaction(static function () use ($withdrawalId, $penerimaId, $reason, $ip): array {
            $pdo = Database::connection();
            $withdrawal = Withdrawal::findForUpdate($withdrawalId);
            if ($withdrawal === null) {
                return ['ok' => false, 'status' => 404, 'error' => 'Pengajuan penarikan tidak ditemukan.'];
            }
            if ((int) $withdrawal['penerima_id'] !== $penerimaId) {
                return ['ok' => false, 'status' => 403, 'error' => 'Hanya penerima tujuan yang dapat menolak penarikan ini.'];
            }
            if (!in_array((string) $withdrawal['status'], ['pending', 'processing'], true)) {
                return ['ok' => false, 'error' => 'Pengajuan penarikan ini sudah diproses.'];
            }

            if (!Withdrawal::markRejected($withdrawalId, $penerimaId, $reason)) {
                return ['ok' => false, 'error' => 'Status pengajuan berubah; muat ulang halaman.'];
            }

            $coins = (int) $withdrawal['coins'];
            $adjust = PointService::adjustReceiverCoins($pdo, (int) $withdrawal['user_id'], $penerimaId, $coins);
            if (!($adjust['ok'] ?? false)) {
                return ['ok' => false, 'error' => (string) ($adjust['error'] ?? 'Gagal mengembalikan koin.')];
            }

            $insert = $pdo->prepare(
                "INSERT INTO eco_point_transactions
                 (user_id, penerima_id, amount, balance_after, type, reference_type, reference_id, description, created_by, created_at)
                 VALUES (?, ?, ?, ?, 'withdrawal_refund', 'withdrawal_refund', ?, ?, ?, NOW())"
            );
            $insert->execute([
                (int) $withdrawal['user_id'],
                $penerimaId,
                $coins,
                (int) $adjust['balance_after'],
                $withdrawalId,
                'Pengembalian koin penarikan #' . $withdrawalId,
                $penerimaId,
            ]);

            AuditLog::record($penerimaId, 'withdrawal.rejected', 'withdrawal', $withdrawalId, [
                'reason' => $reason,
                'coins_refunded' => $coins,
            ], $ip);

            return ['ok' => true];
        });
    }
}
