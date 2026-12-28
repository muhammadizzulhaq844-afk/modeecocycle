<?php
use App\Models\WasteSubmission;

$status = (string) $deposit['status'];
$statusBadges = ['pending' => 'text-bg-warning', 'approved' => 'text-bg-info', 'completed' => 'text-bg-success', 'rejected' => 'text-bg-danger'];
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Detail Pengajuan #<?= e($deposit['id']) ?></h1>
        <p class="text-secondary mb-0">Dikirim <?= e(format_datetime($deposit['created_at'] ?? null)) ?> &bull; Penyetor: <?= e($deposit['user_name']) ?> &bull; Penerima: <?= e($deposit['receiver_name'] ?? '-') ?></p>
    </div>
    <a href="<?= e(url('/admin/deposits')) ?>" class="btn btn-outline-secondary btn-sm align-self-start align-self-md-center">Kembali</a>
</div>

<div class="alert alert-light border small">
    Halaman ini hanya menampilkan data. Penerbit tidak dapat menyetujui, menolak, menyelesaikan, atau memberikan koin. Koin hanya diberikan oleh penerima tujuan.
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-0 pt-4 d-flex justify-content-between align-items-center gap-2">
        <h2 class="h6 fw-bold mb-0">Rincian Setoran</h2>
        <span class="badge <?= e($statusBadges[$status] ?? 'text-bg-light') ?>"><?= e(WasteSubmission::statusLabel($status)) ?></span>
    </div>
    <div class="card-body">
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
                    <tr>
                        <td class="fw-semibold"><?= e($item['category_name']) ?></td>
                        <td class="text-end"><?= e(number_format((float) $item['estimated_weight'], 2)) ?> <?= e($item['unit']) ?></td>
                        <td class="text-end"><?= $item['actual_weight'] !== null ? e(number_format((float) $item['actual_weight'], 2)) . ' ' . e($item['unit']) : '<span class="text-muted">-</span>' ?></td>
                        <td class="text-end"><?= e(number_format((float) $item['points_per_unit'], 2)) ?> koin/<?= e($item['unit']) ?></td>
                        <td class="text-end fw-semibold"><?= e($status === 'completed' ? '+' . $item['points_awarded'] : '± ' . ($item['actual_points_preview'] ?: $item['estimate_points'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <dl class="row mb-0 small mt-3">
            <dt class="col-sm-3 text-muted">Penyetor</dt>
            <dd class="col-sm-9"><a href="<?= e(url('/admin/users/' . (int) $deposit['user_id'])) ?>" class="fw-semibold text-decoration-none"><?= e($deposit['user_name']) ?></a> (<?= e($deposit['user_email']) ?>)</dd>
            <dt class="col-sm-3 text-muted">Penerima tujuan</dt>
            <dd class="col-sm-9"><?= e($deposit['receiver_name'] ?? '-') ?> &mdash; <?= e($deposit['bank_name']) ?>, <?= e($deposit['bank_address']) ?></dd>
            <dt class="col-sm-3 text-muted">Catatan</dt>
            <dd class="col-sm-9"><?= e(($deposit['note'] ?? '') !== '' ? $deposit['note'] : '-') ?></dd>
            <?php if ($deposit['verified_at'] !== null): ?>
                <dt class="col-sm-3 text-muted">Diverifikasi</dt>
                <dd class="col-sm-9"><?= e(format_datetime($deposit['verified_at'])) ?><?= !empty($deposit['verifier_name']) ? ' oleh ' . e($deposit['verifier_name']) : '' ?></dd>
            <?php endif; ?>
            <?php if ($deposit['completed_at'] !== null): ?>
                <dt class="col-sm-3 text-muted">Diselesaikan</dt>
                <dd class="col-sm-9"><?= e(format_datetime($deposit['completed_at'])) ?><?= !empty($deposit['completer_name']) ? ' oleh ' . e($deposit['completer_name']) : '' ?> &bull; <?= e($deposit['points_awarded']) ?> koin</dd>
            <?php endif; ?>
            <?php if ($status === 'rejected'): ?>
                <dt class="col-sm-3 text-muted">Alasan penolakan</dt>
                <dd class="col-sm-9 text-danger"><?= e($deposit['rejection_reason'] ?? '-') ?></dd>
            <?php endif; ?>
        </dl>

        <?php if (!empty($deposit['photo_path'])): ?>
            <hr>
            <div class="small text-muted mb-2">Foto bukti</div>
            <a href="<?= e(url((string) $deposit['photo_path'])) ?>" target="_blank" rel="noopener">
                <img src="<?= e(url((string) $deposit['photo_path'])) ?>" alt="Foto bukti pengajuan #<?= e($deposit['id']) ?>" class="img-fluid rounded border" style="max-height: 320px;">
            </a>
        <?php endif; ?>
    </div>
</div>
