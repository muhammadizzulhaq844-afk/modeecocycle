<?php
$oldModule = old('module_id', $preselectedModule ?? '');
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-1">
                <li class="breadcrumb-item"><a href="<?= e(url('/admin/quizzes')) ?>">Kelola Kuis</a></li>
                <li class="breadcrumb-item active" aria-current="page">Tambah Kuis</li>
            </ol>
        </nav>
        <h1 class="h3 fw-bold mb-0">Tambah Kuis Baru</h1>
    </div>
    <a href="<?= e(url('/admin/quizzes')) ?>" class="btn btn-outline-secondary btn-sm align-self-start">Kembali</a>
</div>

<div class="card border-0 shadow-sm" style="max-width: 720px;">
    <div class="card-body p-4">
        <p class="small text-muted mb-4">
            Kuis baru dibuat sebagai <strong>Draft</strong>. Setelah disimpan, Anda dapat menambahkan soal pilihan ganda beserta pembahasannya lalu menerbitkan kuis.
        </p>
        <form method="post" action="<?= e(url('/admin/quizzes')) ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-12">
                    <label for="quizModule" class="form-label">Materi terkait</label>
                    <select class="form-select" id="quizModule" name="module_id" required>
                        <option value="">-- Pilih materi --</option>
                        <?php foreach ($modules as $mod): ?>
                            <option value="<?= e($mod['id']) ?>"<?= $oldModule === (string) $mod['id'] ? ' selected' : '' ?>>
                                <?= e($mod['title']) ?> (<?= e($mod['category']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label for="quizTitle" class="form-label">Judul kuis</label>
                    <input type="text" class="form-control" id="quizTitle" name="title"
                           value="<?= old('title') ?>" required minlength="3" maxlength="150"
                           placeholder="Contoh: Kuis Pengolahan Sampah Organik">
                </div>
                <div class="col-12">
                    <label for="quizDesc" class="form-label">Deskripsi singkat <span class="text-muted fw-normal">(opsional)</span></label>
                    <input type="text" class="form-control" id="quizDesc" name="description"
                           value="<?= old('description') ?>" maxlength="255">
                </div>
                <div class="col-md-6">
                    <label for="quizPassing" class="form-label">Nilai lulus (%)</label>
                    <input type="number" class="form-control" id="quizPassing" name="passing_score"
                           value="<?= old('passing_score', '70') ?>" min="1" max="100" required>
                </div>
                <div class="col-md-6">
                    <label for="quizTime" class="form-label">Batas waktu (menit, opsional)</label>
                    <input type="number" class="form-control" id="quizTime" name="time_limit_minutes"
                           value="<?= old('time_limit_minutes', '10') ?>" min="1" max="180" placeholder="Kosong = tanpa batas">
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-success">Buat Kuis &amp; Tambah Soal</button>
                <a href="<?= e(url('/admin/quizzes')) ?>" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
