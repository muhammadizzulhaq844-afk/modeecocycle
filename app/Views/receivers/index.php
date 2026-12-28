<?php
$totalReceivers = count($receivers);
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Daftar Penerima</h1>
        <p class="text-secondary mb-0">Semua penerima setoran yang aktif dan siap menerima sampah. Pilih penerima tujuan saat mengajukan setoran.</p>
    </div>
    <?php if (!empty($canSubmit)): ?>
        <div class="d-flex flex-wrap gap-2 align-self-start align-self-md-center">
            <a href="<?= e(url('/waste-banks')) ?>" class="btn btn-outline-success btn-sm">Lokasi Penerima</a>
            <a href="<?= e(url('/deposits/create')) ?>" class="btn btn-success btn-sm">+ Ajukan Setoran</a>
        </div>
    <?php endif; ?>
</div>

<?php if ($totalReceivers === 0): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5 text-muted">
            <h2 class="h6 fw-bold mb-1">Belum ada penerima aktif</h2>
            <p class="small mb-0">Belum ada penerima yang melengkapi profil dan lokasi penerimaan sampah.</p>
        </div>
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($receivers as $receiver): ?>
            <?php $cats = $receiver['categories'] ?? []; ?>
            <div class="col-md-6 col-xl-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <h2 class="h6 fw-bold mb-0"><?= e($receiver['name']) ?></h2>
                            <span class="badge text-bg-success">Aktif</span>
                        </div>
                        <p class="small text-secondary mb-2">
                            <?= e($receiver['location_name']) ?><?= $receiver['city'] !== '' ? ', ' . e($receiver['city']) : '' ?>
                        </p>
                        <?php if (!empty($receiver['description'])): ?>
                            <p class="small text-muted mb-2"><?= e($receiver['description']) ?></p>
                        <?php endif; ?>
                        <?php if ($receiver['address'] !== ''): ?>
                            <p class="small text-muted mb-2"><?= e($receiver['address']) ?></p>
                        <?php endif; ?>
                        <ul class="list-unstyled small text-secondary mb-3">
                            <?php if ($receiver['wa_number'] !== ''): ?>
                                <li class="mb-1"><span class="text-muted">No. WA:</span> <?= e($receiver['wa_number']) ?></li>
                            <?php endif; ?>
                            <?php if ($receiver['bank_name'] !== ''): ?>
                                <li class="mb-1"><span class="text-muted">Lokasi/Bank:</span> <?= e($receiver['bank_name']) ?></li>
                            <?php endif; ?>
                            <li class="mb-1"><span class="text-muted">Kurs koin:</span> 1 koin = Rp<?= e(number_format($receiver['coin_rate'], 2)) ?></li>
                            <li class="mb-1"><span class="text-muted">Kategori diterima:</span> <?= e(count($cats)) ?></li>
                        </ul>
                        <?php if (count($cats) > 0): ?>
                            <div class="mb-3">
                                <div class="d-flex flex-wrap gap-1">
                                    <?php foreach (array_slice($cats, 0, 6) as $cat): ?>
                                        <span class="badge text-bg-light border fw-normal">
                                            <?= e($cat['name']) ?>
                                        </span>
                                    <?php endforeach; ?>
                                    <?php if (count($cats) > 6): ?>
                                        <span class="badge text-bg-light border fw-normal">+<?= e(count($cats) - 6) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        <div class="mt-auto d-flex flex-wrap gap-2">
                            <?php if (!empty($canSubmit)): ?>
                                <a href="<?= e(url('/deposits/create?receiver_id=' . (int) $receiver['id'])) ?>" class="btn btn-success btn-sm">Ajukan Setoran</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
