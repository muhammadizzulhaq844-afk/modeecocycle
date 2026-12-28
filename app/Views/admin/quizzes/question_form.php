<?php
$extraScripts = ['js/quiz-admin.js'];
$letters = ['A', 'B', 'C', 'D'];
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-1">
                <li class="breadcrumb-item"><a href="<?= e(url('/admin/quizzes')) ?>">Kelola Kuis</a></li>
                <li class="breadcrumb-item"><a href="<?= e(url('/admin/quizzes/' . (int) $quiz['id'] . '/edit')) ?>"><?= e($quiz['title']) ?></a></li>
                <li class="breadcrumb-item active" aria-current="page">Edit Soal</li>
            </ol>
        </nav>
        <h1 class="h3 fw-bold mb-0">Edit Soal</h1>
    </div>
    <a href="<?= e(url('/admin/quizzes/' . (int) $quiz['id'] . '/edit')) ?>" class="btn btn-outline-secondary btn-sm align-self-start">Kembali</a>
</div>

<?php if ($isUsed): ?>
    <div class="alert alert-info shadow-sm small">
        Soal ini sudah pernah dijawab pengguna. Opsi jawaban dikunci untuk menjaga keakuratan riwayat nilai, namun teks pertanyaan dan pembahasan tetap dapat diperbarui.
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm" style="max-width: 760px;">
    <div class="card-body p-4">
        <form method="post" action="<?= e(url('/admin/questions/' . (int) $question['id'])) ?>">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label for="editQText" class="form-label">Pertanyaan</label>
                <textarea class="form-control" id="editQText" name="question_text" rows="3" required minlength="5"><?= e($question['question_text']) ?></textarea>
            </div>

            <div class="mb-3">
                <label for="editQOrder" class="form-label">Urutan soal</label>
                <input type="number" class="form-control" id="editQOrder" name="order_position"
                       value="<?= e($question['order_position']) ?>" min="1" max="999" style="max-width: 140px;">
            </div>

            <div class="mb-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <label class="form-label mb-0">Opsi jawaban</label>
                    <?php if (!$isUsed): ?>
                        <button type="button" id="addOptionBtn" class="btn btn-outline-success btn-sm py-0">+ Opsi</button>
                    <?php endif; ?>
                </div>
                <div id="<?= $isUsed ? 'lockedOptions' : 'questionOptionsContainer' ?>" class="d-flex flex-column gap-2">
                    <?php foreach ($options as $idx => $opt): ?>
                        <div class="option-row input-group input-group-sm">
                            <div class="input-group-text gap-1">
                                <input class="form-check-input mt-0" type="radio" name="correct_option" value="<?= e($idx) ?>"
                                       <?= (int) $opt['is_correct'] === 1 ? ' checked' : '' ?><?= $isUsed ? ' disabled' : '' ?>>
                                <span class="option-letter-label fw-bold"><?= e($letters[$idx] ?? '') ?></span>
                            </div>
                            <input type="text" class="form-control" name="options[<?= e($idx) ?>]" maxlength="255"
                                   value="<?= e($opt['option_text']) ?>"<?= $isUsed ? ' readonly disabled' : '' ?>>
                            <?php if (!$isUsed): ?>
                                <button type="button" class="btn btn-outline-danger remove-option-btn">&times;</button>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="mb-4">
                <label for="editQExp" class="form-label">Pembahasan</label>
                <textarea class="form-control" id="editQExp" name="explanation" rows="3" maxlength="1000"><?= e($question['explanation'] ?? '') ?></textarea>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-success">Simpan Perubahan</button>
                <a href="<?= e(url('/admin/quizzes/' . (int) $quiz['id'] . '/edit')) ?>" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
