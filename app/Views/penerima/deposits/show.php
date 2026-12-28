<?php
use App\Models\WasteSubmission;

$status = (string) $deposit['status'];
$statusBadges = ['pending' => 'text-bg-warning', 'approved' => 'text-bg-info', 'completed' => 'text-bg-success', 'rejected' => 'text-bg-danger'];
$isPending = $status === 'pending';
$isApproved = $status === 'approved';
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Verifikasi Pengajuan #<?= e($deposit['id']) ?></h1>
        <p class="text-secondary mb-0">Dikirim <?= e(format_datetime($deposit['created_at'] ?? null)) ?> &bull; <?= e($deposit['user_name']) ?> (<?= e($deposit['user_email']) ?>)</p>
    </div>
    <a href="<?= e(url('/penerima/deposits')) ?>" class="btn btn-outline-secondary btn-sm align-self-start align-self-md-center">Kembali</a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-0 pt-4 d-flex justify-content-between align-items-center gap-2">
                <h2 class="h6 fw-bold mb-0">Item Setoran</h2>
                <span class="badge <?= e($statusBadges[$status] ?? 'text-bg-light') ?>"><?= e(WasteSubmission::statusLabel($status)) ?></span>
            </div>
            <div class="card-body">
                <?php if ($isPending): ?>
                    <form method="post" action="<?= e(url('/penerima/deposits/' . (int) $deposit['id'] . '/approve')) ?>" id="approveForm">
                        <?= csrf_field() ?>
                <?php endif; ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0 small">
                        <thead class="table-light">
                        <tr>
                            <th scope="col">Kategori</th>
                            <th scope="col" class="text-end">Perkiraan</th>
                            <th scope="col" class="text-end">Berat aktual</th>
                            <th scope="col" class="text-end">Tarif koin</th>
                            <th scope="col" class="text-end">Koin</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($items as $item): ?>
                            <?php
                            $unit = (string) $item['unit'];
                            $rate = (float) $item['points_per_unit'];
                            $actualValue = $item['actual_weight'] !== null ? (string) $item['actual_weight'] : (string) $item['estimated_weight'];
                            ?>
                            <tr>
                                <td class="fw-semibold"><?= e($item['category_name']) ?></td>
                                <td class="text-end text-nowrap"><?= e(number_format((float) $item['estimated_weight'], 2)) ?> <?= e($unit) ?></td>
                                <td class="text-end text-nowrap" style="min-width: 140px;">
                                    <?php if ($isPending): ?>
                                        <input type="number" class="form-control form-control-sm text-end"
                                               name="actual_weights[<?= e($item['id']) ?>]" min="0.01" max="1000" step="0.01" required
                                               value="<?= e($actualValue) ?>" aria-label="Berat aktual <?= e($item['category_name']) ?>">
                                        <span class="small text-muted"><?= e($unit) ?></span>
                                    <?php elseif ($item['actual_weight'] !== null): ?>
                                        <span class="fw-semibold"><?= e(number_format((float) $item['actual_weight'], 2)) ?> <?= e($unit) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap"><?= e(number_format($rate, 2)) ?> koin/<?= e($unit) ?></td>
                                <td class="text-end text-nowrap">
                                    <?php if ($status === 'completed'): ?>
                                        <span class="fw-semibold text-success-emphasis">+<?= e($item['points_awarded']) ?></span>
                                    <?php elseif ($isApproved): ?>
                                        <span class="text-info-emphasis">&plusmn; <?= e($item['actual_points_preview']) ?></span>
                                    <?php elseif ($isPending): ?>
                                        <span class="text-muted">&plusmn; <?= e($item['estimate_points']) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">0</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($isPending): ?>
                        <div class="alert alert-light border small mt-3">
                            Isi berat aktual hasil penimbangan setiap kategori, lalu tekan <strong>Setujui</strong>. Koin belum masuk sampai Anda menekan <strong>Selesaikan &amp; Beri Koin</strong>.
                        </div>
                        <button type="submit" class="btn btn-success">Setujui dengan Berat Aktual</button>
                    </form>
                <?php elseif ($isApproved): ?>
                    <div class="alert alert-info small mt-3 mb-3">
                        Berat aktual tercatat. Total koin yang akan diberikan: <strong><?= e($actualTotal) ?> koin</strong> ke saldo penyetor pada penerima Anda.
                    </div>
                    <form method="post" action="<?= e(url('/penerima/deposits/' . (int) $deposit['id'] . '/complete')) ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-success">Selesaikan &amp; Beri Koin</button>
                    </form>
                <?php elseif ($status === 'completed'): ?>
                    <div class="alert alert-success small mt-3 mb-0">
                        Selesai. <strong><?= e($deposit['points_awarded']) ?> koin</strong> sudah diberikan ke penyetor.
                    </div>
                <?php endif; ?>

                <hr>
                <dl class="row mb-0 small">
                    <dt class="col-sm-3 text-muted">Lokasi</dt>
                    <dd class="col-sm-9"><?= e($deposit['bank_name'] ?? '-') ?></dd>
                    <dt class="col-sm-3 text-muted">Catatan penyetor</dt>
                    <dd class="col-sm-9"><?= e(($deposit['note'] ?? '') !== '' ? $deposit['note'] : '-') ?></dd>
                    <?php if ($isRejected ?? false): ?>
                        <dt class="col-sm-3 text-muted">Alasan penolakan</dt>
                        <dd class="col-sm-9 text-danger"><?= e($deposit['rejection_reason'] ?? '-') ?></dd>
                    <?php endif; ?>
                    <?php if (!empty($deposit['photo_path'])): ?>
                        <dt class="col-sm-3 text-muted">Foto bukti</dt>
                        <dd class="col-sm-9">
                            <a href="<?= e(url((string) $deposit['photo_path'])) ?>" target="_blank" rel="noopener">
                                <img src="<?= e(url((string) $deposit['photo_path'])) ?>" alt="Foto bukti pengajuan #<?= e($deposit['id']) ?>" class="img-fluid rounded border" style="max-height: 280px;">
                            </a>
                        </dd>
                    <?php endif; ?>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">Keputusan Penerima</h2>
                <?php if ($isPending): ?>
                    <form method="post" action="<?= e(url('/penerima/deposits/' . (int) $deposit['id'] . '/reject')) ?>" class="row g-2">
                        <?= csrf_field() ?>
                        <div class="col-12">
                            <label for="reason" class="form-label small fw-semibold">Alasan penolakan</label>
                            <textarea class="form-control form-control-sm" id="reason" name="reason" rows="3" minlength="5" maxlength="255" required placeholder="Contoh: sampah bercampur residu"></textarea>
                        </div>
                        <div class="col-12 d-grid">
                            <button type="submit" class="btn btn-outline-danger btn-sm">Tolak Pengajuan</button>
                        </div>
                    </form>
                <?php elseif ($status === 'completed'): ?>
                    <p class="small text-muted mb-0">Pengajuan selesai dan koin sudah diberikan. Keputusan ini final.</p>
                <?php elseif ($status === 'rejected'): ?>
                    <p class="small text-danger mb-0">Pengajuan ditolak: <?= e($deposit['rejection_reason'] ?? '-') ?></p>
                <?php else: ?>
                    <p class="small text-muted mb-0">Pengajuan sudah disetujui dengan berat aktual. Selesaikan untuk memberi koin.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
