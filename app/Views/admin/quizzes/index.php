<?php
$paginationBaseUrl = '/admin/quizzes';
$paginationQuery = [
    'q' => (string) ($filters['q'] ?? ''),
    'status' => (string) ($filters['status'] ?? ''),
    'module_id' => (string) ($filters['module_id'] ?? ''),
];
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Kelola Kuis</h1>
        <p class="text-secondary mb-0">Buat kuis, kelola soal pilihan ganda serta pembahasannya, dan atur nilai kelulusan.</p>
    </div>
    <div class="d-flex gap-2 align-self-start align-self-md-center">
        <a href="<?= e(url('/admin/materials')) ?>" class="btn btn-outline-success">Kelola Materi</a>
        <a href="<?= e(url('/admin/quizzes/create')) ?>" class="btn btn-success">+ Tambah Kuis</a>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="get" action="<?= e(url('/admin/quizzes')) ?>" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="qzQ" class="form-label small text-muted mb-1">Cari judul kuis atau materi</label>
                <input type="search" class="form-control" id="qzQ" name="q" value="<?= e($filters['q'] ?? '') ?>" placeholder="Cari...">
            </div>
            <div class="col-sm-6 col-md-4">
                <label for="qzMod" class="form-label small text-muted mb-1">Materi terkait</label>
                <select class="form-select" id="qzMod" name="module_id">
                    <option value="">Semua materi</option>
                    <?php foreach ($modules as $mod): ?>
                        <option value="<?= e($mod['id']) ?>"<?= ($filters['module_id'] ?? '') === (string) $mod['id'] ? ' selected' : '' ?>>
                            <?= e($mod['title']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-6 col-md-2">
                <label for="qzStatus" class="form-label small text-muted mb-1">Status</label>
                <select class="form-select" id="qzStatus" name="status">
                    <option value="">Semua</option>
                    <option value="published"<?= ($filters['status'] ?? '') === 'published' ? ' selected' : '' ?>>Terbit</option>
                    <option value="draft"<?= ($filters['status'] ?? '') === 'draft' ? ' selected' : '' ?>>Draft</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-success flex-grow-1">Filter</button>
                <a href="<?= e(url('/admin/quizzes')) ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
            <tr>
                <th scope="col">Kuis</th>
                <th scope="col">Materi</th>
                <th scope="col" class="text-center">Soal</th>
                <th scope="col" class="text-center">Nilai lulus</th>
                <th scope="col" class="text-center">Percobaan</th>
                <th scope="col">Status</th>
                <th scope="col" class="text-end">Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($quizzes === []): ?>
                <tr>
                    <td colspan="7" class="text-center text-muted py-4">Belum ada kuis yang sesuai.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($quizzes as $quiz): ?>
                    <?php $isPublished = (int) $quiz['is_published'] === 1; ?>
                    <tr>
                        <td class="fw-semibold"><?= e($quiz['title']) ?></td>
                        <td class="small">
                            <div><?= e($quiz['module_title']) ?></div>
                            <span class="badge text-bg-light border"><?= e($quiz['module_category']) ?></span>
                        </td>
                        <td class="text-center"><?= e($quiz['question_count']) ?></td>
                        <td class="text-center"><?= e($quiz['passing_score']) ?>%</td>
                        <td class="text-center"><?= e($quiz['attempt_count']) ?></td>
                        <td>
                            <?php if ($isPublished): ?>
                                <span class="badge text-bg-success">Terbit</span>
                            <?php else: ?>
                                <span class="badge text-bg-secondary">Draft</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <div class="d-inline-flex gap-1">
                                <a href="<?= e(url('/quizzes/' . (int) $quiz['id'])) ?>" class="btn btn-outline-secondary btn-sm">Pratinjau</a>
                                <a href="<?= e(url('/admin/quizzes/' . (int) $quiz['id'] . '/edit')) ?>" class="btn btn-outline-success btn-sm">Kelola Soal</a>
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
