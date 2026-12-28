<?php
$isEdit = ($mode ?? 'create') === 'edit';
$actionUrl = $isEdit ? url('/admin/materials/' . (int) $module['id']) : url('/admin/materials');
$oldCategory = old('category', $module['category'] ?? 'Organik');
$oldPublished = old('is_published', (string) ($module['is_published'] ?? '0'));
$currentCover = (string) ($module['cover_image'] ?? '/assets/img/modules/3r.svg');
$oldPreset = old('cover_preset', array_key_exists($currentCover, $defaultIllustrations) ? $currentCover : '');
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-1">
                <li class="breadcrumb-item"><a href="<?= e(url('/admin/materials')) ?>">Kelola Materi</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= $isEdit ? 'Edit Materi' : 'Tambah Materi' ?></li>
            </ol>
        </nav>
        <h1 class="h3 fw-bold mb-0"><?= $isEdit ? 'Edit Materi Edukasi' : 'Tambah Materi Edukasi' ?></h1>
    </div>
    <div class="d-flex gap-2 align-self-start">
        <?php if ($isEdit): ?>
            <a href="<?= e(url('/admin/quizzes/create') . '?module_id=' . (int) $module['id']) ?>" class="btn btn-outline-success btn-sm">+ Tambah Kuis</a>
            <a href="<?= e(url('/materials/' . $module['slug'])) ?>" class="btn btn-outline-secondary btn-sm">Pratinjau</a>
        <?php endif; ?>
        <a href="<?= e(url('/admin/materials')) ?>" class="btn btn-outline-secondary btn-sm">Kembali</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <form method="post" action="<?= e($actionUrl) ?>" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label for="modTitle" class="form-label">Judul materi</label>
                            <input type="text" class="form-control" id="modTitle" name="title"
                                   value="<?= old('title', $module['title'] ?? '') ?>"
                                   required minlength="3" maxlength="150" placeholder="Contoh: Pengolahan Sampah Organik">
                        </div>
                        <div class="col-md-4">
                            <label for="modCategory" class="form-label">Kategori edukasi</label>
                            <select class="form-select" id="modCategory" name="category" required>
                                <?php foreach ($categoryOptions as $cat): ?>
                                    <option value="<?= e($cat) ?>"<?= $oldCategory === $cat ? ' selected' : '' ?>><?= e($cat) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12">
                            <label for="modSummary" class="form-label">Ringkasan singkat</label>
                            <input type="text" class="form-control" id="modSummary" name="summary"
                                   value="<?= old('summary', $module['summary'] ?? '') ?>"
                                   required minlength="10" maxlength="255" placeholder="Ringkasan yang tampil pada kartu edukasi.">
                        </div>

                        <div class="col-12">
                            <label for="modContent" class="form-label">Isi materi (HTML aman)</label>
                            <textarea class="form-control font-monospace small" id="modContent" name="content" rows="12"
                                      required minlength="20"><?= old('content', $module['content'] ?? '') ?></textarea>
                            <div class="form-text">
                                Tag aman yang diizinkan: <code>&lt;h2&gt;</code>, <code>&lt;h3&gt;</code>, <code>&lt;p&gt;</code>,
                                <code>&lt;ul&gt;</code>, <code>&lt;ol&gt;</code>, <code>&lt;li&gt;</code>, <code>&lt;strong&gt;</code>,
                                <code>&lt;em&gt;</code>, <code>&lt;blockquote&gt;</code>, <code>&lt;table&gt;</code>, <code>&lt;img&gt;</code>.
                                Script dan atribut berbahaya disaring otomatis oleh server.
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label for="modMinutes" class="form-label">Estimasi baca (menit)</label>
                            <input type="number" class="form-control" id="modMinutes" name="estimated_minutes"
                                   value="<?= old('estimated_minutes', $module['estimated_minutes'] ?? '5') ?>"
                                   min="1" max="300">
                        </div>
                        <div class="col-md-4">
                            <label for="modOrder" class="form-label">Urutan tampil</label>
                            <input type="number" class="form-control" id="modOrder" name="order_position"
                                   value="<?= old('order_position', $module['order_position'] ?? '0') ?>"
                                   min="0" max="9999">
                        </div>
                        <div class="col-md-4">
                            <label for="modPublished" class="form-label">Status publikasi</label>
                            <select class="form-select" id="modPublished" name="is_published" required>
                                <option value="0"<?= $oldPublished === '0' ? ' selected' : '' ?>>Draft</option>
                                <option value="1"<?= $oldPublished === '1' ? ' selected' : '' ?>>Terbit</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="modPreset" class="form-label">Pilih ilustrasi bawaan</label>
                            <select class="form-select" id="modPreset" name="cover_preset">
                                <option value="">-- Pertahankan / tanpa preset --</option>
                                <?php foreach ($defaultIllustrations as $path => $label): ?>
                                    <option value="<?= e($path) ?>"<?= $oldPreset === $path ? ' selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="modCoverFile" class="form-label">Atau unggah gambar sampul <span class="text-muted fw-normal">(opsional)</span></label>
                            <input type="file" class="form-control" id="modCoverFile" name="cover_image" accept="image/jpeg,image/png,image/webp">
                            <div class="form-text">JPG, PNG, atau WEBP maksimal 2 MB.</div>
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-success"><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Materi' ?></button>
                        <a href="<?= e(url('/admin/materials')) ?>" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white border-0 pt-4">
                <h2 class="h6 fw-bold mb-0">Pratinjau sampul</h2>
            </div>
            <div class="card-body">
                <img src="<?= e(url($currentCover)) ?>" alt="Sampul materi" class="img-fluid rounded-3 border">
            </div>
        </div>

        <?php if ($isEdit): ?>
            <div class="card border-0 shadow-sm">
                <div class="card-body small">
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">Jumlah kuis terkait</span>
                        <strong><?= e($quizCount ?? 0) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">Riwayat belajar siswa</span>
                        <strong><?= e($progressCount ?? 0) ?></strong>
                    </div>
                    <hr>
                    <a href="<?= e(url('/admin/quizzes') . '?module_id=' . (int) $module['id']) ?>" class="btn btn-outline-success btn-sm w-100">
                        Lihat Kuis Materi Ini
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
