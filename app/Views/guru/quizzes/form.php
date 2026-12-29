<?php
$actionUrl = $mode === 'edit' ? url('/guru/quizzes/' . (int) $quiz['id']) : url('/guru/quizzes');
$val = static function (string $key, string $default = '') use ($quiz, $preselectedModule): string {
    $old = $_SESSION['_old'] ?? [];
    if (is_array($old) && array_key_exists($key, $old)) {
        return e($old[$key]);
    }
    $map = [
        'module_id' => (string) ($quiz['module_id'] ?? $preselectedModule ?? ''),
        'title' => (string) ($quiz['title'] ?? ''),
        'description' => (string) ($quiz['description'] ?? ''),
        'passing_score' => (string) ($quiz['passing_score'] ?? '70'),
        'time_limit_minutes' => (string) ($quiz['time_limit_minutes'] ?? ''),
    ];
    return e($map[$key] ?? $default);
};
?>
<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="<?= e(url('/guru/quizzes')) ?>">Kuis Saya</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= $mode === 'edit' ? 'Edit Kuis' : 'Buat Kuis' ?></li>
            </ol>
        </nav>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h1 class="h5 fw-bold mb-3"><?= $mode === 'edit' ? 'Pengaturan Kuis' : 'Buat Kuis Baru' ?></h1>
                <?php if ($mode === 'edit' && !empty($quiz['access_code'])): ?>
                    <div class="alert alert-success small">
                        Kode kuis: <strong class="font-monospace fs-5"><?= e($quiz['access_code']) ?></strong>. Berikan kode ini kepada pengguna agar mereka dapat bergabung lewat menu <strong>Gabung Kuis</strong>.
                    </div>
                <?php endif; ?>
                <form method="post" action="<?= e($actionUrl) ?>" class="row g-3">
                    <?= csrf_field() ?>
                    <div class="col-md-8">
                        <label for="title" class="form-label fw-semibold">Judul kuis <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="title" name="title" minlength="3" maxlength="150" required value="<?= $val('title') ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="module_id" class="form-label fw-semibold">Materi terkait <span class="text-muted fw-normal">(opsional)</span></label>
                        <select class="form-select" id="module_id" name="module_id">
                            <option value="">— Yang lainnya / Umum —</option>
                            <?php foreach ($modules as $mod): ?>
                                <option value="<?= e($mod['id']) ?>" <?= $val('module_id') === (string) $mod['id'] ? 'selected' : '' ?>><?= e($mod['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label for="description" class="form-label fw-semibold">Deskripsi</label>
                        <textarea class="form-control" id="description" name="description" rows="2" maxlength="255"><?= $val('description') ?></textarea>
                    </div>
                    <div class="col-md-6">
                        <label for="passing_score" class="form-label fw-semibold">Nilai lulus (%) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="passing_score" name="passing_score" min="1" max="100" required value="<?= $val('passing_score') ?>">
                    </div>
                    <div class="col-md-6">
                        <label for="time_limit_minutes" class="form-label fw-semibold">Batas waktu (menit) <span class="text-muted fw-normal">(opsional)</span></label>
                        <input type="number" class="form-control" id="time_limit_minutes" name="time_limit_minutes" min="1" max="180" value="<?= $val('time_limit_minutes') ?>">
                    </div>
                    <?php if ($mode === 'create'): ?>
                        <div class="col-12">
                            <hr class="my-2">
                            <div class="row g-3 align-items-end">
                                <div class="col-sm-6 col-md-4">
                                    <label for="question_count" class="form-label fw-semibold">Jumlah soal <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="question_count" name="question_count" min="1" max="30" value="<?= $val('question_count', '3') ?>" required>
                                </div>
                                <div class="col-sm-6 col-md-4">
                                    <button type="button" class="btn btn-outline-success w-100" id="generateQuestionsBtn">Atur Kolom Soal</button>
                                </div>
                                <div class="col-12 col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="publish_now" name="publish_now" value="1" checked>
                                        <label class="form-check-label small" for="publish_now">Langsung terbitkan (kode aktif)</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="small text-muted mb-2">Isi pertanyaan dan pilihan jawaban untuk setiap nomor. Klik lingkaran di sebelah kiri pilihan (A/B/C/D) untuk menentukan jawaban benar.</div>
                            <div id="quizQuestionsContainer"></div>
                        </div>
                    <?php endif; ?>
                    <div class="col-12 d-flex flex-wrap gap-2 pt-2">
                        <button type="submit" class="btn btn-success"><?= $mode === 'edit' ? 'Simpan Pengaturan' : 'Simpan Kuis & Soal' ?></button>
                        <a href="<?= e(url('/guru/quizzes')) ?>" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
