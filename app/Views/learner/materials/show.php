<?php
$cover = !empty($module['cover_image']) ? url((string) $module['cover_image']) : url('/assets/img/modules/3r.svg');
$isCompleted = $isLearner && ($progress['status'] ?? '') === 'completed';
$hasQuiz = $quizzes !== [];
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb small mb-0">
            <li class="breadcrumb-item"><a href="<?= e(url('/materials')) ?>">Edukasi Lingkungan</a></li>
            <li class="breadcrumb-item"><a href="<?= e(url('/materials')) . '?category=' . urlencode((string) $module['category']) ?>"><?= e($module['category']) ?></a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= e($module['title']) ?></li>
        </ol>
    </nav>
    <?php if ($isPreview): ?>
        <span class="badge text-bg-warning align-self-start">Mode Pratinjau (tanpa mencatat progres)</span>
    <?php elseif ($isCompleted): ?>
        <span class="badge text-bg-success align-self-start px-3 py-2">✓ Materi Selesai</span>
    <?php endif; ?>
</div>

<div class="row g-4">
    <!-- Main Editorial Content (TemplateOnWeb inspired) -->
    <div class="col-lg-8">
        <article class="card border-0 shadow-sm overflow-hidden mb-4">
            <div class="p-3 p-md-4 pb-0">
                <img src="<?= e($cover) ?>" alt="<?= e($module['title']) ?>" class="article-hero-img">
            </div>
            <div class="card-body p-4 p-md-5">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                    <span class="badge hero-badge rounded-pill px-3 py-1"><?= e($module['category']) ?></span>
                    <span class="small text-muted">Estimasi baca: <?= e($module['estimated_minutes'] ?? 5) ?> menit</span>
                    <span class="small text-muted">• Oleh <?= e($module['author_name'] ?? 'Admin') ?></span>
                    <?php if ((int) ($module['is_published'] ?? 0) !== 1): ?>
                        <span class="badge text-bg-secondary">Draft</span>
                    <?php endif; ?>
                </div>

                <h1 class="h2 fw-bold text-success-emphasis mb-2"><?= e($module['title']) ?></h1>
                <p class="lead fs-6 text-secondary mb-4"><?= e($module['summary']) ?></p>

                <hr class="my-4">

                <!-- Isi materi sudah disanitasi whitelist melalui App\Helpers\HtmlSanitizer saat disimpan -->
                <div class="article-body">
                    <?= $module['content'] ?>
                </div>
            </div>
        </article>

        <!-- Action / Quiz CTA -->
        <?php if ($hasQuiz): ?>
            <?php foreach ($quizzes as $quiz): ?>
                <?php
                $bestScore = null;
                $passedAny = false;
                foreach (($quiz['history'] ?? []) as $h) {
                    $s = (float) $h['score'];
                    if ($bestScore === null || $s > $bestScore) {
                        $bestScore = $s;
                    }
                    if ((int) $h['passed'] === 1) {
                        $passedAny = true;
                    }
                }
                ?>
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body p-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                        <div>
                            <span class="badge text-bg-light border mb-2">Kuis Pemahaman</span>
                            <h2 class="h5 fw-bold mb-1"><?= e($quiz['title']) ?></h2>
                            <p class="small text-secondary mb-2"><?= e($quiz['description'] ?? 'Uji pemahamanmu mengenai materi ini.') ?></p>
                            <div class="small text-muted">
                                <?= e($quiz['question_count'] ?? 0) ?> soal •
                                Nilai lulus: <?= e($quiz['passing_score']) ?>%
                                <?php if ($quiz['time_limit_minutes'] !== null): ?>
                                    • Batas waktu: <?= e($quiz['time_limit_minutes']) ?> menit
                                <?php endif; ?>
                            </div>
                            <?php if ($bestScore !== null): ?>
                                <div class="small mt-1">
                                    Nilai terbaikmu: <strong class="<?= $passedAny ? 'text-success' : 'text-danger' ?>"><?= e($bestScore) ?>%</strong>
                                    <?= $passedAny ? ' (Lulus)' : ' (Belum lulus)' ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex flex-column gap-2 flex-shrink-0">
                            <a href="<?= e(url('/quizzes/' . (int) $quiz['id'])) ?>" class="btn btn-success px-4">
                                <?= $bestScore !== null ? 'Kerjakan Ulang Kuis' : 'Mulai Kuis' ?>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php elseif ($isLearner): ?>
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
                    <div>
                        <h2 class="h6 fw-bold mb-1">Sudah selesai membaca materi ini?</h2>
                        <p class="small text-secondary mb-0">Materi ini belum memiliki kuis. Tandai selesai untuk memperbarui progres belajarmu.</p>
                    </div>
                    <?php if ($isCompleted): ?>
                        <span class="badge text-bg-success px-3 py-2">Sudah Selesai</span>
                    <?php else: ?>
                        <form method="post" action="<?= e(url('/materials/' . (int) $module['id'] . '/complete')) ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-success">Tandai Selesai</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Right Sidebar: Categories + Other Modules -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-0 pt-4">
                <h2 class="h6 fw-bold mb-0">Kategori Edukasi</h2>
            </div>
            <div class="list-group list-group-flush small">
                <?php foreach ($categories as $cat): ?>
                    <a href="<?= e(url('/materials')) . '?category=' . urlencode((string) $cat['category']) ?>"
                       class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?= (string) $cat['category'] === (string) $module['category'] ? 'fw-semibold text-success-emphasis' : '' ?>">
                        <span><?= e($cat['category']) ?></span>
                        <span class="badge text-bg-light rounded-pill"><?= e($cat['total']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 pt-4">
                <h2 class="h6 fw-bold mb-0">Materi Lainnya</h2>
            </div>
            <div class="card-body pt-2 d-flex flex-column gap-3">
                <?php foreach ($otherModules as $other): ?>
                    <?php $thumb = !empty($other['cover_image']) ? url((string) $other['cover_image']) : url('/assets/img/modules/3r.svg'); ?>
                    <a href="<?= e(url('/materials/' . $other['slug'])) ?>" class="d-flex gap-3 text-decoration-none text-dark align-items-center">
                        <img src="<?= e($thumb) ?>" alt="<?= e($other['title']) ?>" class="related-thumb" loading="lazy">
                        <div class="min-w-0">
                            <div class="small fw-semibold text-truncate"><?= e($other['title']) ?></div>
                            <div class="small text-muted"><?= e($other['category']) ?> • <?= e($other['estimated_minutes'] ?? 5) ?> mnt</div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
