<?php
/**
 * Komponen pagination reusable.
 * Variabel yang dibutuhkan:
 *   $pagination = ['page' => int, 'total_pages' => int, 'total' => int, 'per_page' => int]
 *   $paginationBaseUrl = string (path tujuan, mis. '/admin/users')
 *   $paginationQuery = array<string, string> (filter aktif yang dipertahankan)
 */
$page = (int) ($pagination['page'] ?? 1);
$totalPages = (int) ($pagination['total_pages'] ?? 1);
$total = (int) ($pagination['total'] ?? 0);
$query = is_array($paginationQuery ?? null) ? array_filter($paginationQuery, static fn ($v): bool => $v !== '') : [];

$buildUrl = static function (int $targetPage) use ($paginationBaseUrl, $query): string {
    $params = $query;
    $params['page'] = (string) $targetPage;
    return url($paginationBaseUrl) . '?' . http_build_query($params);
};
?>
<?php if ($totalPages > 1): ?>
    <nav aria-label="Navigasi halaman" class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mt-3">
        <div class="small text-muted">
            Halaman <strong><?= e($page) ?></strong> dari <strong><?= e($totalPages) ?></strong> (total <?= e($total) ?> data)
        </div>
        <ul class="pagination pagination-sm mb-0">
            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                <a class="page-link" href="<?= $page <= 1 ? '#' : e($buildUrl($page - 1)) ?>" tabindex="<?= $page <= 1 ? '-1' : '0' ?>">Sebelumnya</a>
            </li>
            <?php
            $start = max(1, $page - 2);
            $end = min($totalPages, $page + 2);
            for ($i = $start; $i <= $end; $i++):
            ?>
                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                    <a class="page-link" href="<?= e($buildUrl($i)) ?>"<?= $i === $page ? ' aria-current="page"' : '' ?>><?= e($i) ?></a>
                </li>
            <?php endfor; ?>
            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                <a class="page-link" href="<?= $page >= $totalPages ? '#' : e($buildUrl($page + 1)) ?>" tabindex="<?= $page >= $totalPages ? '-1' : '0' ?>">Berikutnya</a>
            </li>
        </ul>
    </nav>
<?php endif; ?>
