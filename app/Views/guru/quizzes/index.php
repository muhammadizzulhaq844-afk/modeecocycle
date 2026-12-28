<?php
$paginationBaseUrl = '/guru/quizzes';
$paginationQuery = [
    'q' => (string) ($filters['q'] ?? ''),
    'status' => (string) ($filters['status'] ?? ''),
    'module_id' => (string) ($filters['module_id'] ?? ''),
];
$statusBadges = [0 => 'text-bg-secondary', 1 => 'text-bg-success'];
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Kuis Saya</h1>
        <p class="text-secondary mb-0">Buat kuis dari awal, tambahkan soal bergambar, lalu bagikan kode kuis kepada pengguna.</p>
    </div>
    <a href="<?= e(url('/guru/quizzes/create')) ?>" class="btn btn-success btn-sm align-self-start align-self-md-center">+ Buat Kuis</a>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="get" action="<?= e(url('/guru/quizzes')) ?>" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="q" class="form-label small fw-semibold">Cari</label>
                <input type="text" class="form-control" id="q" name="q" value="<?= e($filters['q'] ?? '') ?>" placeholder="Judul kuis atau materi">
            </div>
            <div class="col-md-3">
                <label for="status" class="form-label small fw-semibold">Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">Semua</option>
                    <option value="published" <?= ($filters['status'] ?? '') === 'published' ? 'selected' : '' ?>>Terbit</option>
                    <option value="draft" <?= ($filters['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="module_id" class="form-label small fw-semibold">Materi</label>
                <select class="form-select" id="module_id" name="module_id">
                    <option value="">Semua materi</option>
                    <?php foreach ($modules as $mod): ?>
                        <option value="<?= e($mod['id']) ?>" <?= (string) ($filters['module_id'] ?? '') === (string) $mod['id'] ? 'selected' : '' ?>><?= e($mod['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-success w-100">Filter</button>
                <a href="<?= e(url('/guru/quizzes')) ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
            <tr>
                <th scope="col">Judul</th>
                <th scope="col">Materi</th>
                <th scope="col" class="text-center">Kode</th>
                <th scope="col" class="text-center">Soal</th>
                <th scope="col" class="text-center">Percobaan</th>
                <th scope="col">Status</th>
                <th scope="col" class="text-end">Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($quizzes === []): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Belum ada kuis. <a href="<?= e(url('/guru/quizzes/create')) ?>" class="fw-semibold">Buat kuis pertama</a>.</td></tr>
            <?php else: ?>
                <?php foreach ($quizzes as $row): ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= e($row['title']) ?></div>
                            <div class="text-muted"><?= e($row['description'] ?? '-') ?></div>
                        </td>
                        <td><?= e($row['module_title']) ?></td>
                        <td class="text-center"><span class="badge text-bg-light border font-monospace"><?= e($row['access_code'] ?? '-') ?></span></td>
                        <td class="text-center"><?= e($row['question_count']) ?></td>
                        <td class="text-center"><?= e($row['attempt_count'] ?? 0) ?></td>
                        <td><span class="badge <?= e($statusBadges[(int) $row['is_published']] ?? 'text-bg-light') ?>"><?= (int) $row['is_published'] === 1 ? 'Terbit' : 'Draft' ?></span></td>
                        <td class="text-end text-nowrap">
                            <a href="<?= e(url('/guru/quizzes/' . (int) $row['id'] . '/edit')) ?>" class="btn btn-outline-success btn-sm">Edit &amp; Soal</a>
                            <a href="<?= e(url('/guru/quizzes/' . (int) $row['id'] . '/results')) ?>" class="btn btn-outline-secondary btn-sm">Hasil</a>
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
