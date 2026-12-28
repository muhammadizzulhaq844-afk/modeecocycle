<?php
$cover = !empty($quiz['module_cover_image']) ? url((string) $quiz['module_cover_image']) : url('/assets/img/modules/3r.svg');
?>
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item"><a href="<?= e(url('/materials')) ?>">Edukasi Lingkungan</a></li>
        <li class="breadcrumb-item"><a href="<?= e(url('/materials/' . $quiz['module_slug'])) ?>"><?= e($quiz['module_title']) ?></a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= e($quiz['title']) ?></li>
    </ol>
</nav>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm overflow-hidden">
            <div class="p-3 p-md-4 pb-0">
                <img src="<?= e($cover) ?>" alt="<?= e($quiz['title']) ?>" class="article-hero-img" style="max-height: 240px;">
            </div>
            <div class="card-body p-4">
                <div class="d-flex flex-wrap gap-2 mb-2">
                    <span class="badge hero-badge rounded-pill px-3 py-1"><?= e($quiz['module_category']) ?></span>
                    <?php if (!$isLearner): ?>
                        <span class="badge text-bg-warning">Mode Pratinjau</span>
                    <?php endif; ?>
                </div>
                <h1 class="h3 fw-bold text-success-emphasis mb-2"><?= e($quiz['title']) ?></h1>
                <p class="text-secondary mb-4"><?= e($quiz['description'] ?? 'Kerjakan semua soal pilihan ganda dengan teliti.') ?></p>

                <div class="row g-3 mb-4">
                    <div class="col-4">
                        <div class="admin-kpi-tile text-center">
                            <div class="small text-muted">Jumlah soal</div>
                            <div class="fs-4 fw-bold text-success-emphasis"><?= e($quiz['question_count'] ?? 0) ?></div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="admin-kpi-tile text-center">
                            <div class="small text-muted">Nilai lulus</div>
                            <div class="fs-4 fw-bold text-success-emphasis"><?= e($quiz['passing_score']) ?>%</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="admin-kpi-tile text-center">
                            <div class="small text-muted">Batas waktu</div>
                            <div class="fs-4 fw-bold text-success-emphasis">
                                <?= $quiz['time_limit_minutes'] !== null ? e($quiz['time_limit_minutes']) . ' mnt' : '∞' ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="alert alert-light border small mb-4">
                    <strong>Catatan:</strong> Kuis ini bertujuan mengukur pemahaman lingkungan dan menyimpan progres belajarmu.
                    Koin Eco hanya diberikan dari aktivitas setoran sampah yang telah diverifikasi penerima tujuan.
                </div>

                <?php if (!$hasValidQuestions): ?>
                    <div class="alert alert-warning mb-0">Kuis ini belum memiliki soal yang valid untuk dikerjakan.</div>
                <?php else: ?>
                    <div class="d-flex flex-wrap gap-2">
                        <form method="post" action="<?= e(url('/quizzes/' . (int) $quiz['id'] . '/attempts')) ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-success btn-lg px-4">
                                <?= $inProgress !== null ? 'Lanjutkan Kuis' : 'Mulai Kuis Sekarang' ?>
                            </button>
                        </form>
                        <a href="<?= e(url('/materials/' . $quiz['module_slug'])) ?>" class="btn btn-outline-secondary btn-lg">
                            Kembali ke Materi
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 pt-4">
                <h2 class="h6 fw-bold mb-0">Riwayat percobaanmu</h2>
            </div>
            <div class="card-body pt-2">
                <?php if ($history === []): ?>
                    <p class="small text-muted mb-0">Belum ada percobaan untuk kuis ini.</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush small">
                        <?php foreach ($history as $item): ?>
                            <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-semibold">Nilai: <?= e(number_format((float) $item['score'], 0)) ?>%</div>
                                    <div class="text-muted"><?= e(format_datetime($item['submitted_at'] ?? null)) ?></div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge <?= (int) $item['passed'] === 1 ? 'text-bg-success' : 'text-bg-danger' ?>">
                                        <?= (int) $item['passed'] === 1 ? 'Lulus' : 'Belum' ?>
                                    </span>
                                    <a href="<?= e(url('/attempts/' . (int) $item['id'] . '/result')) ?>" class="btn btn-outline-secondary btn-sm py-0 px-2">Lihat</a>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
