<?php
$extraScripts = ['js/quiz-admin.js'];
$isPublished = (int) $quiz['is_published'] === 1;
$oldModule = old('module_id', (string) $quiz['module_id']);
$letters = ['A', 'B', 'C', 'D'];
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-1">
                <li class="breadcrumb-item"><a href="<?= e(url('/admin/quizzes')) ?>">Kelola Kuis</a></li>
                <li class="breadcrumb-item active" aria-current="page">Edit Kuis &amp; Soal</li>
            </ol>
        </nav>
        <h1 class="h3 fw-bold mb-0">
            <?= e($quiz['title']) ?>
            <span class="badge <?= $isPublished ? 'text-bg-success' : 'text-bg-secondary' ?> fs-6 align-middle ms-1">
                <?= $isPublished ? 'Terbit' : 'Draft' ?>
            </span>
        </h1>
    </div>
    <div class="d-flex flex-wrap gap-2 align-self-start">
        <a href="<?= e(url('/quizzes/' . (int) $quiz['id'])) ?>" class="btn btn-outline-secondary btn-sm">Pratinjau Kuis</a>
        <form method="post" action="<?= e(url('/admin/quizzes/' . (int) $quiz['id'] . '/toggle-publish')) ?>" class="d-inline">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-sm <?= $isPublished ? 'btn-outline-secondary' : 'btn-success' ?>">
                <?= $isPublished ? 'Kembalikan ke Draft' : 'Terbitkan Kuis' ?>
            </button>
        </form>
    </div>
</div>

<div class="row g-4">
    <!-- Pengaturan Kuis -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-0 pt-4">
                <h2 class="h6 fw-bold mb-0">Pengaturan Kuis</h2>
            </div>
            <div class="card-body">
                <form method="post" action="<?= e(url('/admin/quizzes/' . (int) $quiz['id'])) ?>">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="editQuizModule" class="form-label">Materi terkait</label>
                        <select class="form-select" id="editQuizModule" name="module_id" required>
                            <?php foreach ($modules as $mod): ?>
                                <option value="<?= e($mod['id']) ?>"<?= $oldModule === (string) $mod['id'] ? ' selected' : '' ?>>
                                    <?= e($mod['title']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="editQuizTitle" class="form-label">Judul kuis</label>
                        <input type="text" class="form-control" id="editQuizTitle" name="title"
                               value="<?= old('title', $quiz['title']) ?>" required minlength="3" maxlength="150">
                    </div>
                    <div class="mb-3">
                        <label for="editQuizDesc" class="form-label">Deskripsi</label>
                        <input type="text" class="form-control" id="editQuizDesc" name="description"
                               value="<?= old('description', $quiz['description'] ?? '') ?>" maxlength="255">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="editQuizPass" class="form-label">Nilai lulus (%)</label>
                            <input type="number" class="form-control" id="editQuizPass" name="passing_score"
                                   value="<?= old('passing_score', $quiz['passing_score']) ?>" min="1" max="100" required>
                        </div>
                        <div class="col-6">
                            <label for="editQuizTime" class="form-label">Batas (menit)</label>
                            <input type="number" class="form-control" id="editQuizTime" name="time_limit_minutes"
                                   value="<?= old('time_limit_minutes', $quiz['time_limit_minutes'] ?? '') ?>" min="1" max="180">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-outline-success btn-sm">Simpan Pengaturan</button>
                </form>
            </div>
        </div>

        <!-- Form Tambah Soal Baru -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 pt-4">
                <h2 class="h6 fw-bold mb-0">Tambah Soal Baru</h2>
            </div>
            <div class="card-body">
                <form method="post" action="<?= e(url('/admin/quizzes/' . (int) $quiz['id'] . '/questions')) ?>">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="newQuestionText" class="form-label">Pertanyaan</label>
                        <textarea class="form-control" id="newQuestionText" name="question_text" rows="3"
                                  required minlength="5" placeholder="Tulis pertanyaan pilihan ganda..."></textarea>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label mb-0">Opsi jawaban (pilih 1 benar)</label>
                            <button type="button" id="addOptionBtn" class="btn btn-outline-success btn-sm py-0">+ Opsi</button>
                        </div>
                        <div id="questionOptionsContainer" class="d-flex flex-column gap-2">
                            <?php for ($i = 0; $i < 4; $i++): ?>
                                <div class="option-row input-group input-group-sm">
                                    <div class="input-group-text gap-1">
                                        <input class="form-check-input mt-0" type="radio" name="correct_option" value="<?= e($i) ?>"<?= $i === 0 ? ' checked' : '' ?> aria-label="Jawaban benar">
                                        <span class="option-letter-label fw-bold"><?= e($letters[$i]) ?></span>
                                    </div>
                                    <input type="text" class="form-control" name="options[<?= e($i) ?>]" maxlength="255" placeholder="Teks opsi <?= e($letters[$i]) ?>">
                                    <button type="button" class="btn btn-outline-danger remove-option-btn" aria-label="Hapus opsi">&times;</button>
                                </div>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="newExplanation" class="form-label">Pembahasan <span class="text-muted fw-normal">(muncul setelah submit)</span></label>
                        <textarea class="form-control" id="newExplanation" name="explanation" rows="2" maxlength="1000"
                                  placeholder="Jelaskan alasan jawaban yang benar..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-success w-100">Simpan Soal</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Daftar Soal -->
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 pt-4 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">Daftar Soal (<?= e(count($questions)) ?>)</h2>
                <?php if (!$canPublish): ?>
                    <span class="badge text-bg-warning">Belum siap diterbitkan</span>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if ($questions === []): ?>
                    <div class="text-center text-muted py-5 small">
                        Belum ada soal pada kuis ini. Tambahkan minimal 1 soal valid menggunakan formulir di samping.
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($questions as $idx => $q): ?>
                            <div class="border rounded-3 p-3">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <div class="fw-semibold">
                                        <span class="badge text-bg-light border me-1"><?= e($idx + 1) ?></span>
                                        <?= e($q['question_text']) ?>
                                    </div>
                                    <div class="d-inline-flex gap-1 flex-shrink-0">
                                        <a href="<?= e(url('/admin/questions/' . (int) $q['id'] . '/edit')) ?>" class="btn btn-outline-success btn-sm py-0">Edit</a>
                                        <?php if ((int) ($q['usage_count'] ?? 0) > 0): ?>
                                            <button type="button" class="btn btn-outline-danger btn-sm py-0" disabled title="Sudah dipakai di attempt">Hapus</button>
                                        <?php else: ?>
                                            <form method="post" action="<?= e(url('/admin/questions/' . (int) $q['id'] . '/delete')) ?>" class="d-inline"
                                                  data-confirm="Hapus soal ini?">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-outline-danger btn-sm py-0">Hapus</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <ul class="list-unstyled small mb-2 ms-1">
                                    <?php foreach (($q['options'] ?? []) as $oIdx => $opt): ?>
                                        <li class="py-0.5 <?= (int) $opt['is_correct'] === 1 ? 'text-success fw-semibold' : 'text-secondary' ?>">
                                            <?= e($letters[$oIdx] ?? '') ?>. <?= e($opt['option_text']) ?>
                                            <?= (int) $opt['is_correct'] === 1 ? ' ✓' : '' ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>

                                <?php if (!empty($q['explanation'])): ?>
                                    <div class="small bg-light rounded p-2 text-muted">
                                        <strong>Pembahasan:</strong> <?= e($q['explanation']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
