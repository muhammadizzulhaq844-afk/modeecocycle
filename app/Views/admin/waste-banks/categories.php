<?php
$hasCategories = count($categories) > 0;
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-1">
                <li class="breadcrumb-item"><a href="<?= e(url('/admin/waste-banks')) ?>">Bank Sampah</a></li>
                <li class="breadcrumb-item active" aria-current="page">Kategori &amp; Tarif</li>
            </ol>
        </nav>
        <h1 class="h3 fw-bold mb-0">Kategori Bank Sampah</h1>
        <p class="text-secondary mb-0"><?= e($bank['name']) ?> &middot; atur kategori yang diterima dan tarif poin per satuan.</p>
    </div>
    <div class="d-flex flex-wrap gap-2 align-self-start align-self-md-center">
        <a href="<?= e(url('/admin/waste-categories')) ?>" class="btn btn-outline-success btn-sm">Kategori Sampah Global</a>
        <a href="<?= e(url('/admin/waste-banks')) ?>" class="btn btn-outline-secondary btn-sm">Kembali</a>
    </div>
</div>

<div class="alert alert-info small shadow-sm" role="alert">
    Tarif di halaman ini berlaku untuk <strong>pengajuan baru</strong> di bank ini. Pengajuan yang sudah dibuat memakai tarif snapshot saat pengajuan dibuat.
    Kategori global yang nonaktif tidak dapat dipilih penyetor meskipun diterima di bank ini.
</div>

<div class="card border-0 shadow-sm">
    <?php if (!$hasCategories): ?>
        <div class="card-body text-center text-muted py-5">
            Belum ada kategori sampah global. <a href="<?= e(url('/admin/waste-categories/create')) ?>">Tambah kategori terlebih dahulu</a>.
        </div>
    <?php else: ?>
        <form method="post" action="<?= e(url('/admin/waste-banks/' . (int) $bank['id'] . '/categories')) ?>">
            <?= csrf_field() ?>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                    <tr>
                        <th scope="col">Kategori</th>
                        <th scope="col">Satuan</th>
                        <th scope="col">Tarif default</th>
                        <th scope="col">Diterima di bank ini</th>
                        <th scope="col">Tarif poin bank (per satuan)</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($categories as $cat): ?>
                        <?php
                        $cid = (int) $cat['category_id'];
                        $isMapped = $cat['mapping_id'] !== null;
                        $accepted = $isMapped && (int) $cat['bank_is_active'] === 1;
                        $rate = $isMapped ? (string) $cat['bank_points'] : (string) $cat['default_points'];
                        ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($cat['name']) ?></div>
                                <?php if ((int) $cat['category_is_active'] !== 1): ?>
                                    <span class="badge text-bg-secondary">Kategori nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e($cat['unit']) ?></td>
                            <td class="text-nowrap"><?= e(number_format((float) $cat['default_points'], 2)) ?> / <?= e($cat['unit']) ?></td>
                            <td style="min-width: 190px;">
                                <select class="form-select form-select-sm" name="categories[<?= $cid ?>][is_active]" aria-label="Status kategori <?= e($cat['name']) ?>">
                                    <option value="1"<?= $accepted ? ' selected' : '' ?>>Diterima</option>
                                    <option value="0"<?= !$accepted ? ' selected' : '' ?>>Tidak diterima</option>
                                </select>
                            </td>
                            <td style="min-width: 190px;">
                                <div class="input-group input-group-sm">
                                    <input type="number" class="form-control" name="categories[<?= $cid ?>][eco_points_per_unit]"
                                           value="<?= e($rate) ?>" min="0" max="100000" step="0.01" required
                                           aria-label="Tarif poin <?= e($cat['name']) ?>">
                                    <span class="input-group-text">/ <?= e($cat['unit']) ?></span>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white border-0 d-flex flex-wrap gap-2 py-3">
                <button type="submit" class="btn btn-success">Simpan Kategori &amp; Tarif</button>
                <a href="<?= e(url('/admin/waste-banks')) ?>" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    <?php endif; ?>
</div>
