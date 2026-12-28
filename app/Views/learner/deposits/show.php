<?php
$status = (string) $deposit['status'];
$statusLabels = ['pending' => 'Menunggu verifikasi', 'approved' => 'Disetujui (siap diselesaikan)', 'completed' => 'Selesai', 'rejected' => 'Ditolak'];
$statusBadges = ['pending' => 'text-bg-warning', 'approved' => 'text-bg-info', 'completed' => 'text-bg-success', 'rejected' => 'text-bg-danger'];
$isPending = $status === 'pending';
$isApproved = $status === 'approved';
$isCompleted = $status === 'completed';
$isRejected = $status === 'rejected';
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Detail Pengajuan #<?= e($deposit['id']) ?></h1>
        <p class="text-secondary mb-0">Dikirim <?= e(format_datetime($deposit['created_at'] ?? null)) ?> &bull; Penerima: <?= e($deposit['receiver_name'] ?? '-') ?> &bull; <?= e($deposit['bank_name']) ?></p>
    </div>
    <div class="d-flex flex-wrap gap-2 align-self-start align-self-md-center">
        <a href="<?= e(url('/deposits')) ?>" class="btn btn-outline-secondary btn-sm">Kembali</a>
        <a href="<?= e(url('/deposits/create?receiver_id=' . (int) ($deposit['receiver_id'] ?? 0))) ?>" class="btn btn-success btn-sm">+ Ajukan Lagi</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-0 pt-4 d-flex justify-content-between align-items-center gap-2">
                <h2 class="h6 fw-bold mb-0">Item yang Diajukan</h2>
                <span class="badge <?= e($statusBadges[$status] ?? 'text-bg-light') ?>"><?= e($statusLabels[$status] ?? ucfirst($status)) ?></span>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table align-middle mb-0 small">
                        <thead class="table-light">
                        <tr>
                            <th scope="col">Kategori</th>
                            <th scope="col" class="text-end">Perkiraan</th>
                            <th scope="col" class="text-end">Berat aktual</th>
                            <th scope="col" class="text-end">Tarif saat pengajuan</th>
                            <th scope="col" class="text-end">Poin</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($items as $item): ?>
                            <?php
                            $unit = (string) $item['unit'];
                            $rate = (float) $item['points_per_unit'];
                            ?>
                            <tr>
                                <td class="fw-semibold"><?= e($item['category_name']) ?></td>
                                <td class="text-end text-nowrap"><?= e(number_format((float) $item['estimated_weight'], 2)) ?> <?= e($unit) ?></td>
                                <td class="text-end text-nowrap">
                                    <?php if ($item['actual_weight'] !== null): ?>
                                        <span class="fw-semibold"><?= e(number_format((float) $item['actual_weight'], 2)) ?> <?= e($unit) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">Belum ditimbang</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap"><?= e(number_format($rate, 2)) ?> poin/<?= e($unit) ?></td>
                                <td class="text-end text-nowrap">
                                    <?php if ($isCompleted): ?>
                                        <span class="fw-semibold text-success-emphasis">+<?= e($item['points_awarded']) ?></span>
                                    <?php elseif ($isApproved): ?>
                                        <span class="text-info-emphasis">&plusmn; <?= e($item['actual_points_preview']) ?></span>
                                        <div class="text-muted">menunggu penyelesaian</div>
                                    <?php elseif ($isPending): ?>
                                        <span class="text-muted">&plusmn; <?= e($item['estimate_points']) ?></span>
                                        <div class="text-muted">estimasi</div>
                                    <?php else: ?>
                                        <span class="text-muted">0</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                        <tr class="table-light">
                            <th scope="row" colspan="4" class="text-end">Total</th>
                            <td class="text-end fw-bold text-nowrap">
                                <?php if ($isCompleted): ?>
                                    <span class="text-success-emphasis">+<?= e($deposit['points_awarded']) ?> poin</span>
                                <?php elseif ($isApproved): ?>
                                    <span class="text-info-emphasis">&plusmn; <?= e($actualTotal) ?> poin</span>
                                <?php elseif ($isPending): ?>
                                    <span class="text-muted">&plusmn; <?= e($estimateTotal) ?> poin</span>
                                <?php else: ?>
                                    <span class="text-muted">0 poin</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        </tfoot>
                    </table>
                </div>

                <dl class="row mb-0 small mt-3">
                    <dt class="col-sm-4 text-muted">Penerima tujuan</dt>
                    <dd class="col-sm-8">
                        <span class="fw-semibold"><?= e($deposit['receiver_name'] ?? '-') ?></span>
                        <div class="text-muted"><a href="<?= e(url('/waste-banks/' . (int) $deposit['bank_id'])) ?>" class="text-decoration-none"><?= e($deposit['bank_name']) ?></a> — <?= e($deposit['bank_address']) ?></div>
                    </dd>
                    <dt class="col-sm-4 text-muted">Catatan</dt>
                    <dd class="col-sm-8"><?= e(($deposit['note'] ?? '') !== '' ? $deposit['note'] : '-') ?></dd>
                    <?php if ($deposit['verified_at'] !== null): ?>
                        <dt class="col-sm-4 text-muted">Diperiksa</dt>
                        <dd class="col-sm-8"><?= e(format_datetime($deposit['verified_at'])) ?><?= ($deposit['verifier_name'] ?? '') !== null ? ' oleh ' . e($deposit['verifier_name']) : '' ?></dd>
                    <?php endif; ?>
                    <?php if ($deposit['completed_at'] !== null): ?>
                        <dt class="col-sm-4 text-muted">Diselesaikan</dt>
                        <dd class="col-sm-8"><?= e(format_datetime($deposit['completed_at'])) ?><?= ($deposit['completer_name'] ?? '') !== null ? ' oleh ' . e($deposit['completer_name']) : '' ?></dd>
                    <?php endif; ?>
                    <?php if ($isRejected): ?>
                        <dt class="col-sm-4 text-muted">Alasan penolakan</dt>
                        <dd class="col-sm-8 text-danger"><?= e($deposit['rejection_reason'] ?? '-') ?></dd>
                    <?php endif; ?>
                </dl>

                <?php if (!empty($deposit['photo_path'])): ?>
                    <hr>
                    <div class="small text-muted mb-2">Foto bukti</div>
                    <a href="<?= e(url((string) $deposit['photo_path'])) ?>" target="_blank" rel="noopener">
                        <img src="<?= e(url((string) $deposit['photo_path'])) ?>" alt="Foto bukti pengajuan #<?= e($deposit['id']) ?>"
                             class="img-fluid rounded border" style="max-height: 320px;">
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">Status Pengajuan</h2>
                <?php if ($isPending): ?>
                    <div class="alert alert-warning small mb-3">
                        Pengajuan sedang menunggu verifikasi penerima tujuan. Koin belum masuk ke saldo.
                    </div>
                    <p class="small text-secondary mb-0">Penerima akan menimbang berat aktual dan menyetujui pengajuan sebelum koin Eco dapat diberikan.</p>
                <?php elseif ($isApproved): ?>
                    <div class="alert alert-info small mb-3">
                        Pengajuan disetujui dengan berat aktual. Koin Eco sebesar <strong>&plusmn; <?= e($actualTotal) ?> koin</strong> akan masuk setelah penerima menyelesaikan pengajuan.
                    </div>
                    <p class="small text-secondary mb-0">Berat aktual sudah tercatat dan tidak dapat diubah lagi.</p>
                <?php elseif ($isCompleted): ?>
                    <div class="alert alert-success small mb-3">
                        Pengajuan selesai. <strong><?= e($deposit['points_awarded']) ?> poin Eco</strong> telah masuk ke saldo Anda.
                    </div>
                    <a href="<?= e(url('/waste-bank')) ?>" class="btn btn-outline-success btn-sm">Lihat Bank Sampah Digital</a>
                <?php else: ?>
                    <div class="alert alert-danger small mb-3">
                        Pengajuan ditolak dan tidak menghasilkan poin.
                    </div>
                    <p class="small text-secondary mb-0">Alasan penolakan: <?= e($deposit['rejection_reason'] ?? '-') ?></p>
                <?php endif; ?>

                <hr>
                <h3 class="h6 fw-bold mb-2">Alur Status</h3>
                <ol class="small text-secondary ps-3 mb-0">
                    <li class="<?= !$isPending ? 'text-success' : 'fw-semibold' ?>">Menunggu verifikasi</li>
                    <li class="<?= ($isApproved || $isCompleted) ? 'text-success' : '' ?>">Disetujui (berat aktual dicatat)</li>
                    <li class="<?= $isCompleted ? 'text-success' : '' ?>">Selesai (poin Eco masuk saldo)</li>
                </ol>
            </div>
        </div>
    </div>
</div>
