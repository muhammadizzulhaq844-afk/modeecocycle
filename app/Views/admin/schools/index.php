<?php
$totalSchools = count($schools);
$totalClasses = 0;
foreach ($schools as $school) {
    $totalClasses += count($school['classes']);
}
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center page-head mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1 page-title">Sekolah &amp; Kelas</h1>
        <p class="text-secondary mb-0 page-subtitle">Daftar sekolah dan kelas yang terdaftar di ECOCYCLE (baca saja).</p>
    </div>
    <a href="<?= e(url('/admin/users')) ?>" class="btn btn-outline-success btn-sm align-self-start align-self-md-center">Manajemen Pengguna</a>
</div>

<div class="cat-summary mb-3">
    <span class="summary-chip"><span>Total sekolah</span><strong><?= e($totalSchools) ?></strong></span>
    <span class="summary-chip summary-chip-active"><span>Total kelas</span><strong><?= e($totalClasses) ?></strong></span>
</div>

<?php if ($schools === []): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center text-muted py-5">Belum ada sekolah yang terdaftar.</div>
    </div>
<?php endif; ?>

<div class="row g-3">
    <?php foreach ($schools as $school): ?>
        <div class="col-12 col-xl-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 pt-3 pb-2 d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <h2 class="h6 fw-bold mb-1"><?= e($school['name']) ?></h2>
                        <div class="small text-muted">
                            NPSN: <?= e(($school['npsn'] ?? '') !== '' && $school['npsn'] !== null ? $school['npsn'] : '-') ?>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap justify-content-end gap-1">
                        <?php if ((int) ($school['is_demo'] ?? 0) === 1): ?>
                            <span class="badge text-bg-warning">Demo</span>
                        <?php endif; ?>
                        <span class="badge-status badge-status-active"><?= e((int) $school['student_count']) ?> siswa aktif</span>
                    </div>
                </div>
                <div class="card-body pt-1">
                    <?php if ($school['classes'] === []): ?>
                        <p class="small text-muted mb-0">Belum ada kelas di sekolah ini.</p>
                    <?php else: ?>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($school['classes'] as $class): ?>
                                <span class="badge text-bg-light border fw-normal py-2 px-2">
                                    <?= e($class['name']) ?>
                                    <?php if ((int) ($class['is_demo'] ?? 0) === 1): ?>
                                        <span class="badge text-bg-warning ms-1">Demo</span>
                                    <?php endif; ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="card-footer bg-white border-0 pt-0">
                    <a href="<?= e(url('/admin/users?role=siswa')) ?>" class="small text-decoration-none">Lihat pengguna</a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
