<?php
$old = $_SESSION['_old'] ?? [];
$options = array_values($options);
while (count($options) < 4) {
    $options[] = ['option_text' => '', 'is_correct' => 0];
}
$correctId = 0;
foreach ($options as $opt) {
    if ((int) $opt['is_correct'] === 1) {
        $correctId = (int) $opt['id'];
    }
}
$oldOptions = is_array($old['options'] ?? null) ? array_values($old['options']) : null;
$oldCorrect = (string) ($old['correct_option'] ?? '');
$letters = ['A', 'B', 'C', 'D'];
?>
<div class="row justify-content-center">
    <div class="col-12 col-lg-9">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="<?= e(url('/guru/quizzes')) ?>">Kuis Saya</a></li>
                <li class="breadcrumb-item"><a href="<?= e(url('/guru/quizzes/' . (int) $quiz['id'] . '/edit')) ?>"><?= e($quiz['title']) ?></a></li>
                <li class="breadcrumb-item active" aria-current="page">Edit Soal</li>
            </ol>
        </nav>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h1 class="h5 fw-bold mb-3">Edit Soal</h1>

                <form method="post" action="<?= e(url('/guru/questions/' . (int) $question['id'])) ?>" enctype="multipart/form-data" class="row g-3">
                    <?= csrf_field() ?>
                    <div class="col-12">
                        <label for="question_text" class="form-label fw-semibold">Pertanyaan <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="question_text" name="question_text" rows="3" minlength="5" required><?= e($old['question_text'] ?? $question['question_text']) ?></textarea>
                    </div>

                    <div class="col-md-6">
                        <label for="image" class="form-label fw-semibold">Gambar soal <span class="text-muted fw-normal">(opsional)</span></label>
                        <input type="file" class="form-control" id="image" name="image" accept="image/jpeg,image/png,image/webp">
                        <div class="form-text">JPG, PNG, atau WEBP. Maksimal 2 MB.</div>
                        <?php if (!empty($question['image_path'])): ?>
                            <div class="mt-2">
                                <img src="<?= e(url((string) $question['image_path'])) ?>" alt="Gambar soal saat ini" class="img-fluid rounded border" style="max-height: 160px;">
                            </div>
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" id="remove_image" name="remove_image" value="1">
                                <label class="form-check-label small" for="remove_image">Hapus gambar saat ini</label>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label for="order_position" class="form-label fw-semibold">Urutan</label>
                        <input type="number" class="form-control" id="order_position" name="order_position" min="1" value="<?= e($old['order_position'] ?? $question['order_position']) ?>">
                    </div>

                    <div class="col-12">
                        <div class="small fw-semibold mb-2">Opsi jawaban (2–4 opsi, tepat satu jawaban benar) <span class="text-danger">*</span></div>
                        <?php if ($isUsed): ?>
                            <div class="alert alert-warning small">Opsi jawaban dikunci karena soal sudah pernah dijawab pengguna. Anda masih dapat mengubah teks, gambar, dan pembahasan.</div>
                        <?php endif; ?>
                        <?php foreach ($options as $idx => $opt): ?>
                            <div class="input-group mb-2">
                                <span class="input-group-text">
                                    <input class="form-check-input mt-0" type="radio" name="correct_option" value="<?= e($idx) ?>"
                                        <?= ($oldCorrect !== '' ? $oldCorrect === (string) $idx : $correctId === (int) $opt['id']) ? 'checked' : '' ?>
                                        <?= $isUsed ? 'disabled' : '' ?> aria-label="Jawaban benar <?= e($letters[$idx] ?? $idx + 1) ?>">
                                    <?= e($letters[$idx] ?? (string) ($idx + 1)) ?>
                                </span>
                                <input type="text" class="form-control" name="options[<?= e($idx) ?>]" maxlength="255" required
                                       value="<?= e($oldOptions[$idx] ?? $opt['option_text']) ?>" placeholder="Teks opsi <?= e($letters[$idx] ?? $idx + 1) ?>"
                                       <?= $isUsed ? 'readonly' : '' ?>>
                            </div>
                        <?php endforeach; ?>
                        <?php if ($isUsed): ?>
                            <input type="hidden" name="options[0]" value="">
                        <?php endif; ?>
                    </div>

                    <div class="col-12">
                        <label for="explanation" class="form-label fw-semibold">Pembahasan <span class="text-muted fw-normal">(opsional)</span></label>
                        <textarea class="form-control" id="explanation" name="explanation" rows="3" maxlength="1000"><?= e($old['explanation'] ?? $question['explanation']) ?></textarea>
                    </div>

                    <div class="col-12 d-flex flex-wrap gap-2 pt-2">
                        <button type="submit" class="btn btn-success">Simpan Soal</button>
                        <a href="<?= e(url('/guru/quizzes/' . (int) $quiz['id'] . '/edit')) ?>" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
