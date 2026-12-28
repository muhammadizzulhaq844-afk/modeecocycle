<?php
$paginationBaseUrl = '/admin/materials';
$paginationQuery = [
    'q' => (string) ($filters['q'] ?? ''),
    'category' => (string) ($filters['category'] ?? ''),
    'status' => (string) ($filters['status'] ?? ''),
];
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Kelola Materi Edukasi</h1>
        <p class="text-secondary mb-0">Tambah, edit, terbitkan, atau kelola materi pembelajaran lingkungan dan kuisnya.</p>
    </div>
    <div class="d-flex flex-wrap gap-2 align-self-start align-self-md-center">
        <a href="<?= e(url('/admin/quizzes')) ?>" class="btn btn-outline-success">Kelola Kuis</a>
        <a href="<?= e(url('/admin/materials/create')) ?>" class="btn btn-success">+ Tambah Materi</a>
    </div>
</div>

<!-- Academy LMS inspired KPI strip -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl">
        <div class="admin-kpi-tile">
            <div class="fs-4 fw-bold text-success-emphasis"><?= e($summary['total']) ?></div>
            <div class="small text-muted">Total Materi</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl">
        <div class="admin-kpi-tile">
            <div class="fs-4 fw-bold text-success"><?= e($summary['published']) ?></div>
            <div class="small text-muted">Terbit</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl">
        <div class="admin-kpi-tile">
            <div class="fs-4 fw-bold text-secondary"><?= e($summary['draft']) ?></div>
            <div class="small text-muted">Draft</div>
        </div>
    </div>
    <div class="col-6 col-md-6 col-xl">
        <div class="admin-kpi-tile">
            <div class="fs-4 fw-bold text-success-emphasis"><?= e($summary['quizzes']) ?></div>
            <div class="small text-muted">Total Kuis</div>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl">
        <div class="admin-kpi-tile">
            <div class="fs-4 fw-bold text-success-emphasis"><?= e($summary['questions']) ?></div>
            <div class="small text-muted">Total Soal</div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="get" action="<?= e(url('/admin/materials')) ?>" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label for="modQ" class="form-label small text-muted mb-1">Cari judul atau ringkasan</label>
                <input type="search" class="form-control" id="modQ" name="q"
                       value="<?= e($filters['q'] ?? '') ?>" placeholder="Contoh: organik, plastik, 3R">
            </div>
            <div class="col-sm-6 col-md-3">
                <label for="modCat" class="form-label small text-muted mb-1">Kategori</label>
                <select class="form-select" id="modCat" name="category">
                    <option value="">Semua kategori</option>
                    <?php foreach ($categoryOptions as $cat): ?>
                        <option value="<?= e($cat) ?>"<?= ($filters['category'] ?? '') === $cat ? ' selected' : '' ?>><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-6 col-md-2">
                <label for="modStatus" class="form-label small text-muted mb-1">Status</label>
                <select class="form-select" id="modStatus" name="status">
                    <option value="">Semua</option>
                    <option value="published"<?= ($filters['status'] ?? '') === 'published' ? ' selected' : '' ?>>Terbit</option>
                    <option value="draft"<?= ($filters['status'] ?? '') === 'draft' ? ' selected' : '' ?>>Draft</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-success flex-grow-1">Cari</button>
                <a href="<?= e(url('/admin/materials')) ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
            <tr>
                <th scope="col">Materi</th>
                <th scope="col">Kategori</th>
                <th scope="col">Kuis &amp; Soal</th>
                <th scope="col">Pembelajar</th>
                <th scope="col">Status</th>
                <th scope="col" class="text-end">Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($modules === []): ?>
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">Belum ada materi yang sesuai filter.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($modules as $mod): ?>
                    <?php
                    $isPublished = (int) $mod['is_published'] === 1;
                    $cover = !empty($mod['cover_image']) ? url((string) $mod['cover_image']) : url('/assets/img/modules/3r.svg');
                    $hasRelations = (int) $mod['quiz_count'] > 0 || (int) $mod['learner_count'] > 0;
                    ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <img src="<?= e($cover) ?>" alt="" class="admin-module-thumb d-none d-sm-block">
                                <div class="min-w-0">
                                    <div class="fw-semibold">
                                        <?= e($mod['title']) ?>
                                        <?php if ((int) ($mod['is_demo'] ?? 0) === 1): ?>
                                            <span class="badge text-bg-warning ms-1">Demo</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="small text-muted">
                                        Urutan: <?= e($mod['order_position']) ?> • Oleh <?= e($mod['author_name']) ?>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td><span class="badge text-bg-light border"><?= e($mod['category']) ?></span></td>
                        <td class="small">
                            <div><?= e($mod['quiz_count']) ?> kuis</div>
                            <div class="text-muted"><?= e($mod['question_count']) ?> soal</div>
                        </td>
                        <td class="small"><?= e($mod['learner_count']) ?> pengguna</td>
                        <td>
                            <?php if ($isPublished): ?>
                                <span class="badge text-bg-success">Terbit</span>
                            <?php else: ?>
                                <span class="badge text-bg-secondary">Draft</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <div class="d-inline-flex gap-1">
                                <a href="<?= e(url('/materials/' . $mod['slug'])) ?>" class="btn btn-outline-secondary btn-sm">Lihat</a>
                                <a href="<?= e(url('/admin/materials/' . (int) $mod['id'] . '/edit')) ?>" class="btn btn-outline-success btn-sm">Edit</a>
                                <form method="post" action="<?= e(url('/admin/materials/' . (int) $mod['id'] . '/toggle-publish')) ?>" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm <?= $isPublished ? 'btn-outline-secondary' : 'btn-outline-primary' ?>">
                                        <?= $isPublished ? 'Draft' : 'Terbitkan' ?>
                                    </button>
                                </form>
                                <?php if ($hasRelations): ?>
                                    <button type="button" class="btn btn-outline-danger btn-sm" disabled
                                            title="Tidak dapat dihapus karena memiliki kuis atau riwayat belajar">Hapus</button>
                                <?php else: ?>
                                    <form method="post" action="<?= e(url('/admin/materials/' . (int) $mod['id'] . '/delete')) ?>" class="d-inline"
                                          data-confirm="Hapus materi <?= e($mod['title']) ?>?">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                                    </form>
                                <?php endif; ?>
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
