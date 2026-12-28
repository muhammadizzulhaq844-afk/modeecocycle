<?php
$totalBanks = count($banks);
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Bank Sampah</h1>
        <p class="text-secondary mb-0">Pilih bank sampah tujuan, lihat kategori yang diterima, lalu ajukan setoran sampah Anda.</p>
    </div>
    <?php if (!empty($canSubmit)): ?>
        <div class="d-flex flex-wrap gap-2 align-self-start align-self-md-center">
            <a href="<?= e(url('/deposits')) ?>" class="btn btn-outline-success btn-sm">Riwayat Pengajuan</a>
            <a href="<?= e(url('/deposits/create')) ?>" class="btn btn-success btn-sm">+ Ajukan Setoran</a>
        </div>
    <?php endif; ?>
</div>

<?php if ($totalBanks === 0): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5 text-muted">
            <h2 class="h6 fw-bold mb-1">Belum ada bank sampah aktif</h2>
            <p class="small mb-0">Admin belum mengaktifkan bank sampah. Silakan hubungi admin terlebih dahulu.</p>
        </div>
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($banks as $bank): ?>
            <?php $cats = $categoriesByBank[(int) $bank['id']] ?? []; ?>
            <div class="col-md-6 col-xl-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <h2 class="h6 fw-bold mb-0"><?= e($bank['name']) ?></h2>
                            <span class="badge text-bg-success">Aktif</span>
                        </div>
                        <p class="small text-secondary mb-2"><?= e($bank['description'] ?? 'Bank sampah untuk pengumpulan sampah pilah.') ?></p>
                        <ul class="list-unstyled small text-secondary mb-3">
                            <li class="mb-1"><span class="text-muted">Alamat:</span> <?= e($bank['address']) ?><?= ($bank['city'] ?? '') !== '' ? ', ' . e($bank['city']) : '' ?></li>
                            <?php if (($bank['operating_hours'] ?? '') !== ''): ?>
                                <li class="mb-1"><span class="text-muted">Jam operasional:</span> <?= e($bank['operating_hours']) ?></li>
                            <?php endif; ?>
                            <?php if (($bank['phone'] ?? '') !== ''): ?>
                                <li class="mb-1"><span class="text-muted">Telepon:</span> <?= e($bank['phone']) ?></li>
                            <?php endif; ?>
                        </ul>
                        <div class="mb-3">
                            <div class="small text-muted mb-1"><?= e(count($cats)) ?> kategori diterima:</div>
                            <div class="d-flex flex-wrap gap-1">
                                <?php foreach ($cats as $cat): ?>
                                    <span class="badge text-bg-light border fw-normal">
                                        <?= e($cat['name']) ?> &middot; <?= e(number_format((float) $cat['eco_points_per_unit'], 2)) ?>/<?= e($cat['unit']) ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="mt-auto d-flex flex-wrap gap-2">
                            <a href="<?= e(url('/waste-banks/' . (int) $bank['id'])) ?>" class="btn btn-outline-success btn-sm">Lihat Detail</a>
                            <?php if (!empty($canSubmit)): ?>
                                <a href="<?= e(url('/deposits/create?bank_id=' . (int) $bank['id'])) ?>" class="btn btn-success btn-sm">Ajukan Setoran</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
