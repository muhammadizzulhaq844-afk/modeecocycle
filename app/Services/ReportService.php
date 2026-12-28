<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Laporan CSV admin dari data nyata ECOCYCLE.
 * Semua laporan memakai pengajuan berstatus completed dan menghormati filter tanggal serta opsi data demo.
 * Tidak mengekspor email, nomor telepon, hash kata sandi, atau token.
 */
final class ReportService
{
    public const TYPES = [
        'deposits' => 'Rekap Setoran Sampah',
        'categories' => 'Statistik Kategori Sampah',
        'users' => 'Aktivitas Pengguna',
        'points' => 'Rekap Eco Points',
    ];

    public const TYPE_SLUGS = [
        'deposits' => 'rekap-setoran',
        'categories' => 'statistik-kategori',
        'users' => 'aktivitas-pengguna',
        'points' => 'rekap-eco-points',
    ];

    /**
     * Cegah CSV formula injection pada sel teks.
     */
    public static function escapeCsvCell(mixed $value): mixed
    {
        if (is_int($value) || is_float($value)) {
            return $value;
        }
        $text = (string) ($value ?? '');
        $text = str_replace("\0", '', $text);
        $trimmed = ltrim($text);
        if ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $text;
        }
        return $text;
    }

    /**
     * Bangun CSV dengan BOM UTF-8 agar rapi dibuka di Excel.
     *
     * @param array<int, string> $columns
     * @param array<int, array<int, mixed>> $rows
     */
    public static function toCsv(array $columns, array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            return '';
        }
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, array_map([self::class, 'escapeCsvCell'], $columns));
        foreach ($rows as $row) {
            fputcsv($handle, array_map([self::class, 'escapeCsvCell'], $row));
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);
        return $csv === false ? '' : $csv;
    }

    public static function filename(string $type, string $from, string $to): string
    {
        $slug = self::TYPE_SLUGS[$type] ?? 'laporan';
        return 'ecocycle-' . $slug . '-' . $from . '_' . $to . '.csv';
    }

    /**
     * @return array{columns: array<int, string>, rows: array<int, array<int, mixed>>}
     */
    public function build(string $type, string $from, string $to, bool $includeDemo = false): array
    {
        return match ($type) {
            'deposits' => $this->deposits($from, $to, $includeDemo),
            'categories' => $this->categories($from, $to, $includeDemo),
            'users' => $this->users($from, $to, $includeDemo),
            'points' => $this->points($from, $to, $includeDemo),
            default => ['columns' => [], 'rows' => []],
        };
    }

    /**
     * @return array{columns: array<int, string>, rows: array<int, array<int, mixed>>}
     */
    private function deposits(string $from, string $to, bool $includeDemo): array
    {
        $pdo = Database::connection();
        [$fromTs, $toTs] = [$from . ' 00:00:00', $to . ' 23:59:59'];
        $demo = $includeDemo ? 1 : 0;

        $stmt = $pdo->prepare(
            "SELECT s.id, s.completed_at, s.is_demo, s.points_awarded,
                    u.name AS user_name, r.name AS role_name, sch.name AS school_name,
                    b.name AS bank_name, b.city AS bank_city,
                    (SELECT COUNT(*) FROM waste_submission_items i WHERE i.submission_id = s.id) AS item_count,
                    COALESCE(it.total_weight_kg, 0) AS total_weight_kg,
                    COALESCE(it.total_item_quantity, 0) AS total_item_quantity,
                    COALESCE(it.total_liter_quantity, 0) AS total_liter_quantity
             FROM waste_submissions s
             JOIN users u ON u.id = s.user_id
             JOIN roles r ON r.id = u.role_id
             JOIN waste_banks b ON b.id = s.bank_id
             LEFT JOIN schools sch ON sch.id = u.school_id
             LEFT JOIN (
                    SELECT i.submission_id,
                           SUM(CASE WHEN i.unit = 'kg' THEN i.actual_weight ELSE 0 END) AS total_weight_kg,
                           SUM(CASE WHEN i.unit = 'item' THEN i.actual_weight ELSE 0 END) AS total_item_quantity,
                           SUM(CASE WHEN i.unit = 'liter' THEN i.actual_weight ELSE 0 END) AS total_liter_quantity
                    FROM waste_submission_items i
                    GROUP BY i.submission_id
             ) it ON it.submission_id = s.id
             WHERE s.status = 'completed' AND s.completed_at BETWEEN ? AND ? AND (s.is_demo = 0 OR ? = 1)
             ORDER BY s.completed_at ASC, s.id ASC"
        );
        $stmt->execute([$fromTs, $toTs, $demo]);

        $rows = [];
        foreach ($stmt->fetchAll() as $row) {
            $rows[] = [
                (int) $row['id'],
                (string) $row['completed_at'],
                (string) $row['user_name'],
                $this->roleLabel((string) $row['role_name']),
                (string) ($row['school_name'] ?? '-'),
                (string) $row['bank_name'],
                (string) ($row['bank_city'] ?? '-'),
                (int) $row['item_count'],
                round((float) $row['total_weight_kg'], 2),
                round((float) $row['total_item_quantity'], 2),
                round((float) $row['total_liter_quantity'], 2),
                (int) $row['points_awarded'],
                (int) $row['is_demo'] === 1 ? 'Demo' : 'Nyata',
            ];
        }

        return [
            'columns' => [
                'ID Pengajuan', 'Tanggal Selesai', 'Penyetor', 'Peran', 'Sekolah', 'Bank Sampah', 'Kota Bank',
                'Jumlah Kategori', 'Berat (kg)', 'Jumlah (item)', 'Volume (liter)', 'Poin Eco', 'Sumber Data',
            ],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{columns: array<int, string>, rows: array<int, array<int, mixed>>}
     */
    private function categories(string $from, string $to, bool $includeDemo): array
    {
        $analytics = new AnalyticsService();
        $data = $analytics->wasteByCategory($from, $to, $includeDemo);

        $rows = [];
        foreach ($data as $row) {
            $rows[] = [
                (string) $row['category_name'],
                (string) $row['unit'],
                round((float) $row['total_quantity'], 2),
                (int) $row['deposit_count'],
                (int) $row['total_points'],
            ];
        }

        return [
            'columns' => ['Kategori', 'Satuan', 'Total Tercatat', 'Jumlah Setoran Selesai', 'Poin Eco'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{columns: array<int, string>, rows: array<int, array<int, mixed>>}
     */
    private function users(string $from, string $to, bool $includeDemo): array
    {
        $pdo = Database::connection();
        [$fromTs, $toTs] = [$from . ' 00:00:00', $to . ' 23:59:59'];
        $demo = $includeDemo ? 1 : 0;

        $depositStmt = $pdo->prepare(
            "SELECT s.user_id, COUNT(DISTINCT s.id) AS deposit_count,
                    COALESCE(SUM(s.points_awarded), 0) AS total_points,
                    COALESCE(SUM(it.total_weight_kg), 0) AS total_weight_kg,
                    COALESCE(SUM(it.total_item_quantity), 0) AS total_item_quantity,
                    COALESCE(SUM(it.total_liter_quantity), 0) AS total_liter_quantity
             FROM waste_submissions s
             JOIN users u ON u.id = s.user_id
             LEFT JOIN (
                    SELECT i.submission_id,
                           SUM(CASE WHEN i.unit = 'kg' THEN i.actual_weight ELSE 0 END) AS total_weight_kg,
                           SUM(CASE WHEN i.unit = 'item' THEN i.actual_weight ELSE 0 END) AS total_item_quantity,
                           SUM(CASE WHEN i.unit = 'liter' THEN i.actual_weight ELSE 0 END) AS total_liter_quantity
                    FROM waste_submission_items i
                    GROUP BY i.submission_id
             ) it ON it.submission_id = s.id
             WHERE s.status = 'completed' AND s.completed_at BETWEEN ? AND ?
               AND (s.is_demo = 0 OR ? = 1) AND (u.is_demo = 0 OR ? = 1)
             GROUP BY s.user_id"
        );
        $depositStmt->execute([$fromTs, $toTs, $demo, $demo]);
        $deposits = [];
        foreach ($depositStmt->fetchAll() as $row) {
            $deposits[(int) $row['user_id']] = $row;
        }

        $progressStmt = $pdo->prepare(
            "SELECT lp.user_id, COUNT(*) AS completed_modules
             FROM learning_progress lp
             JOIN learning_modules m ON m.id = lp.module_id AND m.is_published = 1
             JOIN users u ON u.id = lp.user_id
             WHERE lp.status = 'completed' AND lp.completed_at BETWEEN ? AND ?
               AND (m.is_demo = 0 OR ? = 1) AND (u.is_demo = 0 OR ? = 1)
             GROUP BY lp.user_id"
        );
        $progressStmt->execute([$fromTs, $toTs, $demo, $demo]);
        $progress = [];
        foreach ($progressStmt->fetchAll() as $row) {
            $progress[(int) $row['user_id']] = (int) $row['completed_modules'];
        }

        $quizStmt = $pdo->prepare(
            "SELECT qa.user_id, COUNT(*) AS attempt_count
             FROM quiz_attempts qa
             JOIN users u ON u.id = qa.user_id
             JOIN roles r ON r.id = u.role_id
             WHERE qa.status = 'submitted' AND qa.submitted_at BETWEEN ? AND ?
               AND r.name IN ('siswa', 'masyarakat')
               AND (u.is_demo = 0 OR ? = 1)
             GROUP BY qa.user_id"
        );
        $quizStmt->execute([$fromTs, $toTs, $demo]);
        $quiz = [];
        foreach ($quizStmt->fetchAll() as $row) {
            $quiz[(int) $row['user_id']] = (int) $row['attempt_count'];
        }

        $activeIds = array_values(array_unique(array_merge(
            array_keys($deposits),
            array_keys($progress),
            array_keys($quiz)
        )));
        if ($activeIds === []) {
            return [
                'columns' => [
                    'Nama Pengguna', 'Peran', 'Sekolah', 'Jumlah Setoran Selesai', 'Berat (kg)',
                    'Jumlah (item)', 'Volume (liter)', 'Poin Eco', 'Modul Selesai', 'Percobaan Kuis',
                ],
                'rows' => [],
            ];
        }

        $placeholders = implode(',', array_fill(0, count($activeIds), '?'));
        $userStmt = $pdo->prepare(
            "SELECT u.id, u.name, r.name AS role_name, sch.name AS school_name
             FROM users u
             JOIN roles r ON r.id = u.role_id
             LEFT JOIN schools sch ON sch.id = u.school_id
             WHERE u.id IN ($placeholders)
             ORDER BY u.name ASC, u.id ASC"
        );
        $userStmt->execute($activeIds);

        $rows = [];
        foreach ($userStmt->fetchAll() as $user) {
            $uid = (int) $user['id'];
            $dep = $deposits[$uid] ?? [];
            $rows[] = [
                (string) $user['name'],
                $this->roleLabel((string) $user['role_name']),
                (string) ($user['school_name'] ?? '-'),
                (int) ($dep['deposit_count'] ?? 0),
                round((float) ($dep['total_weight_kg'] ?? 0), 2),
                round((float) ($dep['total_item_quantity'] ?? 0), 2),
                round((float) ($dep['total_liter_quantity'] ?? 0), 2),
                (int) ($dep['total_points'] ?? 0),
                (int) ($progress[$uid] ?? 0),
                (int) ($quiz[$uid] ?? 0),
            ];
        }

        return [
            'columns' => [
                'Nama Pengguna', 'Peran', 'Sekolah', 'Jumlah Setoran Selesai', 'Berat (kg)',
                'Jumlah (item)', 'Volume (liter)', 'Poin Eco', 'Modul Selesai', 'Percobaan Kuis',
            ],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{columns: array<int, string>, rows: array<int, array<int, mixed>>}
     */
    private function points(string $from, string $to, bool $includeDemo): array
    {
        $pdo = Database::connection();
        [$fromTs, $toTs] = [$from . ' 00:00:00', $to . ' 23:59:59'];
        $demo = $includeDemo ? 1 : 0;

        $stmt = $pdo->prepare(
            "SELECT t.created_at, t.amount, t.balance_after, t.type, t.reference_type, t.reference_id,
                    t.description, u.name AS user_name, u.is_demo, r.name AS role_name
             FROM eco_point_transactions t
             JOIN users u ON u.id = t.user_id
             JOIN roles r ON r.id = u.role_id
             WHERE t.created_at BETWEEN ? AND ? AND (u.is_demo = 0 OR ? = 1)
             ORDER BY t.created_at ASC, t.id ASC"
        );
        $stmt->execute([$fromTs, $toTs, $demo]);

        $typeLabels = [
            'deposit_reward' => 'Hadiah Setoran',
            'quiz_reward' => 'Hadiah Kuis',
            'adjustment' => 'Penyesuaian',
        ];

        $rows = [];
        foreach ($stmt->fetchAll() as $row) {
            $reference = ($row['reference_type'] ?? '') !== ''
                ? (string) $row['reference_type'] . ' #' . (string) ($row['reference_id'] ?? '-')
                : '-';
            $rows[] = [
                (string) $row['created_at'],
                (string) $row['user_name'],
                $this->roleLabel((string) $row['role_name']),
                $typeLabels[(string) $row['type']] ?? (string) $row['type'],
                (int) $row['amount'],
                (int) $row['balance_after'],
                $reference,
                (string) $row['description'],
                (int) $row['is_demo'] === 1 ? 'Demo' : 'Nyata',
            ];
        }

        return [
            'columns' => [
                'Tanggal', 'Nama Pengguna', 'Peran', 'Jenis Transaksi', 'Jumlah Poin',
                'Saldo Setelah', 'Referensi', 'Keterangan', 'Sumber Data',
            ],
            'rows' => $rows,
        ];
    }

    private function roleLabel(string $role): string
    {
        return match ($role) {
            'admin' => 'Administrator',
            'guru' => 'Guru',
            'siswa' => 'Siswa',
            'masyarakat' => 'Masyarakat',
            default => ucfirst($role),
        };
    }
}
