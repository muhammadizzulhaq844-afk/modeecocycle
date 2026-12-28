<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\User;
use App\Models\WasteSubmission;
use DateTimeImmutable;
use PDO;

/**
 * Analitik lingkungan dari data nyata.
 * Semua angka dihitung dengan query database; data demo dikecualikan secara default.
 * "Setoran disetujui/selesai" pada Tahap 4 berarti pengajuan berstatus completed (poin sudah diberikan).
 */
final class AnalyticsService
{
    public const DEFAULT_RANGE_DAYS = 30;

    /**
     * Validasi rentang tanggal Y-m-d. Jika tidak valid, pakai default 30 hari terakhir.
     *
     * @return array{from: string, to: string}
     */
    public static function resolveDateRange(mixed $from, mixed $to): array
    {
        $today = new DateTimeImmutable('today');
        $defaultTo = $today->format('Y-m-d');
        $defaultFrom = $today->modify('-' . (self::DEFAULT_RANGE_DAYS - 1) . ' days')->format('Y-m-d');

        $fromDate = self::parseDate($from);
        $toDate = self::parseDate($to);

        if ($fromDate === null && $toDate === null) {
            return ['from' => $defaultFrom, 'to' => $defaultTo];
        }
        if ($fromDate === null) {
            $fromDate = $toDate->modify('-' . (self::DEFAULT_RANGE_DAYS - 1) . ' days');
        }
        if ($toDate === null) {
            $toDate = $today;
        }
        if ($fromDate > $toDate) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }

        return ['from' => $fromDate->format('Y-m-d'), 'to' => $toDate->format('Y-m-d')];
    }

    private static function parseDate(mixed $value): ?DateTimeImmutable
    {
        if (!is_string($value)) {
            return null;
        }
        $value = trim($value);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            return null;
        }
        return $date;
    }

    /**
     * Ringkasan dashboard admin (semua waktu, bukan rentang tanggal).
     *
     * @return array<string, mixed>
     */
    public function dashboard(bool $includeDemo = false): array
    {
        $pdo = Database::connection();
        $demo = $includeDemo ? 1 : 0;
        $roleCounts = User::countsByRole($includeDemo);

        $submissionStmt = $pdo->prepare(
            "SELECT COUNT(*) AS completed_count, COALESCE(SUM(points_awarded), 0) AS total_points
             FROM waste_submissions
             WHERE status = 'completed' AND (is_demo = 0 OR ? = 1)"
        );
        $submissionStmt->execute([$demo]);
        $submissionRow = $submissionStmt->fetch() ?: [];

        $weightStmt = $pdo->prepare(
            "SELECT COALESCE(SUM(CASE WHEN i.unit = 'kg' THEN i.actual_weight ELSE 0 END), 0) AS total_weight_kg,
                    COALESCE(SUM(CASE WHEN i.unit = 'item' THEN i.actual_weight ELSE 0 END), 0) AS total_item_quantity,
                    COALESCE(SUM(CASE WHEN i.unit = 'liter' THEN i.actual_weight ELSE 0 END), 0) AS total_liter_quantity
             FROM waste_submission_items i
             JOIN waste_submissions s ON s.id = i.submission_id
             WHERE s.status = 'completed' AND (s.is_demo = 0 OR ? = 1)"
        );
        $weightStmt->execute([$demo]);
        $weightRow = $weightStmt->fetch() ?: [];

        $depositorStmt = $pdo->prepare(
            "SELECT COUNT(DISTINCT s.user_id)
             FROM waste_submissions s
             JOIN users u ON u.id = s.user_id
             WHERE s.status = 'completed' AND (s.is_demo = 0 OR ? = 1) AND (u.is_demo = 0 OR ? = 1)"
        );
        $depositorStmt->execute([$demo, $demo]);

        $moduleStmt = $pdo->prepare(
            'SELECT COUNT(*) FROM learning_modules WHERE is_published = 1 AND (is_demo = 0 OR ? = 1)'
        );
        $moduleStmt->execute([$demo]);

        $quizStmt = $pdo->prepare(
            'SELECT COUNT(*) FROM quizzes q
             JOIN learning_modules m ON m.id = q.module_id
             WHERE q.is_published = 1 AND (q.is_demo = 0 OR ? = 1) AND (m.is_demo = 0 OR ? = 1)'
        );
        $quizStmt->execute([$demo, $demo]);

        $recentPending = WasteSubmission::paginateAdmin(['status' => 'pending'], 1, 5)['items'];

        return [
            'role_counts' => $roleCounts,
            'active_users' => array_sum($roleCounts),
            'pending_deposits' => WasteSubmission::pendingCount($includeDemo),
            'approved_deposits' => (int) ($submissionRow['completed_count'] ?? 0),
            'total_points_awarded' => (int) ($submissionRow['total_points'] ?? 0),
            'total_weight_kg' => round((float) ($weightRow['total_weight_kg'] ?? 0), 2),
            'total_item_quantity' => round((float) ($weightRow['total_item_quantity'] ?? 0), 2),
            'total_liter_quantity' => round((float) ($weightRow['total_liter_quantity'] ?? 0), 2),
            'active_depositors' => (int) $depositorStmt->fetchColumn(),
            'published_modules' => (int) $moduleStmt->fetchColumn(),
            'published_quizzes' => (int) $quizStmt->fetchColumn(),
            'recent_pending' => $recentPending,
        ];
    }

    /**
     * Ringkasan angka utama untuk rentang tanggal tertentu.
     *
     * @return array<string, mixed>
     */
    public function summary(string $from, string $to, bool $includeDemo = false): array
    {
        $pdo = Database::connection();
        $demo = $includeDemo ? 1 : 0;
        [$fromTs, $toTs] = $this->rangeTimestamps($from, $to);

        $roleCounts = User::countsByRole($includeDemo);

        $submissionStmt = $pdo->prepare(
            "SELECT COUNT(*) AS completed_count, COALESCE(SUM(points_awarded), 0) AS total_points
             FROM waste_submissions
             WHERE status = 'completed' AND completed_at BETWEEN ? AND ? AND (is_demo = 0 OR ? = 1)"
        );
        $submissionStmt->execute([$fromTs, $toTs, $demo]);
        $submissionRow = $submissionStmt->fetch() ?: [];

        $weightStmt = $pdo->prepare(
            "SELECT COALESCE(SUM(CASE WHEN i.unit = 'kg' THEN i.actual_weight ELSE 0 END), 0) AS total_weight_kg,
                    COALESCE(SUM(CASE WHEN i.unit = 'item' THEN i.actual_weight ELSE 0 END), 0) AS total_item_quantity,
                    COALESCE(SUM(CASE WHEN i.unit = 'liter' THEN i.actual_weight ELSE 0 END), 0) AS total_liter_quantity
             FROM waste_submission_items i
             JOIN waste_submissions s ON s.id = i.submission_id
             WHERE s.status = 'completed' AND s.completed_at BETWEEN ? AND ? AND (s.is_demo = 0 OR ? = 1)"
        );
        $weightStmt->execute([$fromTs, $toTs, $demo]);
        $weightRow = $weightStmt->fetch() ?: [];

        $depositorStmt = $pdo->prepare(
            "SELECT COUNT(DISTINCT s.user_id)
             FROM waste_submissions s
             JOIN users u ON u.id = s.user_id
             WHERE s.status = 'completed' AND s.completed_at BETWEEN ? AND ?
               AND (s.is_demo = 0 OR ? = 1) AND (u.is_demo = 0 OR ? = 1)"
        );
        $depositorStmt->execute([$fromTs, $toTs, $demo, $demo]);

        $moduleStmt = $pdo->prepare(
            'SELECT COUNT(*) FROM learning_modules WHERE is_published = 1 AND (is_demo = 0 OR ? = 1)'
        );
        $moduleStmt->execute([$demo]);

        $quizStmt = $pdo->prepare(
            'SELECT COUNT(*) FROM quizzes q
             JOIN learning_modules m ON m.id = q.module_id
             WHERE q.is_published = 1 AND (q.is_demo = 0 OR ? = 1) AND (m.is_demo = 0 OR ? = 1)'
        );
        $quizStmt->execute([$demo, $demo]);

        return [
            'role_counts' => $roleCounts,
            'active_users' => array_sum($roleCounts),
            'pending_deposits' => WasteSubmission::pendingCount($includeDemo),
            'approved_deposits' => (int) ($submissionRow['completed_count'] ?? 0),
            'total_points' => (int) ($submissionRow['total_points'] ?? 0),
            'total_weight_kg' => round((float) ($weightRow['total_weight_kg'] ?? 0), 2),
            'total_item_quantity' => round((float) ($weightRow['total_item_quantity'] ?? 0), 2),
            'total_liter_quantity' => round((float) ($weightRow['total_liter_quantity'] ?? 0), 2),
            'active_depositors' => (int) $depositorStmt->fetchColumn(),
            'published_modules' => (int) $moduleStmt->fetchColumn(),
            'published_quizzes' => (int) $quizStmt->fetchColumn(),
        ];
    }

    /**
     * Total sampah terverifikasi (berat aktual) per kategori dari pengajuan completed.
     * Tidak menjumlahkan satuan berbeda: dikelompokkan per kategori dengan satuan masing-masing.
     *
     * @return array<int, array<string, mixed>>
     */
    public function wasteByCategory(string $from, string $to, bool $includeDemo = false): array
    {
        $pdo = Database::connection();
        [$fromTs, $toTs] = $this->rangeTimestamps($from, $to);

        $stmt = $pdo->prepare(
            "SELECT c.id AS category_id, c.name AS category_name, c.unit,
                    COALESCE(SUM(CASE WHEN s.id IS NOT NULL THEN i.actual_weight ELSE 0 END), 0) AS total_quantity,
                    COALESCE(SUM(CASE WHEN s.id IS NOT NULL THEN i.points_awarded ELSE 0 END), 0) AS total_points,
                    COUNT(DISTINCT s.id) AS deposit_count
             FROM waste_categories c
             LEFT JOIN waste_submission_items i ON i.category_id = c.id
             LEFT JOIN waste_submissions s
                    ON s.id = i.submission_id
                   AND s.status = 'completed'
                   AND s.completed_at BETWEEN ? AND ?
                   AND (s.is_demo = 0 OR ? = 1)
             GROUP BY c.id, c.name, c.unit
             HAVING COUNT(DISTINCT s.id) > 0
             ORDER BY c.name ASC"
        );
        $stmt->execute([$fromTs, $toTs, $includeDemo ? 1 : 0]);

        $rows = [];
        foreach ($stmt->fetchAll() as $row) {
            $rows[] = [
                'category_id' => (int) $row['category_id'],
                'category_name' => (string) $row['category_name'],
                'unit' => (string) $row['unit'],
                'total_quantity' => round((float) $row['total_quantity'], 2),
                'total_points' => (int) $row['total_points'],
                'deposit_count' => (int) $row['deposit_count'],
            ];
        }
        return $rows;
    }

    /**
     * Tren bulanan pengajuan selesai, total poin, berat/volume, dan pengguna aktif menyetor.
     *
     * @return array<int, array<string, mixed>>
     */
    public function monthlyTrend(string $from, string $to, bool $includeDemo = false): array
    {
        $pdo = Database::connection();
        [$fromTs, $toTs] = $this->rangeTimestamps($from, $to);
        $demo = $includeDemo ? 1 : 0;
        $monthExpr = Database::isPostgres()
            ? "TO_CHAR(s.completed_at, 'YYYY-MM')"
            : "DATE_FORMAT(s.completed_at, '%Y-%m')";

        $stmt = $pdo->prepare(
            "SELECT $monthExpr AS month,
                    COUNT(*) AS deposit_count,
                    COUNT(DISTINCT s.user_id) AS active_users,
                    COALESCE(SUM(s.points_awarded), 0) AS total_points
             FROM waste_submissions s
             WHERE s.status = 'completed' AND s.completed_at BETWEEN ? AND ? AND (s.is_demo = 0 OR ? = 1)
             GROUP BY $monthExpr
             ORDER BY month ASC"
        );
        $stmt->execute([$fromTs, $toTs, $demo]);

        $itemsStmt = $pdo->prepare(
            "SELECT $monthExpr AS month,
                    COALESCE(SUM(CASE WHEN i.unit = 'kg' THEN i.actual_weight ELSE 0 END), 0) AS total_weight_kg,
                    COALESCE(SUM(CASE WHEN i.unit = 'item' THEN i.actual_weight ELSE 0 END), 0) AS total_item_quantity,
                    COALESCE(SUM(CASE WHEN i.unit = 'liter' THEN i.actual_weight ELSE 0 END), 0) AS total_liter_quantity
             FROM waste_submission_items i
             JOIN waste_submissions s ON s.id = i.submission_id
             WHERE s.status = 'completed' AND s.completed_at BETWEEN ? AND ? AND (s.is_demo = 0 OR ? = 1)
             GROUP BY $monthExpr"
        );
        $itemsStmt->execute([$fromTs, $toTs, $demo]);
        $itemsByMonth = [];
        foreach ($itemsStmt->fetchAll() as $row) {
            $itemsByMonth[(string) $row['month']] = $row;
        }

        $rows = [];
        foreach ($stmt->fetchAll() as $row) {
            $month = (string) $row['month'];
            $itemsRow = $itemsByMonth[$month] ?? [];
            $rows[] = [
                'month' => $month,
                'deposit_count' => (int) $row['deposit_count'],
                'active_users' => (int) $row['active_users'],
                'total_points' => (int) $row['total_points'],
                'total_weight_kg' => round((float) ($itemsRow['total_weight_kg'] ?? 0), 2),
                'total_item_quantity' => round((float) ($itemsRow['total_item_quantity'] ?? 0), 2),
                'total_liter_quantity' => round((float) ($itemsRow['total_liter_quantity'] ?? 0), 2),
            ];
        }
        return $rows;
    }

    /**
     * Performa bank sampah: perbandingan volume setoran dari pengajuan completed pada rentang tanggal.
     *
     * @return array<int, array<string, mixed>>
     */
    public function bankPerformance(string $from, string $to, bool $includeDemo = false): array
    {
        $pdo = Database::connection();
        [$fromTs, $toTs] = $this->rangeTimestamps($from, $to);
        $demo = $includeDemo ? 1 : 0;

        $stmt = $pdo->prepare(
            "SELECT b.id AS bank_id, b.name AS bank_name, b.city,
                    COUNT(DISTINCT s.id) AS deposit_count,
                    COUNT(DISTINCT s.user_id) AS depositor_count,
                    COALESCE(SUM(s.points_awarded), 0) AS total_points,
                    COALESCE(SUM(it.total_weight_kg), 0) AS total_weight_kg,
                    COALESCE(SUM(it.total_item_quantity), 0) AS total_item_quantity,
                    COALESCE(SUM(it.total_liter_quantity), 0) AS total_liter_quantity
             FROM waste_banks b
             JOIN waste_submissions s
                    ON s.bank_id = b.id
                   AND s.status = 'completed'
                   AND s.completed_at BETWEEN ? AND ?
                   AND (s.is_demo = 0 OR ? = 1)
             LEFT JOIN (
                    SELECT i.submission_id,
                           SUM(CASE WHEN i.unit = 'kg' THEN i.actual_weight ELSE 0 END) AS total_weight_kg,
                           SUM(CASE WHEN i.unit = 'item' THEN i.actual_weight ELSE 0 END) AS total_item_quantity,
                           SUM(CASE WHEN i.unit = 'liter' THEN i.actual_weight ELSE 0 END) AS total_liter_quantity
                    FROM waste_submission_items i
                    GROUP BY i.submission_id
             ) it ON it.submission_id = s.id
             GROUP BY b.id, b.name, b.city
             ORDER BY total_weight_kg DESC, deposit_count DESC, b.name ASC"
        );
        $stmt->execute([$fromTs, $toTs, $demo]);

        $rows = [];
        foreach ($stmt->fetchAll() as $row) {
            $rows[] = [
                'bank_id' => (int) $row['bank_id'],
                'bank_name' => (string) $row['bank_name'],
                'city' => (string) ($row['city'] ?? ''),
                'deposit_count' => (int) $row['deposit_count'],
                'depositor_count' => (int) $row['depositor_count'],
                'total_points' => (int) $row['total_points'],
                'total_weight_kg' => round((float) $row['total_weight_kg'], 2),
                'total_item_quantity' => round((float) $row['total_item_quantity'], 2),
                'total_liter_quantity' => round((float) $row['total_liter_quantity'], 2),
            ];
        }
        return $rows;
    }

    /**
     * Ringkasan dashboard guru untuk satu sekolah (baca saja, hanya siswa sekolah tersebut).
     *
     * @return array<string, mixed>
     */
    public function schoolOverview(int $schoolId, string $from, string $to): array
    {
        $pdo = Database::connection();
        [$fromTs, $toTs] = $this->rangeTimestamps($from, $to);

        $studentStmt = $pdo->prepare(
            "SELECT COUNT(*)
             FROM users u
             JOIN roles r ON r.id = u.role_id
             WHERE u.school_id = ? AND u.is_active = 1 AND r.name = 'siswa'"
        );
        $studentStmt->execute([$schoolId]);
        $studentCount = (int) $studentStmt->fetchColumn();

        $activeLearnersStmt = $pdo->prepare(
            "SELECT COUNT(*)
             FROM users u
             JOIN roles r ON r.id = u.role_id
             WHERE u.school_id = ? AND u.is_active = 1 AND r.name = 'siswa'
               AND (
                    EXISTS (
                        SELECT 1 FROM learning_progress lp
                        WHERE lp.user_id = u.id AND lp.last_viewed_at BETWEEN ? AND ?
                    )
                    OR EXISTS (
                        SELECT 1 FROM quiz_attempts qa
                        WHERE qa.user_id = u.id AND qa.status = 'submitted' AND qa.submitted_at BETWEEN ? AND ?
                    )
               )"
        );
        $activeLearnersStmt->execute([$schoolId, $fromTs, $toTs, $fromTs, $toTs]);
        $activeLearners = (int) $activeLearnersStmt->fetchColumn();

        $modulesStmt = $pdo->query('SELECT COUNT(*) FROM learning_modules WHERE is_published = 1');
        $totalModules = (int) ($modulesStmt === false ? 0 : $modulesStmt->fetchColumn());

        $progressStmt = $pdo->prepare(
            "SELECT COUNT(*) AS completed_modules,
                    COUNT(DISTINCT lp.user_id) AS students_with_progress
             FROM learning_progress lp
             JOIN learning_modules m ON m.id = lp.module_id AND m.is_published = 1
             JOIN users u ON u.id = lp.user_id
             JOIN roles r ON r.id = u.role_id
             WHERE u.school_id = ? AND u.is_active = 1 AND r.name = 'siswa' AND lp.status = 'completed'"
        );
        $progressStmt->execute([$schoolId]);
        $progressRow = $progressStmt->fetch() ?: [];
        $completedModules = (int) ($progressRow['completed_modules'] ?? 0);
        $averageProgress = ($studentCount > 0 && $totalModules > 0)
            ? round(($completedModules / ($studentCount * $totalModules)) * 100, 1)
            : 0.0;

        $depositStmt = $pdo->prepare(
            "SELECT COUNT(*) AS completed_deposits, COALESCE(SUM(s.points_awarded), 0) AS total_points
             FROM waste_submissions s
             JOIN users u ON u.id = s.user_id
             JOIN roles r ON r.id = u.role_id
             WHERE u.school_id = ? AND u.is_active = 1 AND r.name = 'siswa'
               AND s.status = 'completed' AND s.completed_at BETWEEN ? AND ?"
        );
        $depositStmt->execute([$schoolId, $fromTs, $toTs]);
        $depositRow = $depositStmt->fetch() ?: [];

        $weightStmt = $pdo->prepare(
            "SELECT COALESCE(SUM(CASE WHEN i.unit = 'kg' THEN i.actual_weight ELSE 0 END), 0) AS total_weight_kg,
                    COALESCE(SUM(CASE WHEN i.unit = 'item' THEN i.actual_weight ELSE 0 END), 0) AS total_item_quantity,
                    COALESCE(SUM(CASE WHEN i.unit = 'liter' THEN i.actual_weight ELSE 0 END), 0) AS total_liter_quantity
             FROM waste_submission_items i
             JOIN waste_submissions s ON s.id = i.submission_id
             JOIN users u ON u.id = s.user_id
             JOIN roles r ON r.id = u.role_id
             WHERE u.school_id = ? AND u.is_active = 1 AND r.name = 'siswa'
               AND s.status = 'completed' AND s.completed_at BETWEEN ? AND ?"
        );
        $weightStmt->execute([$schoolId, $fromTs, $toTs]);
        $weightRow = $weightStmt->fetch() ?: [];

        // Jumlah siswa yang aktif menyetor (completed) pada periode.
        $depositorsStmt = $pdo->prepare(
            "SELECT COUNT(DISTINCT s.user_id)
             FROM waste_submissions s
             JOIN users u ON u.id = s.user_id
             JOIN roles r ON r.id = u.role_id
             WHERE u.school_id = ? AND u.is_active = 1 AND r.name = 'siswa'
               AND s.status = 'completed' AND s.completed_at BETWEEN ? AND ?"
        );
        $depositorsStmt->execute([$schoolId, $fromTs, $toTs]);

        return [
            'student_count' => $studentCount,
            'active_learners' => $activeLearners,
            'total_published_modules' => $totalModules,
            'completed_modules' => $completedModules,
            'students_with_progress' => (int) ($progressRow['students_with_progress'] ?? 0),
            'average_progress' => $averageProgress,
            'completed_deposits' => (int) ($depositRow['completed_deposits'] ?? 0),
            'total_points' => (int) ($depositRow['total_points'] ?? 0),
            'total_weight_kg' => round((float) ($weightRow['total_weight_kg'] ?? 0), 2),
            'total_item_quantity' => round((float) ($weightRow['total_item_quantity'] ?? 0), 2),
            'total_liter_quantity' => round((float) ($weightRow['total_liter_quantity'] ?? 0), 2),
            'active_depositors' => (int) $depositorsStmt->fetchColumn(),
            'pending_deposits' => WasteSubmission::pendingCountBySchool($schoolId),
            'total_balance' => WasteSubmission::totalBalanceBySchool($schoolId),
        ];
    }

    /**
     * Peringkat aktivitas siswa di satu sekolah berdasarkan setoran selesai pada rentang tanggal.
     *
     * @return array<int, array<string, mixed>>
     */
    public function schoolStudentRanking(int $schoolId, string $from, string $to, int $limit = 10): array
    {
        $pdo = Database::connection();
        [$fromTs, $toTs] = $this->rangeTimestamps($from, $to);

        $stmt = $pdo->prepare(
            "SELECT u.id AS user_id, u.name, u.is_demo, c.name AS class_name,
                    COUNT(DISTINCT s.id) AS deposit_count,
                    COALESCE(SUM(s.points_awarded), 0) AS total_points,
                    COALESCE(SUM(it.total_weight_kg), 0) AS total_weight_kg,
                    COALESCE(SUM(it.total_item_quantity), 0) AS total_item_quantity,
                    COALESCE(SUM(it.total_liter_quantity), 0) AS total_liter_quantity,
                    MAX(s.completed_at) AS last_deposit_at
             FROM users u
             JOIN roles r ON r.id = u.role_id
             LEFT JOIN classes c ON c.id = u.class_id
             LEFT JOIN waste_submissions s
                    ON s.user_id = u.id
                   AND s.status = 'completed'
                   AND s.completed_at BETWEEN ? AND ?
             LEFT JOIN (
                    SELECT i.submission_id,
                           SUM(CASE WHEN i.unit = 'kg' THEN i.actual_weight ELSE 0 END) AS total_weight_kg,
                           SUM(CASE WHEN i.unit = 'item' THEN i.actual_weight ELSE 0 END) AS total_item_quantity,
                           SUM(CASE WHEN i.unit = 'liter' THEN i.actual_weight ELSE 0 END) AS total_liter_quantity
                    FROM waste_submission_items i
                    GROUP BY i.submission_id
             ) it ON it.submission_id = s.id
             WHERE u.school_id = ? AND u.is_active = 1 AND r.name = 'siswa'
             GROUP BY u.id, u.name, u.is_demo, c.name
             HAVING COUNT(DISTINCT s.id) > 0
             ORDER BY total_points DESC, total_weight_kg DESC, deposit_count DESC, u.name ASC
             LIMIT ?"
        );
        $stmt->bindValue(1, $fromTs);
        $stmt->bindValue(2, $toTs);
        $stmt->bindValue(3, $schoolId, PDO::PARAM_INT);
        $stmt->bindValue(4, max(1, min(100, $limit)), PDO::PARAM_INT);
        $stmt->execute();

        $rows = [];
        foreach ($stmt->fetchAll() as $row) {
            $rows[] = [
                'user_id' => (int) $row['user_id'],
                'name' => (string) $row['name'],
                'is_demo' => (int) $row['is_demo'],
                'class_name' => $row['class_name'] ?? null,
                'deposit_count' => (int) $row['deposit_count'],
                'total_points' => (int) $row['total_points'],
                'total_weight_kg' => round((float) $row['total_weight_kg'], 2),
                'total_item_quantity' => round((float) $row['total_item_quantity'], 2),
                'total_liter_quantity' => round((float) $row['total_liter_quantity'], 2),
                'last_deposit_at' => $row['last_deposit_at'] ?? null,
            ];
        }
        return $rows;
    }

    /**
     * Kontributor teratas berdasarkan total poin dari pengajuan selesai.
     *
     * @return array<int, array<string, mixed>>
     */
    public function topContributors(string $from, string $to, bool $includeDemo = false, int $limit = 5): array
    {
        $pdo = Database::connection();
        [$fromTs, $toTs] = $this->rangeTimestamps($from, $to);
        $demo = $includeDemo ? 1 : 0;

        $stmt = $pdo->prepare(
            "SELECT u.id, u.name, u.email, r.name AS role_name, u.is_demo,
                    SUM(s.points_awarded) AS total_points,
                    COUNT(s.id) AS deposit_count
             FROM waste_submissions s
             JOIN users u ON u.id = s.user_id
             JOIN roles r ON r.id = u.role_id
             WHERE s.status = 'completed'
               AND s.completed_at BETWEEN ? AND ?
               AND (s.is_demo = 0 OR ? = 1)
               AND (u.is_demo = 0 OR ? = 1)
             GROUP BY u.id, u.name, u.email, r.name, u.is_demo
             HAVING SUM(s.points_awarded) > 0
             ORDER BY total_points DESC, u.name ASC
             LIMIT ?"
        );
        $stmt->bindValue(1, $fromTs);
        $stmt->bindValue(2, $toTs);
        $stmt->bindValue(3, $demo, PDO::PARAM_INT);
        $stmt->bindValue(4, $demo, PDO::PARAM_INT);
        $stmt->bindValue(5, max(1, min(100, $limit)), PDO::PARAM_INT);
        $stmt->execute();

        $rows = [];
        foreach ($stmt->fetchAll() as $row) {
            $rows[] = [
                'user_id' => (int) $row['id'],
                'name' => (string) $row['name'],
                'email' => (string) $row['email'],
                'role_name' => (string) $row['role_name'],
                'is_demo' => (int) $row['is_demo'],
                'total_points' => (int) $row['total_points'],
                'deposit_count' => (int) $row['deposit_count'],
            ];
        }
        return $rows;
    }

    /**
     * Penyelesaian materi: proporsi materi terbit yang diselesaikan pengguna aktif
     * siswa/masyarakat pada rentang tanggal.
     *
     * @return array{completed: int, active_learners: int, total_modules: int, percentage: float}
     */
    public function learningCompletion(string $from, string $to, bool $includeDemo = false): array
    {
        $pdo = Database::connection();
        [$fromTs, $toTs] = $this->rangeTimestamps($from, $to);
        $demo = $includeDemo ? 1 : 0;

        $completedStmt = $pdo->prepare(
            "SELECT COUNT(*)
             FROM learning_progress lp
             JOIN learning_modules m ON m.id = lp.module_id
             JOIN users u ON u.id = lp.user_id
             JOIN roles r ON r.id = u.role_id
             WHERE lp.status = 'completed'
               AND m.is_published = 1
               AND u.is_active = 1
               AND r.name IN ('siswa', 'masyarakat')
               AND lp.completed_at BETWEEN ? AND ?
               AND (m.is_demo = 0 OR ? = 1)
               AND (u.is_demo = 0 OR ? = 1)"
        );
        $completedStmt->execute([$fromTs, $toTs, $demo, $demo]);
        $completed = (int) $completedStmt->fetchColumn();

        $learnersStmt = $pdo->prepare(
            "SELECT COUNT(*)
             FROM users u
             JOIN roles r ON r.id = u.role_id
             WHERE u.is_active = 1
               AND r.name IN ('siswa', 'masyarakat')
               AND (u.is_demo = 0 OR ? = 1)"
        );
        $learnersStmt->execute([$demo]);
        $activeLearners = (int) $learnersStmt->fetchColumn();

        $modulesStmt = $pdo->prepare(
            'SELECT COUNT(*) FROM learning_modules WHERE is_published = 1 AND (is_demo = 0 OR ? = 1)'
        );
        $modulesStmt->execute([$demo]);
        $totalModules = (int) $modulesStmt->fetchColumn();

        $percentage = 0.0;
        if ($activeLearners > 0 && $totalModules > 0) {
            $percentage = round(($completed / ($activeLearners * $totalModules)) * 100, 1);
        }

        return [
            'completed' => $completed,
            'active_learners' => $activeLearners,
            'total_modules' => $totalModules,
            'percentage' => $percentage,
        ];
    }

    /**
     * Statistik quiz: hanya attempt milik role siswa dan masyarakat (pratinjau admin/guru tidak dihitung).
     *
     * @return array{total_attempts: int, passed_attempts: int, avg_score: float, pass_rate: float}
     */
    public function quizStats(string $from, string $to, bool $includeDemo = false): array
    {
        $pdo = Database::connection();
        [$fromTs, $toTs] = $this->rangeTimestamps($from, $to);

        $stmt = $pdo->prepare(
            "SELECT COUNT(*) AS total_attempts,
                    COALESCE(SUM(CASE WHEN a.passed = 1 THEN 1 ELSE 0 END), 0) AS passed_attempts,
                    COALESCE(AVG(a.score), 0) AS avg_score
             FROM quiz_attempts a
             JOIN users u ON u.id = a.user_id
             JOIN roles r ON r.id = u.role_id
             WHERE a.status = 'submitted'
               AND r.name IN ('siswa', 'masyarakat')
               AND a.submitted_at BETWEEN ? AND ?
               AND (u.is_demo = 0 OR ? = 1)"
        );
        $stmt->execute([$fromTs, $toTs, $includeDemo ? 1 : 0]);
        $row = $stmt->fetch() ?: [];

        $total = (int) ($row['total_attempts'] ?? 0);
        $passed = (int) ($row['passed_attempts'] ?? 0);

        return [
            'total_attempts' => $total,
            'passed_attempts' => $passed,
            'avg_score' => round((float) ($row['avg_score'] ?? 0), 2),
            'pass_rate' => $total > 0 ? round(($passed / $total) * 100, 1) : 0.0,
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function rangeTimestamps(string $from, string $to): array
    {
        return [$from . ' 00:00:00', $to . ' 23:59:59'];
    }
}
