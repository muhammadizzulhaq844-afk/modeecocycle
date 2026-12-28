<?php
$activeCategory = (string) ($filters['category'] ?? '');
$searchQuery = (string) ($filters['q'] ?? '');
$pct = (float) ($progressSummary['percentage'] ?? 0);
$completedCount = (int) ($progressSummary['completed'] ?? 0);
$totalCount = (int) ($progressSummary['total_modules'] ?? 0);
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Edukasi Lingkungan</h1>
        <p class="text-secondary mb-0">
            Pelajari pemilahan dan pengelolaan sampah secara bertahap, lalu uji pemahamanmu melalui kuis.
        </p>
    </div>
    <?php if ($isLearner): ?>
        <a href="<?= e(url('/progress')) ?>" class="btn btn-outline-success btn-sm align-self-start align-self-md-center">
            Lihat Progres Saya
        </a>
    <?php else: ?>
        <span class="badge text-bg-warning align-self-start align-self-md-center px-3 py-2">Mode Pratinjau</span>
    <?php endif; ?>
</div>

<div class="row g-4">
    <!-- Left panel (Kite Insights inspired): progres + daftar pelajaran -->
    <div class="col-lg-4 col-xl-3">
        <div class="card border-0 shadow-sm overflow-hidden">
            <div class="edu-rail p-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold fs-6">ECOCYCLE Learn</span>
                    <span class="small opacity-75"><?= e($totalCount) ?> modul</span>
                </div>
                <?php if ($isLearner): ?>
                    <div class="small fw-semibold mb-2"><?= e(number_format($pct, 0)) ?>% selesai (<?= e($completedCount) ?>/<?= e($totalCount) ?>)</div>
                    <div class="progress edu-rail-progress" role="progressbar" aria-label="Progres belajar"
                         aria-valuenow="<?= e($pct) ?>" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar" style="width: <?= e($pct) ?>%;"></div>
                    </div>
                <?php else: ?>
                    <div class="small opacity-75">
                        Pratinjau konten pembelajaran. Progres dan riwayat belajar hanya dicatat untuk akun siswa dan masyarakat.
                    </div>
                <?php endif; ?>
            </div>

            <div class="p-3 border-bottom bg-white">
                <form method="get" action="<?= e(url('/materials')) ?>" class="d-flex gap-2">
                    <?php if ($activeCategory !== ''): ?>
                        <input type="hidden" name="category" value="<?= e($activeCategory) ?>">
                    <?php endif; ?>
                    <input type="search" class="form-control form-control-sm" name="q"
                           value="<?= e($searchQuery) ?>" placeholder="Cari materi...">
                    <button type="submit" class="btn btn-success btn-sm">Cari</button>
                </form>
            </div>

            <div class="bg-white">
                <?php foreach ($allModules as $idx => $lesson): ?>
                    <?php
                    $status = (string) ($lesson['progress_status'] ?? '');
                    $dotClass = $status === 'completed' ? 'completed' : ($status === 'in_progress' ? 'in_progress' : '');
                    ?>
                    <a href="<?= e(url('/materials/' . $lesson['slug'])) ?>" class="edu-lesson-item">
                        <span class="text-truncate">
                            <span class="text-muted me-1"><?= e($idx + 1) ?>.</span>
                            <?= e($lesson['title']) ?>
                        </span>
                        <?php if ($isLearner): ?>
                            <span class="edu-status-dot <?= e($dotClass) ?>" title="<?= e($status === 'completed' ? 'Selesai' : ($status === 'in_progress' ? 'Sedang dipelajari' : 'Belum dibuka')) ?>">
                                <?= $status === 'completed' ? '✓' : '' ?>
                            </span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Right panel: filter kategori + grid kartu visual -->
    <div class="col-lg-8 col-xl-9">
        <div class="d-flex flex-wrap gap-2 mb-3">
            <a href="<?= e(url('/materials')) ?>"
               class="btn btn-sm <?= $activeCategory === '' ? 'btn-success' : 'btn-outline-success' ?> rounded-pill px-3">
                Semua (<?= e(count($allModules)) ?>)
            </a>
            <?php foreach ($categories as $cat): ?>
                <?php $catName = (string) $cat['category']; ?>
                <a href="<?= e(url('/materials')) . '?category=' . urlencode($catName) ?>"
                   class="btn btn-sm <?= $activeCategory === $catName ? 'btn-success' : 'btn-outline-success' ?> rounded-pill px-3">
                    <?= e($catName) ?> (<?= e($cat['total']) ?>)
                </a>
            <?php endforeach; ?>
        </div>

        <?php if ($modules === []): ?>
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5 text-muted">
                    <h2 class="h6 fw-bold mb-1">Belum ada materi yang cocok</h2>
                    <p class="small mb-3">Coba pilih kategori lain atau reset kata kunci pencarian.</p>
                    <a href="<?= e(url('/materials')) ?>" class="btn btn-outline-success btn-sm">Tampilkan Semua Materi</a>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($modules as $mod): ?>
                    <?php
                    $cover = !empty($mod['cover_image']) ? url((string) $mod['cover_image']) : url('/assets/img/modules/3r.svg');
                    $status = (string) ($mod['progress_status'] ?? '');
                    ?>
                    <div class="col-sm-6 col-xl-4">
                        <a href="<?= e(url('/materials/' . $mod['slug'])) ?>" class="edu-tile shadow-sm">
                            <div class="edu-tile-cover">
                                <img src="<?= e($cover) ?>" alt="<?= e($mod['title']) ?>" loading="lazy">
                                <div class="edu-tile-overlay">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <span class="edu-tile-cat"><?= e($mod['category']) ?></span>
                                        <?php if ($isLearner && $status === 'completed'): ?>
                                            <span class="badge text-bg-success">Selesai</span>
                                        <?php elseif ($isLearner && $status === 'in_progress'): ?>
                                            <span class="badge text-bg-light text-success-emphasis">Dibaca</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="edu-tile-title-overlay"><?= e($mod['title']) ?></div>
                                </div>
                            </div>
                            <div class="p-3 d-flex flex-column flex-grow-1">
                                <p class="small text-secondary mb-3 flex-grow-1"><?= e($mod['summary']) ?></p>
                                <div class="d-flex justify-content-between align-items-center small text-muted pt-2 border-top">
                                    <span><?= e($mod['estimated_minutes'] ?? 5) ?> menit baca</span>
                                    <span class="fw-semibold text-success-emphasis">
                                        <?= (int) ($mod['quiz_count'] ?? 0) > 0 ? 'Ada Kuis →' : 'Baca →' ?>
                                    </span>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
