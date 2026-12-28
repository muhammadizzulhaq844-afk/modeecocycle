<?php
$paginationBaseUrl = '/admin/audit-logs';
$paginationQuery = [
    'q' => (string) ($filters['q'] ?? ''),
    'action' => (string) ($filters['action'] ?? ''),
];
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Audit Log</h1>
        <p class="text-secondary mb-0">Riwayat aksi penting: login, perubahan pengguna, verifikasi setoran, dan publikasi konten.</p>
    </div>
    <a href="<?= e(url('/admin/analytics')) ?>" class="btn btn-outline-success btn-sm align-self-start align-self-md-center">Lihat Analitik</a>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="get" action="<?= e(url('/admin/audit-logs')) ?>" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label for="auditQ" class="form-label small text-muted mb-1">Cari aksi, entitas, atau pelaku</label>
                <input type="search" class="form-control" id="auditQ" name="q"
                       value="<?= e($filters['q'] ?? '') ?>" placeholder="Contoh: deposit atau admin">
            </div>
            <div class="col-sm-6 col-md-4">
                <label for="auditAction" class="form-label small text-muted mb-1">Aksi</label>
                <select class="form-select" id="auditAction" name="action">
                    <option value="">Semua aksi</option>
                    <?php foreach ($actions as $action): ?>
                        <option value="<?= e($action) ?>"<?= ($filters['action'] ?? '') === $action ? ' selected' : '' ?>>
                            <?= e($action) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-6 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-success flex-grow-1">Filter</button>
                <a href="<?= e(url('/admin/audit-logs')) ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead class="table-light">
            <tr>
                <th scope="col">Waktu</th>
                <th scope="col">Pelaku</th>
                <th scope="col">Aksi</th>
                <th scope="col">Entitas</th>
                <th scope="col">Detail</th>
                <th scope="col">IP</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($logs === []): ?>
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">Belum ada audit log yang sesuai.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($logs as $log): ?>
                    <?php
                    $meta = null;
                    if (($log['metadata'] ?? null) !== null && $log['metadata'] !== '') {
                        $decoded = json_decode((string) $log['metadata'], true);
                        if (is_array($decoded)) {
                            $meta = $decoded;
                        }
                    }
                    $metaParts = [];
                    if ($meta !== null) {
                        foreach ($meta as $key => $value) {
                            $text = is_scalar($value) ? (string) $value : (string) json_encode($value, JSON_UNESCAPED_UNICODE);
                            if (strlen($text) > 80) {
                                $text = substr($text, 0, 77) . '...';
                            }
                            $metaParts[] = $key . '=' . $text;
                        }
                    }
                    $metaText = implode(', ', $metaParts);
                    ?>
                    <tr>
                        <td class="text-nowrap text-muted"><?= e(format_datetime($log['created_at'] ?? null)) ?></td>
                        <td>
                            <?php if (($log['actor_name'] ?? null) !== null): ?>
                                <div class="fw-semibold"><?= e($log['actor_name']) ?></div>
                                <div class="text-muted text-break"><?= e($log['actor_email'] ?? '') ?></div>
                            <?php else: ?>
                                <span class="text-muted">Sistem / publik</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge text-bg-light border font-monospace"><?= e($log['action']) ?></span></td>
                        <td class="text-nowrap">
                            <?php if (($log['entity_type'] ?? null) !== null): ?>
                                <?= e($log['entity_type']) ?><?= ($log['entity_id'] ?? null) !== null ? ' #' . e($log['entity_id']) : '' ?>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-muted text-break" style="max-width: 320px;"><?= e($metaText !== '' ? $metaText : '-') ?></td>
                        <td class="text-muted text-nowrap"><?= e($log['ip_address'] ?? '-') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white border-0 pt-2 pb-3">
        <?php require BASE_PATH . '/app/Views/partials/pagination.php'; ?>
    </div>
</div>
