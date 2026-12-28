<?php
$extraScripts = ['js/quiz-take.js'];
$totalQuestions = count($questions);
$letters = ['A', 'B', 'C', 'D'];
?>
<div class="quiz-sticky-bar shadow-sm p-3 p-md-4 mb-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
        <div>
            <div class="small text-muted"><?= e($attempt['module_category']) ?> • <?= e($attempt['module_title']) ?></div>
            <h1 class="h4 fw-bold text-success-emphasis mb-0"><?= e($attempt['quiz_title']) ?></h1>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <?php if ($remainingSeconds !== null): ?>
                <span id="quizTimer" data-remaining-seconds="<?= e($remainingSeconds) ?>"
                      class="badge text-bg-light border fs-6 font-monospace px-3 py-2">--:--</span>
            <?php endif; ?>
            <span class="badge text-bg-light border px-3 py-2">
                Nilai lulus: <?= e($attempt['passing_score']) ?>%
            </span>
        </div>
    </div>

    <div class="d-flex justify-content-between small text-muted mb-1">
        <span>Soal terjawab: <strong id="quizAnsweredCount">0 / <?= e($totalQuestions) ?></strong></span>
        <span id="quizAnsweredPercent" class="fw-semibold text-success-emphasis">0%</span>
    </div>
    <div class="progress mb-3" style="height: 0.55rem;">
        <div id="quizProgressBar" class="progress-bar bg-success" role="progressbar"
             aria-label="Progres pengerjaan kuis" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100" style="width: 0%;"></div>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <?php foreach ($questions as $idx => $q): ?>
            <a href="#question-<?= e($q['id']) ?>" class="quiz-nav-chip" data-nav-chip="<?= e($q['id']) ?>"><?= e($idx + 1) ?></a>
        <?php endforeach; ?>
    </div>
</div>

<?php if (!$isLearner): ?>
    <div class="alert alert-warning small shadow-sm">
        Mode pratinjau: hasil kuis ditampilkan untuk pengecekan konten dan tidak dicatat ke progres belajar.
    </div>
<?php endif; ?>

<form id="quizAttemptForm" method="post" action="<?= e(url('/attempts/' . (int) $attempt['id'] . '/submit')) ?>"
      data-total-questions="<?= e($totalQuestions) ?>">
    <?= csrf_field() ?>

    <div class="d-flex flex-column gap-4">
        <?php foreach ($questions as $idx => $q): ?>
            <div id="question-<?= e($q['id']) ?>" data-question-id="<?= e($q['id']) ?>" class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <span class="quiz-q-badge"><?= e($idx + 1) ?></span>
                            <span class="small fw-semibold text-muted">Pertanyaan <?= e($idx + 1) ?></span>
                        </div>
                        <span class="small text-muted"><?= e($idx + 1) ?> dari <?= e($totalQuestions) ?></span>
                    </div>

                    <p class="fw-semibold fs-6 mb-3"><?= e($q['question_text']) ?></p>

                    <?php if (!empty($q['image_path'])): ?>
                        <div class="mb-3">
                            <img src="<?= e(url((string) $q['image_path'])) ?>" alt="Gambar soal <?= e($idx + 1) ?>"
                                 class="img-fluid rounded border" style="max-height: 320px;">
                        </div>
                    <?php endif; ?>

                    <div class="d-flex flex-column gap-2">
                        <?php foreach (($q['options'] ?? []) as $oIdx => $opt): ?>
                            <?php $inputId = 'opt_' . (int) $q['id'] . '_' . (int) $opt['id']; ?>
                            <div class="position-relative">
                                <input class="quiz-option-input" type="radio"
                                       id="<?= e($inputId) ?>"
                                       name="answers[<?= e($q['id']) ?>]"
                                       value="<?= e($opt['id']) ?>">
                                <label class="quiz-option-label w-100" for="<?= e($inputId) ?>">
                                    <span class="quiz-option-letter"><?= e($letters[$oIdx] ?? (string) ($oIdx + 1)) ?></span>
                                    <span><?= e($opt['option_text']) ?></span>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="card border-0 shadow-sm mt-4">
        <div class="card-body p-4 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
            <div class="small text-muted">
                Pastikan seluruh jawaban sudah sesuai. Penilaian dihitung secara otomatis di server setelah dikirim.
            </div>
            <button type="submit" class="btn btn-success btn-lg px-5">Kirim Jawaban</button>
        </div>
    </div>
</form>
