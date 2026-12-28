<?php
$isEdit = ($mode ?? 'create') === 'edit';
$actionUrl = $isEdit
    ? url('/admin/waste-categories/' . (int) $category['id'])
    : url('/admin/waste-categories');

$oldUnit = old('unit', $category['unit'] ?? 'kg');
$oldActive = old('is_active', (string) ($category['is_active'] ?? '1'));
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-1">
                <li class="breadcrumb-item"><a href="<?= e(url('/admin/waste-categories')) ?>">Kategori Sampah</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= $isEdit ? 'Edit Kategori' : 'Tambah Kategori' ?></li>
            </ol>
        </nav>
        <h1 class="h3 fw-bold mb-0"><?= $isEdit ? 'Edit Kategori Sampah' : 'Tambah Kategori Sampah' ?></h1>
    </div>
    <a href="<?= e(url('/admin/waste-categories')) ?>" class="btn btn-outline-secondary btn-sm align-self-start">Kembali</a>
</div>

<?php if ($isEdit && (int) ($usageCount ?? 0) > 0): ?>
    <div class="alert alert-info shadow-sm small" role="alert">
        Kategori ini telah digunakan pada <strong><?= e($usageCount) ?></strong> data setoran sehingga tidak dapat dihapus.
        Perubahan tarif poin hanya berlaku untuk setoran baru.
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm" style="max-width: 720px;">
    <div class="card-body p-4">
        <form method="post" action="<?= e($actionUrl) ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-8">
                    <label for="catName" class="form-label">Nama kategori</label>
                    <input type="text" class="form-control" id="catName" name="name"
                           value="<?= old('name', $category['name'] ?? '') ?>"
                           required minlength="2" maxlength="80" placeholder="Contoh: Plastik PET">
                    <div class="form-text">Slug unik dibuat otomatis dari nama kategori.</div>
                </div>
                <div class="col-md-4">
                    <label for="catActive" class="form-label">Status</label>
                    <select class="form-select" id="catActive" name="is_active" required>
                        <option value="1"<?= $oldActive === '1' ? ' selected' : '' ?>>Aktif</option>
                        <option value="0"<?= $oldActive === '0' ? ' selected' : '' ?>>Nonaktif</option>
                    </select>
                </div>
                <div class="col-12">
                    <label for="catDescription" class="form-label">Deskripsi / contoh barang <span class="text-muted fw-normal">(opsional)</span></label>
                    <textarea class="form-control" id="catDescription" name="description" rows="3"
                              maxlength="255" placeholder="Contoh: Botol minuman bersih, wadah makanan plastik daur ulang."><?= old('description', $category['description'] ?? '') ?></textarea>
                </div>
                <div class="col-md-6">
                    <label for="catUnit" class="form-label">Satuan</label>
                    <select class="form-select" id="catUnit" name="unit" required>
                        <?php foreach ($units as $unit): ?>
                            <option value="<?= e($unit) ?>"<?= $oldUnit === $unit ? ' selected' : '' ?>>
                                <?= e($unit) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="catPoints" class="form-label">Poin eco per satuan</label>
                    <input type="number" class="form-control" id="catPoints" name="eco_points_per_unit"
                           value="<?= old('eco_points_per_unit', $category['eco_points_per_unit'] ?? '0.00') ?>"
                           min="0" max="999999.99" step="0.01" required>
                    <div class="form-text">Nilai tidak boleh negatif. Isi <strong>0</strong> jika kategori ini tidak memberi poin (penyetor tidak mendapat poin untuk kategori ini).</div>
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-success"><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Kategori' ?></button>
                <a href="<?= e(url('/admin/waste-categories')) ?>" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
