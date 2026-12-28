<?php
$old = $_SESSION['_old'] ?? [];
$oldOptions = is_array($old['options'] ?? null) ? $old['options'] : ['', '', '', ''];
$oldCorrect = (string) ($old['correct_option'] ?? '0');
if (!is_array($oldOptions)) {
    $oldOptions = ['', '', '', ''];
}
$letters = ['A', 'B', 'C', 'D'];
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1"><?= e($quiz['title']) ?></h1>
        <p class="text-secondary mb-0"><?= e($quiz['module_title']) ?> &bull;
            <?= (int) $quiz['is_published'] === 1 ? 'Terbit' : 'Draft' ?> &bull;
            <?= e($quiz['question_count']) ?> soal
        </p>
    </div>
    <a href="<?= e(url('/guru/quizzes')) ?>" class="btn btn-outline-secondary btn-sm align-self-start align-self-md-center">Kembali</a>
</div>

<div class="alert alert-success d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div>
        Kode kuis: <strong class="font-monospace fs-5"><?= e($quiz['access_code'] ?? '-') ?></strong>
        <span class="small">— bagikan kode ini ke pengguna untuk bergabung lewat menu Gabung Kuis.</span>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if ((int) $quiz['is_published'] === 1): ?>
            <a href="<?= e(url('/quizzes/' . (int) $quiz['id'])) ?>" class="btn btn-outline-success btn-sm">Pratinjau</a>
        <?php endif; ?>
        <form method="post" action="<?= e(url('/guru/quizzes/' . (int) $quiz['id'] . '/toggle-publish')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn <?= (int) $quiz['is_published'] === 1 ? 'btn-outline-secondary' : 'btn-success' ?> btn-sm"
                <?= (int) $quiz['is_published'] === 0 && !$canPublish ? 'disabled title="Tambahkan minimal 1 soal valid terlebih dahulu"' : '' ?>>
                <?= (int) $quiz['is_published'] === 1 ? 'Jadikan Draft' : 'Terbitkan Kuis' ?>
            </button>
        </form>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">Pengaturan Kuis</h2>
                <form method="post" action="<?= e(url('/guru/quizzes/' . (int) $quiz['id'])) ?>" class="row g-2">
                    <?= csrf_field() ?>
                    <div class="col-12">
                        <label for="title" class="form-label small fw-semibold">Judul kuis</label>
                        <input type="text" class="form-control form-control-sm" id="title" name="title" maxlength="150" required value="<?= e($old['title'] ?? $quiz['title']) ?>">
                    </div>
                    <div class="col-12">
                        <label for="module_id" class="form-label small fw-semibold">Materi terkait</label>
                        <select class="form-select form-select-sm" id="module_id" name="module_id" required>
                            <?php foreach ($modules as $mod): ?>
                                <option value="<?= e($mod['id']) ?>" <?= (int) $quiz['module_id'] === (int) $mod['id'] ? 'selected' : '' ?>><?= e($mod['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label for="description" class="form-label small fw-semibold">Deskripsi</label>
                        <textarea class="form-control form-control-sm" id="description" name="description" rows="2" maxlength="255"><?= e($old['description'] ?? $quiz['description']) ?></textarea>
                    </div>
                    <div class="col-6">
                        <label for="passing_score" class="form-label small fw-semibold">Nilai lulus (%)</label>
                        <input type="number" class="form-control form-control-sm" id="passing_score" name="passing_score" min="1" max="100" required value="<?= e($old['passing_score'] ?? $quiz['passing_score']) ?>">
                    </div>
                    <div class="col-6">
                        <label for="time_limit_minutes" class="form-label small fw-semibold">Batas waktu (menit)</label>
                        <input type="number" class="form-control form-control-sm" id="time_limit_minutes" name="time_limit_minutes" min="1" max="180" value="<?= e($old['time_limit_minutes'] ?? $quiz['time_limit_minutes']) ?>">
                    </div>
                    <div class="col-12 d-grid mt-2">
                        <button type="submit" class="btn btn-outline-success btn-sm">Simpan Pengaturan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">Tambah Soal Baru</h2>
                <form method="post" action="<?= e(url('/guru/quizzes/' . (int) $quiz['id'] . '/questions')) ?>" enctype="multipart/form-data" class="row g-3">
                    <?= csrf_field() ?>
                    <div class="col-12">
                        <label for="question_text" class="form-label small fw-semibold">Pertanyaan <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="question_text" name="question_text" rows="3" minlength="5" required><?= e($old['question_text'] ?? '') ?></textarea>
                    </div>
                    <div class="col-md-6">
                        <label for="image" class="form-label small fw-semibold">Gambar soal <span class="text-muted fw-normal">(opsional)</span></label>
                        <input type="file" class="form-control" id="image" name="image" accept="image/jpeg,image/png,image/webp">
                        <div class="form-text">JPG, PNG, atau WEBP. Maksimal 2 MB.</div>
                    </div>
                    <div class="col-md-6">
                        <label for="order_position" class="form-label small fw-semibold">Urutan <span class="text-muted fw-normal">(opsional)</span></label>
                        <input type="number" class="form-control" id="order_position" name="order_position" min="1" value="<?= e($old['order_position'] ?? '') ?>" placeholder="Otomatis">
                    </div>
                    <div class="col-12">
                        <div class="small fw-semibold mb-2">Opsi jawaban (2–4 opsi, pilih tepat satu jawaban benar) <span class="text-danger">*</span></div>
                        <?php foreach ($oldOptions as $idx => $optText): ?>
                            <div class="input-group mb-2">
                                <span class="input-group-text">
                                    <input class="form-check-input mt-0" type="radio" name="correct_option" value="<?= e($idx) ?>" <?= $oldCorrect === (string) $idx ? 'checked' : '' ?> aria-label="Jawaban benar <?= e($letters[$idx] ?? $idx + 1) ?>">
                                    <?= e($letters[$idx] ?? (string) ($idx + 1)) ?>
                                </span>
                                <input type="text" class="form-control" name="options[<?= e($idx) ?>]" maxlength="255" value="<?= e($optText) ?>" placeholder="Teks opsi <?= e($letters[$idx] ?? $idx + 1) ?>">
                            </div>
                        <?php endforeach; ?>
                        <div class="form-text">Kosongkan opsi yang tidak dipakai. Pilih radio di kiri untuk menandai jawaban benar.</div>
                    </div>
                    <div class="col-12">
                        <label for="explanation" class="form-label small fw-semibold">Pembahasan <span class="text-muted fw-normal">(opsional)</span></label>
                        <textarea class="form-control" id="explanation" name="explanation" rows="2" maxlength="1000"><?= e($old['explanation'] ?? '') ?></textarea>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-success">Tambah Soal</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 pt-4">
                <h2 class="h6 fw-bold mb-0">Daftar Soal (<?= e(count($questions)) ?>)</h2>
            </div>
            <div class="card-body pt-2">
                <?php if ($questions === []): ?>
                    <p class="small text-muted mb-0">Belum ada soal. Tambahkan soal pertama melalui form di atas.</p>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($questions as $qIdx => $q): ?>
                            <div class="border rounded-3 p-3">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div class="small">
                                        <span class="fw-bold text-success-emphasis">Soal <?= e($qIdx + 1) ?>.</span>
                                        <span class="fw-semibold"><?= e($q['question_text']) ?></span>
                                        <?php if (!empty($q['image_path'])): ?>
                                            <div class="mt-2"><img src="<?= e(url((string) $q['image_path'])) ?>" alt="Gambar soal <?= e($qIdx + 1) ?>" class="img-fluid rounded border" style="max-height: 160px;"></div>
                                        <?php endif; ?>
                                        <ul class="list-unstyled mt-2 mb-0">
                                            <?php foreach ($q['options'] as $opt): ?>
                                                <li class="<?= (int) $opt['is_correct'] === 1 ? 'text-success fw-semibold' : 'text-muted' ?>">
                                                    <?= (int) $opt['is_correct'] === 1 ? '✓' : '•' ?> <?= e($opt['option_text']) ?>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                    <div class="d-flex flex-column gap-1">
                                        <a href="<?= e(url('/guru/questions/' . (int) $q['id'] . '/edit')) ?>" class="btn btn-outline-secondary btn-sm">Edit</a>
                                        <form method="post" action="<?= e(url('/guru/questions/' . (int) $q['id'] . '/delete')) ?>" onsubmit="return confirm('Hapus soal ini?');">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-outline-danger btn-sm w-100" <?= (int) ($q['usage_count'] ?? 0) > 0 ? 'disabled title="Sudah dijawab pengguna"' : '' ?>>Hapus</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
