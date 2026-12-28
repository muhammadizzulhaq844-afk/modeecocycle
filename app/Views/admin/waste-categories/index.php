<?php
$paginationBaseUrl = '/admin/waste-categories';
$paginationQuery = [
    'q' => (string) ($filters['q'] ?? ''),
    'status' => (string) ($filters['status'] ?? ''),
];
$hasFilter = $paginationQuery['q'] !== '' || $paginationQuery['status'] !== '';
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center page-head mb-3">
    <div>
        <h1 class="h3 fw-bold mb-1 page-title">Kategori Sampah</h1>
        <p class="text-secondary mb-0 page-subtitle">Kelola kategori sampah, satuan, tarif poin eco, dan status aktif.</p>
    </div>
    <a href="<?= e(url('/admin/waste-categories/create')) ?>" class="btn btn-success btn-sm align-self-start align-self-md-center">
        + Tambah Kategori
    </a>
</div>

<div class="cat-summary mb-3">
    <span class="summary-chip"><span>Total kategori</span><strong><?= e($totalCount ?? 0) ?></strong></span>
    <span class="summary-chip summary-chip-active"><span>Kategori aktif</span><strong><?= e($activeCount ?? 0) ?></strong></span>
</div>

<div class="card border-0 shadow-sm filter-card mb-3">
    <div class="card-body">
        <form method="get" action="<?= e(url('/admin/waste-categories')) ?>" class="row g-2 align-items-end">
            <div class="col-12 col-lg-6">
                <label for="catQ" class="form-label text-muted">Cari kategori</label>
                <input type="search" class="form-control form-control-sm" id="catQ" name="q"
                       value="<?= e($filters['q'] ?? '') ?>" placeholder="Nama, slug, atau deskripsi (contoh: plastik, organik, B3)">
            </div>
            <div class="col-6 col-lg-3">
                <label for="catStatus" class="form-label text-muted">Status</label>
                <select class="form-select form-select-sm" id="catStatus" name="status">
                    <option value="">Semua status</option>
                    <option value="active"<?= ($filters['status'] ?? '') === 'active' ? ' selected' : '' ?>>Aktif</option>
                    <option value="inactive"<?= ($filters['status'] ?? '') === 'inactive' ? ' selected' : '' ?>>Nonaktif</option>
                </select>
            </div>
            <div class="col-6 col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-success btn-sm flex-grow-1">Filter</button>
                <a href="<?= e(url('/admin/waste-categories')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-0 pt-3 pb-2 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
        <h2 class="h6 fw-bold mb-0">Daftar Kategori</h2>
        <span class="small text-muted">
            <?= e($pagination['total'] ?? 0) ?> hasil<?= $hasFilter ? ' sesuai filter' : '' ?>
        </span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle table-admin">
            <thead>
            <tr>
                <th scope="col">Kategori</th>
                <th scope="col" class="d-none d-md-table-cell">Deskripsi</th>
                <th scope="col">Satuan</th>
                <th scope="col" class="text-end">Poin / satuan</th>
                <th scope="col">Status</th>
                <th scope="col" class="text-center">Dipakai</th>
                <th scope="col" class="text-end">Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($categories === []): ?>
                <tr>
                    <td colspan="7" class="text-center text-muted py-5">
                        <?= $hasFilter ? 'Tidak ada kategori sampah yang cocok dengan filter.' : 'Belum ada kategori sampah.' ?>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($categories as $cat): ?>
                    <?php
                    $catId = (int) $cat['id'];
                    $catName = (string) $cat['name'];
                    $isActive = (int) $cat['is_active'] === 1;
                    $usageCount = (int) ($cat['usage_count'] ?? 0);
                    $points = (float) $cat['eco_points_per_unit'];
                    ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= e($catName) ?></div>
                            <code class="cat-slug"><?= e($cat['slug']) ?></code>
                        </td>
                        <td class="d-none d-md-table-cell cat-desc">
                            <?= e(($cat['description'] ?? '') !== '' ? $cat['description'] : '-') ?>
                        </td>
                        <td>
                            <span class="badge text-bg-light border fw-normal"><?= e($cat['unit']) ?></span>
                        </td>
                        <td class="text-end text-nowrap">
                            <span class="fw-semibold"><?= e(number_format($points, 2)) ?></span>
                            <?php if ($points <= 0.0): ?>
                                <span class="points-zero">Tanpa poin</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge-status <?= $isActive ? 'badge-status-active' : 'badge-status-inactive' ?>">
                                <?= $isActive ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <td class="text-center">
                            <?php if ($usageCount > 0): ?>
                                <span class="fw-semibold"><?= e($usageCount) ?></span>
                                <span class="usage-note d-block">setoran</span>
                            <?php else: ?>
                                <span class="text-muted">0</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <div class="d-inline-flex align-items-center gap-1">
                                <a href="<?= e(url('/admin/waste-categories/' . $catId . '/edit')) ?>"
                                   class="btn btn-outline-success btn-sm">Edit</a>
                                <div class="dropdown">
                                    <button class="btn btn-outline-secondary btn-sm action-toggle" type="button"
                                            data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}'
                                            aria-expanded="false" aria-label="Tindakan lain untuk <?= e($catName) ?>">
                                        &vellip;
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end action-menu">
                                        <li>
                                            <form method="post" action="<?= e(url('/admin/waste-categories/' . $catId . '/toggle')) ?>"
                                                  data-confirm="<?= $isActive
                                                      ? 'Nonaktifkan kategori ' . $catName . '? Kategori nonaktif tidak dapat dipilih untuk setoran baru, tetapi riwayat lama tetap aman.'
                                                      : 'Aktifkan kembali kategori ' . $catName . '?' ?>">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="dropdown-item">
                                                    <?= $isActive ? 'Nonaktifkan kategori' : 'Aktifkan kategori' ?>
                                                </button>
                                            </form>
                                        </li>
                                        <li><hr class="dropdown-divider my-1"></li>
                                        <?php if ($usageCount > 0): ?>
                                            <li>
                                                <span class="dropdown-item-text small text-muted">
                                                    Hapus terkunci: dipakai pada <?= e($usageCount) ?> setoran.
                                                    Nonaktifkan saja agar riwayat tetap benar.
                                                </span>
                                            </li>
                                        <?php else: ?>
                                            <li>
                                                <form method="post" action="<?= e(url('/admin/waste-categories/' . $catId . '/delete')) ?>"
                                                      data-confirm="Hapus permanen kategori <?= e($catName) ?>? Tindakan ini tidak dapat dibatalkan.">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="dropdown-item text-danger">Hapus permanen</button>
                                                </form>
                                            </li>
                                        <?php endif; ?>
                                    </ul>
                                </div>
                            </div>
                        </td>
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
