<?php
$score = (float) ($attempt['score'] ?? 0);
$passed = (int) ($attempt['passed'] ?? 0) === 1;
$correct = (int) ($attempt['correct_count'] ?? 0);
$total = (int) ($attempt['total_questions'] ?? 0);
$wrong = max(0, $total - $correct);
$radius = 70;
$circumference = 2 * M_PI * $radius;
$dashOffset = $circumference * (1 - max(0, min(100, $score)) / 100);
$ringColor = $passed ? '#198754' : '#dc2626';
?>
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item"><a href="<?= e(url('/materials')) ?>">Edukasi Lingkungan</a></li>
        <li class="breadcrumb-item"><a href="<?= e(url('/materials/' . $attempt['module_slug'])) ?>"><?= e($attempt['module_title']) ?></a></li>
        <li class="breadcrumb-item active" aria-current="page">Hasil Kuis</li>
    </ol>
</nav>

<!-- EcoQuest inspired summary -->
<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-4 text-center">
                <h1 class="h5 fw-bold text-success-emphasis mb-3">Nilai Kuis Kamu</h1>
                <div class="score-donut-wrap mb-3">
                    <svg viewBox="0 0 170 170" width="170" height="170" role="img" aria-label="Skor <?= e(number_format($score, 0)) ?> persen">
                        <circle cx="85" cy="85" r="<?= e($radius) ?>" fill="none" stroke="#e2ece6" stroke-width="16"></circle>
                        <circle cx="85" cy="85" r="<?= e($radius) ?>" fill="none" stroke="<?= e($ringColor) ?>" stroke-width="16"
                                stroke-linecap="round"
                                stroke-dasharray="<?= e(round($circumference, 2)) ?>"
                                stroke-dashoffset="<?= e(round($dashOffset, 2)) ?>"
                                transform="rotate(-90 85 85)"></circle>
                    </svg>
                    <div class="score-donut-center">
                        <div class="fs-2 fw-bold" style="color: <?= e($ringColor) ?>;"><?= e(number_format($score, 0)) ?>%</div>
                        <div class="small fw-semibold text-muted"><?= $passed ? 'Lulus' : 'Belum Lulus' ?></div>
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-4">
                        <div class="admin-kpi-tile p-2">
                            <div class="small text-muted">Benar</div>
                            <div class="fw-bold text-success fs-5"><?= e($correct) ?></div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="admin-kpi-tile p-2">
                            <div class="small text-muted">Salah</div>
                            <div class="fw-bold text-danger fs-5"><?= e($wrong) ?></div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="admin-kpi-tile p-2">
                            <div class="small text-muted">Target</div>
                            <div class="fw-bold text-secondary fs-5"><?= e($attempt['passing_score']) ?>%</div>
                        </div>
                    </div>
                </div>

                <span class="badge <?= $passed ? 'text-bg-success' : 'text-bg-danger' ?> px-3 py-2">
                    <?= $passed ? 'Selamat! Materi tercatat selesai.' : 'Jangan menyerah, coba lagi!' ?>
                </span>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-4 d-flex flex-column justify-content-between">
                <div>
                    <h2 class="h5 fw-bold text-success-emphasis mb-1"><?= e($attempt['quiz_title']) ?></h2>
                    <p class="small text-muted mb-4">
                        Materi: <?= e($attempt['module_title']) ?> • Dikirim: <?= e(format_datetime($attempt['submitted_at'] ?? null)) ?>
                    </p>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span>Akurasi Jawaban</span>
                            <strong><?= e($correct) ?> dari <?= e($total) ?> benar</strong>
                        </div>
                        <div class="progress" style="height: 0.65rem;">
                            <div class="progress-bar bg-success" style="width: <?= e($total > 0 ? round(($correct / $total) * 100, 1) : 0) ?>%;"></div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <div class="d-flex justify-content-between small mb-1">
                            <span>Batas Kelulusan</span>
                            <strong><?= e($attempt['passing_score']) ?>%</strong>
                        </div>
                        <div class="progress" style="height: 0.65rem;">
                            <div class="progress-bar bg-secondary" style="width: <?= e($attempt['passing_score']) ?>%;"></div>
                        </div>
                    </div>

                    <div class="alert alert-light border small mb-4">
                        Pengingat: nilai kuis digunakan untuk melacak progres belajar. Koin Eco diperoleh dari setoran sampah yang sudah diverifikasi penerima tujuan.
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= e(url('/quizzes/' . (int) $attempt['quiz_id'])) ?>" class="btn btn-success">Ulangi Kuis</a>
                    <a href="<?= e(url('/materials/' . $attempt['module_slug'])) ?>" class="btn btn-outline-success">Baca Ulang Materi</a>
                    <?php if ($isLearner): ?>
                        <a href="<?= e(url('/progress')) ?>" class="btn btn-outline-secondary">Lihat Progres Belajar</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<h2 class="h5 fw-bold mb-3">Pembahasan Jawaban</h2>
<div class="d-flex flex-column gap-3">
    <?php foreach ($details as $idx => $item): ?>
        <?php
        $answered = $item['selected_option_id'] !== null;
        $isRight = (int) ($item['is_correct'] ?? 0) === 1;
        ?>
        <div class="card border-0 shadow-sm <?= $isRight ? 'review-card-correct' : 'review-card-wrong' ?>">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <div class="fw-semibold">
                        <span class="text-muted me-1"><?= e($idx + 1) ?>.</span>
                        <?= e($item['question_text']) ?>
                    </div>
                    <span class="badge <?= $isRight ? 'text-bg-success' : 'text-bg-danger' ?> flex-shrink-0">
                        <?= $isRight ? 'Benar' : ($answered ? 'Salah' : 'Kosong') ?>
                    </span>
                </div>

                <div class="small mb-2">
                    <span class="text-muted">Jawaban kamu:</span>
                    <strong class="<?= $isRight ? 'text-success' : 'text-danger' ?>">
                        <?= $answered ? e($item['selected_option_text']) : 'Tidak dijawab' ?>
                    </strong>
                </div>

                <?php if (!$isRight): ?>
                    <div class="small mb-2">
                        <span class="text-muted">Jawaban benar:</span>
                        <strong class="text-success"><?= e($item['correct_option_text'] ?? '-') ?></strong>
                    </div>
                <?php endif; ?>

                <?php if (!empty($item['explanation'])): ?>
                    <div class="explanation-box mt-2">
                        <strong>Pembahasan:</strong> <?= e($item['explanation']) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
