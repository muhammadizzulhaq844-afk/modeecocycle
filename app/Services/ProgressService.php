<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\LearningProgress;
use App\Models\Quiz;

/**
 * Layanan pencatatan progres pembelajaran.
 * Hanya mencatat progres untuk role siswa dan masyarakat.
 */
final class ProgressService
{
    public static function isLearner(string $roleName): bool
    {
        return in_array($roleName, ['siswa', 'masyarakat'], true);
    }

    public function recordView(int $userId, string $roleName, int $moduleId): void
    {
        if (!self::isLearner($roleName)) {
            return;
        }
        LearningProgress::markViewed($userId, $moduleId);
    }

    /**
     * Tandai modul selesai secara manual (hanya untuk modul tanpa kuis terbit).
     *
     * @return array{ok: bool, error?: string}
     */
    public function markModuleComplete(int $userId, string $roleName, int $moduleId): array
    {
        if (!self::isLearner($roleName)) {
            return ['ok' => false, 'error' => 'Akun admin/guru hanya dapat melakukan pratinjau materi.'];
        }

        $publishedQuizzes = Quiz::byModule($moduleId, true);
        if ($publishedQuizzes !== []) {
            return ['ok' => false, 'error' => 'Modul ini memiliki kuis. Selesaikan kuis untuk menandai materi selesai.'];
        }

        LearningProgress::markCompleted($userId, $moduleId);
        return ['ok' => true];
    }
}
