<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Models\AuditLog;
use Throwable;

/**
 * Pencatat audit log. Kegagalan audit tidak boleh menghentikan alur utama.
 */
final class AuditService
{
    /**
     * @param array<string, mixed> $metadata
     */
    public static function log(
        string $action,
        ?string $entityType = null,
        ?int $entityId = null,
        array $metadata = [],
        ?int $userId = null
    ): void {
        try {
            $actorId = $userId ?? Auth::id();
            $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
            AuditLog::record($actorId, $action, $entityType, $entityId, $metadata, $ip);
        } catch (Throwable $e) {
            error_log('Audit log gagal: ' . $e->getMessage());
        }
    }
}
