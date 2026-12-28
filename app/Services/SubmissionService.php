<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Helpers\Upload;
use App\Models\AuditLog;
use App\Models\PenerimaProfile;
use App\Models\WasteBank;
use App\Models\WasteBankCategory;
use App\Models\WasteCategory;
use App\Models\WasteSubmission;
use App\Models\WasteSubmissionItem;
use PDOException;
use Throwable;

/**
 * Logika pengajuan setoran:
 *   - create  : pengguna/guru membuat pengajuan (pending) ke penerima aktif.
 *   - approve : Penerima memasukkan berat aktual hasil timbangan; pending -> approved.
 *   - reject  : Penerima menolak pengajuan pending dengan alasan; tanpa koin.
 *   - complete: Penerima menyelesaikan pengajuan approved; approved -> completed + koin Eco sekali.
 */
final class SubmissionService
{
    public const MIN_WEIGHT = 0.01;
    public const MAX_WEIGHT = 1000.0;
    public const MAX_ITEMS = 10;

    /**
     * Buat pengajuan baru berstatus pending. Foto opsional (JPG/PNG/WEBP, maks 2 MB).
     *
     * @param array{receiver_id?: mixed, bank_id?: mixed, note?: mixed, items?: mixed} $data
     *        items: array<int, array{category_id?: mixed, estimated_weight?: mixed}>
     * @param array<string, mixed>|null $photoFile elemen $_FILES['photo']
     * @return array{ok: true, submission_id: int}|array{ok: false, error: string}
     */
    public function create(int $userId, string $roleName, array $data, ?array $photoFile = null, string $ip = '0.0.0.0'): array
    {
        if (!PointService::isEligibleRole($roleName)) {
            return ['ok' => false, 'error' => 'Hanya pengguna dan guru yang dapat mengajukan setoran sampah.'];
        }

        $receiverId = (int) ($data['receiver_id'] ?? 0);
        $receiver = $receiverId > 0 ? PenerimaProfile::findActive($receiverId) : null;
        if ($receiver === null) {
            return ['ok' => false, 'error' => 'Penerima setoran tujuan tidak ditemukan atau belum aktif.'];
        }
        $bankId = (int) $receiver['waste_bank_id'];
        $bank = WasteBank::find($bankId);
        if ($bank === null) {
            return ['ok' => false, 'error' => 'Lokasi penerima setoran tidak ditemukan.'];
        }
        if ((int) $bank['is_active'] !== 1) {
            return ['ok' => false, 'error' => 'Lokasi penerima setoran sedang nonaktif dan tidak dapat menerima pengajuan baru.'];
        }

        $rawItems = $data['items'] ?? null;
        if (!is_array($rawItems) || $rawItems === []) {
            return ['ok' => false, 'error' => 'Tambahkan minimal satu kategori sampah yang akan disetorkan.'];
        }
        if (count($rawItems) > self::MAX_ITEMS) {
            return ['ok' => false, 'error' => 'Maksimal ' . self::MAX_ITEMS . ' kategori dalam satu pengajuan.'];
        }

        $items = [];
        $seenCategories = [];
        $estimatedPoints = 0;

        foreach ($rawItems as $rawItem) {
            if (!is_array($rawItem)) {
                return ['ok' => false, 'error' => 'Format item pengajuan tidak valid.'];
            }
            $categoryId = (int) ($rawItem['category_id'] ?? 0);
            $category = $categoryId > 0 ? WasteCategory::find($categoryId) : null;
            if ($category === null) {
                return ['ok' => false, 'error' => 'Kategori sampah yang dipilih tidak ditemukan.'];
            }
            if ((int) $category['is_active'] !== 1) {
                return ['ok' => false, 'error' => 'Kategori "' . $category['name'] . '" sedang nonaktif dan tidak dapat dipilih.'];
            }
            if (in_array($categoryId, $seenCategories, true)) {
                return ['ok' => false, 'error' => 'Kategori "' . $category['name'] . '" dipilih lebih dari sekali dalam satu pengajuan.'];
            }

            // Kategori wajib diterima (aktif) di lokasi penerima tujuan; tarif diambil dari database.
            $accepted = WasteBankCategory::acceptedRate($bankId, $categoryId);
            if ($accepted === null) {
                return ['ok' => false, 'error' => 'Kategori "' . $category['name'] . '" tidak diterima di ' . $bank['name'] . '.'];
            }

            $rawWeight = $rawItem['estimated_weight'] ?? '';
            if (!is_scalar($rawWeight) || !is_numeric(trim((string) $rawWeight))) {
                return ['ok' => false, 'error' => 'Perkiraan berat/jumlah untuk "' . $category['name'] . '" harus berupa angka.'];
            }
            $weight = round((float) trim((string) $rawWeight), 2);
            if ($weight < self::MIN_WEIGHT || $weight > self::MAX_WEIGHT) {
                return ['ok' => false, 'error' => 'Perkiraan berat/jumlah untuk "' . $category['name'] . '" harus lebih dari 0 dan maksimal 1000.'];
            }

            $seenCategories[] = $categoryId;
            $rate = (string) $accepted['eco_points_per_unit'];
            $estimatedPoints += PointService::calculatePoints((string) $weight, $rate);

            $items[] = [
                'category_id' => $categoryId,
                'category_name' => (string) $category['name'],
                'unit' => (string) $category['unit'],
                'estimated_weight' => $weight,
                'points_per_unit' => $rate,
            ];
        }

        $note = trim((string) ($data['note'] ?? ''));
        if (mb_strlen($note) > 255) {
            return ['ok' => false, 'error' => 'Catatan maksimal 255 karakter.'];
        }

        // Simpan foto dulu (jika ada) sebelum transaksi database.
        $photoPath = null;
        if ($photoFile !== null && (int) ($photoFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $upload = Upload::storeImage($photoFile, 'deposits');
            if (!($upload['ok'] ?? false)) {
                return ['ok' => false, 'error' => (string) ($upload['error'] ?? 'Foto gagal diunggah.')];
            }
            $photoPath = (string) $upload['path'];
        }

        try {
            $submissionId = Database::transaction(static function () use ($userId, $bankId, $receiverId, $items, $note, $photoPath, $estimatedPoints, $ip): int {
                $id = WasteSubmission::create([
                    'user_id' => $userId,
                    'bank_id' => $bankId,
                    'receiver_id' => $receiverId,
                    'note' => $note !== '' ? $note : null,
                    'photo_path' => $photoPath,
                    'estimated_points' => $estimatedPoints,
                    'is_demo' => 0,
                ]);

                foreach ($items as $item) {
                    WasteSubmissionItem::create([
                        'submission_id' => $id,
                        'category_id' => $item['category_id'],
                        'unit' => $item['unit'],
                        'estimated_weight' => $item['estimated_weight'],
                        'points_per_unit' => $item['points_per_unit'],
                    ]);
                }

                AuditLog::record($userId, 'submission.created', 'waste_submission', $id, [
                    'bank_id' => $bankId,
                    'receiver_id' => $receiverId,
                    'item_count' => count($items),
                    'estimated_points' => $estimatedPoints,
                    'has_photo' => $photoPath !== null,
                ], $ip);

                return $id;
            });
        } catch (Throwable $e) {
            // Jangan tinggalkan file yatim jika penyimpanan database gagal.
            if ($photoPath !== null) {
                $absolute = BASE_PATH . '/public' . $photoPath;
                if (is_file($absolute)) {
                    @unlink($absolute);
                }
            }
            throw $e;
        }

        return ['ok' => true, 'submission_id' => $submissionId];
    }

    /**
     * Setujui pengajuan pending: Penerima tujuan memasukkan berat aktual setiap item.
     * Status pending -> approved. Koin BELUM diberikan pada tahap ini.
     *
     * @param array<int|string, mixed> $actualWeights map item_id => berat aktual
     * @return array{ok: true, user_id: int}|array{ok: false, error: string, status?: int}
     */
    public function approve(int $submissionId, int $penerimaId, array $actualWeights, string $ip = '0.0.0.0'): array
    {
        try {
            return Database::transaction(static function () use ($submissionId, $penerimaId, $actualWeights, $ip): array {
                $submission = WasteSubmission::findForUpdate($submissionId);
                if ($submission === null) {
                    return ['ok' => false, 'status' => 404, 'error' => 'Pengajuan setoran tidak ditemukan.'];
                }
                if ((int) ($submission['receiver_id'] ?? 0) !== $penerimaId) {
                    return ['ok' => false, 'status' => 403, 'error' => 'Hanya penerima tujuan yang dapat memverifikasi pengajuan ini.'];
                }
                if ((string) $submission['status'] !== WasteSubmission::STATUS_PENDING) {
                    return ['ok' => false, 'error' => 'Pengajuan sudah diverifikasi sebelumnya dan tidak dapat diubah.'];
                }

                $items = WasteSubmissionItem::forUpdate($submissionId);
                if ($items === []) {
                    return ['ok' => false, 'error' => 'Pengajuan tidak memiliki item sampah.'];
                }

                $normalized = [];
                $weightsLog = [];
                foreach ($items as $item) {
                    $itemId = (int) $item['id'];
                    $raw = $actualWeights[$itemId] ?? $actualWeights[(string) $itemId] ?? null;
                    if ($raw === null || !is_scalar($raw) || trim((string) $raw) === '') {
                        return ['ok' => false, 'error' => 'Berat aktual untuk semua kategori wajib diisi.'];
                    }
                    $raw = trim((string) $raw);
                    if (!is_numeric($raw)) {
                        return ['ok' => false, 'error' => 'Berat aktual harus berupa angka.'];
                    }
                    $weight = round((float) $raw, 2);
                    if ($weight < self::MIN_WEIGHT || $weight > self::MAX_WEIGHT) {
                        return ['ok' => false, 'error' => 'Berat aktual harus lebih dari 0 dan maksimal 1000.'];
                    }
                    $normalized[$itemId] = $weight;
                    $weightsLog[$itemId] = $weight;
                }

                foreach ($normalized as $itemId => $weight) {
                    WasteSubmissionItem::setActualWeight($itemId, $weight);
                }

                if (!WasteSubmission::markApproved($submissionId, $penerimaId)) {
                    return ['ok' => false, 'error' => 'Status pengajuan berubah; muat ulang halaman.'];
                }

                AuditLog::record($penerimaId, 'submission.approved', 'waste_submission', $submissionId, [
                    'user_id' => (int) $submission['user_id'],
                    'actual_weights' => $weightsLog,
                ], $ip);

                return ['ok' => true, 'user_id' => (int) $submission['user_id']];
            });
        } catch (PDOException $e) {
            if (in_array((string) $e->getCode(), ['23000', '23505'], true)) {
                return ['ok' => false, 'error' => 'Pengajuan sudah diverifikasi sebelumnya.'];
            }
            throw $e;
        }
    }

    /**
     * Tolak pengajuan pending. Alasan wajib 5-255 karakter, tanpa koin.
     *
     * @return array{ok: true, user_id: int}|array{ok: false, error: string, status?: int}
     */
    public function reject(int $submissionId, int $penerimaId, string $reason, string $ip = '0.0.0.0'): array
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 255) {
            return ['ok' => false, 'error' => 'Alasan penolakan wajib diisi dengan 5-255 karakter.'];
        }

        return Database::transaction(static function () use ($submissionId, $penerimaId, $reason, $ip): array {
            $submission = WasteSubmission::findForUpdate($submissionId);
            if ($submission === null) {
                return ['ok' => false, 'status' => 404, 'error' => 'Pengajuan setoran tidak ditemukan.'];
            }
            if ((int) ($submission['receiver_id'] ?? 0) !== $penerimaId) {
                return ['ok' => false, 'status' => 403, 'error' => 'Hanya penerima tujuan yang dapat menolak pengajuan ini.'];
            }
            if ((string) $submission['status'] !== WasteSubmission::STATUS_PENDING) {
                return ['ok' => false, 'error' => 'Hanya pengajuan yang masih menunggu verifikasi yang dapat ditolak.'];
            }

            if (!WasteSubmission::markRejected($submissionId, $penerimaId, $reason)) {
                return ['ok' => false, 'error' => 'Status pengajuan berubah; muat ulang halaman.'];
            }

            AuditLog::record($penerimaId, 'submission.rejected', 'waste_submission', $submissionId, [
                'user_id' => (int) $submission['user_id'],
                'reason' => $reason,
            ], $ip);

            return ['ok' => true, 'user_id' => (int) $submission['user_id']];
        });
    }

    /**
     * Selesaikan pengajuan approved: hitung koin dari berat aktual x tarif snapshot item,
     * catat buku besar + saldo koin penerima, tandai completed, seluruhnya dalam satu transaksi.
     * Koin tidak dapat diberikan dua kali (status final + unique index referensi).
     *
     * @return array{ok: true, points_awarded: int, balance_after: int, user_id: int}|array{ok: false, error: string, status?: int}
     */
    public function complete(int $submissionId, int $penerimaId, string $ip = '0.0.0.0'): array
    {
        try {
            return Database::transaction(static function () use ($submissionId, $penerimaId, $ip): array {
                $pdo = Database::connection();
                $submission = WasteSubmission::findForUpdate($submissionId);
                if ($submission === null) {
                    return ['ok' => false, 'status' => 404, 'error' => 'Pengajuan setoran tidak ditemukan.'];
                }
                if ((int) ($submission['receiver_id'] ?? 0) !== $penerimaId) {
                    return ['ok' => false, 'status' => 403, 'error' => 'Hanya penerima tujuan yang dapat menyelesaikan pengajuan ini.'];
                }

                $status = (string) $submission['status'];
                if ($status !== WasteSubmission::STATUS_APPROVED) {
                    $error = match ($status) {
                        WasteSubmission::STATUS_PENDING => 'Setujui pengajuan dan masukkan berat aktual terlebih dahulu sebelum menyelesaikan.',
                        WasteSubmission::STATUS_COMPLETED => 'Pengajuan sudah selesai dan koin sudah diberikan.',
                        WasteSubmission::STATUS_REJECTED => 'Pengajuan yang ditolak tidak dapat diselesaikan.',
                        default => 'Status pengajuan tidak valid untuk diselesaikan.',
                    };
                    return ['ok' => false, 'error' => $error];
                }

                $items = WasteSubmissionItem::forUpdate($submissionId);
                if ($items === []) {
                    return ['ok' => false, 'error' => 'Pengajuan tidak memiliki item sampah.'];
                }

                $award = PointService::awardSubmissionReward($pdo, $submission, $items, $penerimaId, $ip);
                if (!($award['ok'] ?? false)) {
                    return ['ok' => false, 'error' => (string) ($award['error'] ?? 'Gagal memberikan koin pengajuan.')];
                }

                $points = (int) ($award['amount'] ?? 0);
                foreach ($items as $item) {
                    $itemPoints = PointService::calculatePoints(
                        (string) $item['actual_weight'],
                        (string) $item['points_per_unit']
                    );
                    WasteSubmissionItem::setPointsAwarded((int) $item['id'], $itemPoints);
                }

                if (!WasteSubmission::markCompleted($submissionId, $penerimaId, $points)) {
                    return ['ok' => false, 'error' => 'Status pengajuan berubah; muat ulang halaman.'];
                }

                AuditLog::record($penerimaId, 'submission.completed', 'waste_submission', $submissionId, [
                    'user_id' => (int) $submission['user_id'],
                    'points_awarded' => $points,
                    'balance_after' => (int) ($award['balance_after'] ?? 0),
                    'item_count' => count($items),
                ], $ip);

                return [
                    'ok' => true,
                    'points_awarded' => $points,
                    'balance_after' => (int) ($award['balance_after'] ?? 0),
                    'user_id' => (int) $submission['user_id'],
                ];
            });
        } catch (PDOException $e) {
            if (in_array((string) $e->getCode(), ['23000', '23505'], true)) {
                return ['ok' => false, 'error' => 'Koin untuk pengajuan ini sudah pernah diberikan.'];
            }
            throw $e;
        }
    }
}
