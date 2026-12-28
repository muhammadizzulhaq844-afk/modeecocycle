<?php
/**
 * Marketplace penerima sampah untuk beranda penyetor.
 * Variabel: $receivers (array), $totalReceivers (int)
 */
?>
<section class="mb-4" id="penerima-sampah">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
        <div>
            <h2 class="h4 fw-bold mb-1">Penerima Sampah</h2>
            <p class="text-secondary mb-0">Pilih penerima yang siap menerima setoran sampah Anda. Setiap penerima mempromosikan lokasi dan kategori yang diterima.</p>
        </div>
        <a href="<?= e(url('/receivers')) ?>" class="btn btn-outline-success btn-sm align-self-start align-self-md-center">Lihat semua penerima</a>
    </div>
    <?php if (empty($receivers)): ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-4 text-muted small">Belum ada penerima aktif.</div>
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($receivers as $receiver): ?>
                <?php $cats = $receiver['categories'] ?? []; ?>
                <div class="col-md-6 col-xl-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <h3 class="h6 fw-bold mb-0"><?= e($receiver['name']) ?></h3>
                                <span class="badge text-bg-success">Aktif</span>
                            </div>
                            <p class="small text-secondary mb-2">
                                <?= e($receiver['location_name']) ?><?= $receiver['city'] !== '' ? ', ' . e($receiver['city']) : '' ?>
                            </p>
                            <?php if (!empty($receiver['description'])): ?>
                                <p class="small text-muted mb-2"><?= e($receiver['description']) ?></p>
                            <?php endif; ?>
                            <?php if (count($cats) > 0): ?>
                                <div class="mb-2">
                                    <div class="d-flex flex-wrap gap-1">
                                        <?php foreach (array_slice($cats, 0, 5) as $cat): ?>
                                            <span class="badge text-bg-light border fw-normal"><?= e($cat['name']) ?></span>
                                        <?php endforeach; ?>
                                        <?php if (count($cats) > 5): ?>
                                            <span class="badge text-bg-light border fw-normal">+<?= e(count($cats) - 5) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <ul class="list-unstyled small text-secondary mb-3">
                                <li class="mb-1"><span class="text-muted">Kurs koin:</span> 1 koin = Rp<?= e(number_format($receiver['coin_rate'], 2)) ?></li>
                            </ul>
                            <div class="mt-auto d-flex flex-wrap gap-2">
                                <a href="<?= e(url('/deposits/create?receiver_id=' . (int) $receiver['id'])) ?>" class="btn btn-success btn-sm">Ajukan Setoran</a>
                                <a href="<?= e(url('/receivers')) ?>" class="btn btn-outline-secondary btn-sm">Detail</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if ($totalReceivers > 6): ?>
            <div class="text-center mt-3">
                <a href="<?= e(url('/receivers')) ?>" class="btn btn-outline-success btn-sm">Lihat <?= e($totalReceivers - 6) ?> penerima lainnya</a>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>
