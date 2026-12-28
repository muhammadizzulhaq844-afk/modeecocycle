<?php
$isEdit = ($mode ?? 'create') === 'edit';
$actionUrl = $isEdit
    ? url('/admin/waste-banks/' . (int) $bank['id'])
    : url('/admin/waste-banks');
$oldActive = old('is_active', (string) ($bank['is_active'] ?? '1'));
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-1">
                <li class="breadcrumb-item"><a href="<?= e(url('/admin/waste-banks')) ?>">Bank Sampah</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= $isEdit ? 'Edit Bank Sampah' : 'Tambah Bank Sampah' ?></li>
            </ol>
        </nav>
        <h1 class="h3 fw-bold mb-0"><?= $isEdit ? 'Edit Bank Sampah' : 'Tambah Bank Sampah' ?></h1>
    </div>
    <a href="<?= e(url('/admin/waste-banks')) ?>" class="btn btn-outline-secondary btn-sm align-self-start">Kembali</a>
</div>

<div class="card border-0 shadow-sm" style="max-width: 760px;">
    <div class="card-body p-4">
        <form method="post" action="<?= e($actionUrl) ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-8">
                    <label for="bankName" class="form-label">Nama bank sampah</label>
                    <input type="text" class="form-control" id="bankName" name="name"
                           value="<?= old('name', $bank['name'] ?? '') ?>"
                           required minlength="3" maxlength="120" placeholder="Contoh: Bank Sampah Sekolah">
                    <div class="form-text">Slug unik dibuat otomatis dari nama bank sampah.</div>
                </div>
                <div class="col-md-4">
                    <label for="bankActive" class="form-label">Status</label>
                    <select class="form-select" id="bankActive" name="is_active" required>
                        <option value="1"<?= $oldActive === '1' ? ' selected' : '' ?>>Aktif</option>
                        <option value="0"<?= $oldActive === '0' ? ' selected' : '' ?>>Nonaktif</option>
                    </select>
                </div>
                <div class="col-12">
                    <label for="bankAddress" class="form-label">Alamat</label>
                    <input type="text" class="form-control" id="bankAddress" name="address"
                           value="<?= old('address', $bank['address'] ?? '') ?>"
                           required minlength="5" maxlength="255" placeholder="Contoh: Jl. Lingkungan Hijau No. 1">
                </div>
                <div class="col-md-6">
                    <label for="bankCity" class="form-label">Kota <span class="text-muted fw-normal">(opsional)</span></label>
                    <input type="text" class="form-control" id="bankCity" name="city" maxlength="100"
                           value="<?= old('city', $bank['city'] ?? '') ?>" placeholder="Contoh: Kota Hijau">
                </div>
                <div class="col-md-6">
                    <label for="bankPhone" class="form-label">Telepon <span class="text-muted fw-normal">(opsional)</span></label>
                    <input type="text" class="form-control" id="bankPhone" name="phone" maxlength="30"
                           value="<?= old('phone', $bank['phone'] ?? '') ?>" placeholder="Contoh: 0220000002">
                </div>
                <div class="col-12">
                    <label for="bankHours" class="form-label">Jam operasional <span class="text-muted fw-normal">(opsional)</span></label>
                    <input type="text" class="form-control" id="bankHours" name="operating_hours" maxlength="120"
                           value="<?= old('operating_hours', $bank['operating_hours'] ?? '') ?>" placeholder="Contoh: Senin-Jumat, 07.00-14.00">
                </div>
                <div class="col-12">
                    <label for="bankDescription" class="form-label">Deskripsi <span class="text-muted fw-normal">(opsional)</span></label>
                    <textarea class="form-control" id="bankDescription" name="description" rows="3" maxlength="255"
                              placeholder="Keterangan singkat bank sampah"><?= old('description', $bank['description'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-success"><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Bank Sampah' ?></button>
                <a href="<?= e(url('/admin/waste-banks')) ?>" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
