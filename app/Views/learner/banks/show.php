<?php
$totalCategories = count($categories);
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-1">
                <li class="breadcrumb-item"><a href="<?= e(url('/waste-banks')) ?>">Bank Sampah</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= e($bank['name']) ?></li>
            </ol>
        </nav>
        <h1 class="h3 fw-bold mb-0"><?= e($bank['name']) ?></h1>
        <p class="text-secondary mb-0"><?= e($bank['address']) ?><?= ($bank['city'] ?? '') !== '' ? ', ' . e($bank['city']) : '' ?></p>
    </div>
    <div class="d-flex flex-wrap gap-2 align-self-start align-self-md-center">
        <a href="<?= e(url('/waste-banks')) ?>" class="btn btn-outline-secondary btn-sm">Kembali</a>
        <?php if (!empty($canSubmit)): ?>
            <a href="<?= e(url('/deposits/create?bank_id=' . (int) $bank['id'])) ?>" class="btn btn-success btn-sm">Ajukan Setoran ke Bank Ini</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 pt-4">
                <h2 class="h6 fw-bold mb-0">Kategori Sampah yang Diterima</h2>
            </div>
            <div class="card-body">
                <?php if ($totalCategories === 0): ?>
                    <p class="text-muted mb-0">Bank sampah ini belum memasang kategori aktif. Silakan hubungi admin.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                            <tr>
                                <th scope="col">Kategori</th>
                                <th scope="col" class="text-end">Tarif poin</th>
                                <th scope="col">Contoh barang</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($categories as $cat): ?>
                                <tr>
                                    <td class="fw-semibold"><?= e($cat['name']) ?></td>
                                    <td class="text-end text-nowrap">
                                        <?= e(number_format((float) $cat['eco_points_per_unit'], 2)) ?> poin / <?= e($cat['unit']) ?>
                                    </td>
                                    <td class="small text-secondary"><?= e(($cat['description'] ?? '') !== '' ? $cat['description'] : '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">Informasi Bank Sampah</h2>
                <dl class="row small mb-3">
                    <dt class="col-5 text-muted">Status</dt>
                    <dd class="col-7"><span class="badge text-bg-success">Aktif</span></dd>
                    <dt class="col-5 text-muted">Kota</dt>
                    <dd class="col-7"><?= e(($bank['city'] ?? '') !== '' ? $bank['city'] : '-') ?></dd>
                    <dt class="col-5 text-muted">Telepon</dt>
                    <dd class="col-7"><?= e(($bank['phone'] ?? '') !== '' ? $bank['phone'] : '-') ?></dd>
                    <dt class="col-5 text-muted">Jam operasional</dt>
                    <dd class="col-7"><?= e(($bank['operating_hours'] ?? '') !== '' ? $bank['operating_hours'] : '-') ?></dd>
                    <dt class="col-5 text-muted">Kategori diterima</dt>
                    <dd class="col-7"><?= e($totalCategories) ?> kategori</dd>
                </dl>
                <?php if (($bank['description'] ?? '') !== ''): ?>
                    <p class="small text-secondary mb-3"><?= e($bank['description']) ?></p>
                <?php endif; ?>
                <div class="alert alert-success small mb-0">
                    Tarif poin di atas berlaku untuk pengajuan baru. Poin akhir dihitung dari <strong>berat aktual</strong> hasil penimbangan admin.
                </div>
            </div>
        </div>
    </div>
</div>
