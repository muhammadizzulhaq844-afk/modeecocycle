<?php
$statusLabels = ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'completed' => 'Selesai', 'rejected' => 'Ditolak'];
$statusBadges = ['pending' => 'text-bg-warning', 'approved' => 'text-bg-info', 'completed' => 'text-bg-success', 'rejected' => 'text-bg-danger'];
$activeStatus = (string) ($filters['status'] ?? '');
$paginationBaseUrl = '/deposits';
$paginationQuery = ['status' => $activeStatus];
$statusTabs = [
    '' => ['label' => 'Semua', 'count' => (int) ($summary['total'] ?? 0)],
    'pending' => ['label' => 'Menunggu', 'count' => (int) ($summary['pending'] ?? 0)],
    'approved' => ['label' => 'Disetujui', 'count' => (int) ($summary['approved'] ?? 0)],
    'completed' => ['label' => 'Selesai', 'count' => (int) ($summary['completed'] ?? 0)],
    'rejected' => ['label' => 'Ditolak', 'count' => (int) ($summary['rejected'] ?? 0)],
];
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Pengajuan Setoran</h1>
        <p class="text-secondary mb-0">Riwayat pengajuan setoran sampah Anda beserta status verifikasi dan poin Eco.</p>
    </div>
    <div class="d-flex flex-wrap gap-2 align-self-start align-self-md-center">
        <a href="<?= e(url('/waste-banks')) ?>" class="btn btn-outline-success btn-sm">Lokasi Penerima</a>
        <a href="<?= e(url('/waste-bank')) ?>" class="btn btn-outline-success btn-sm">Saldo &amp; Poin</a>
        <a href="<?= e(url('/deposits/create')) ?>" class="btn btn-success btn-sm">+ Ajukan Setoran</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small text-uppercase fw-semibold">Menunggu verifikasi</div>
                <div class="stat-number"><?= e($summary['pending'] ?? 0) ?></div>
                <div class="small text-muted">Belum diperiksa penerima</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small text-uppercase fw-semibold">Disetujui</div>
                <div class="stat-number"><?= e($summary['approved'] ?? 0) ?></div>
                <div class="small text-muted">Berat aktual tercatat, siap diselesaikan</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small text-uppercase fw-semibold">Selesai</div>
                <div class="stat-number"><?= e($summary['completed'] ?? 0) ?></div>
                <div class="small text-muted"><?= e($summary['rejected'] ?? 0) ?> pengajuan ditolak</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small text-uppercase fw-semibold">Poin dari setoran</div>
                <div class="stat-number"><?= e($summary['points_earned'] ?? 0) ?></div>
                <div class="small text-muted">Poin yang sudah masuk saldo</div>
            </div>
        </div>
    </div>
</div>

<div class="d-flex flex-wrap gap-2 mb-3">
    <?php foreach ($statusTabs as $key => $tab): ?>
        <a href="<?= e(url('/deposits') . ($key !== '' ? '?status=' . urlencode($key) : '')) ?>"
           class="btn btn-sm <?= $activeStatus === $key ? 'btn-success' : 'btn-outline-success' ?> rounded-pill px-3">
            <?= e($tab['label']) ?> (<?= e($tab['count']) ?>)
        </a>
    <?php endforeach; ?>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
            <tr>
                <th scope="col">Tanggal</th>
                <th scope="col">Penerima Tujuan</th>
                <th scope="col" class="text-center">Item</th>
                <th scope="col" class="text-end">Poin</th>
                <th scope="col">Status</th>
                <th scope="col" class="text-end">Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($deposits === []): ?>
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">
                        Belum ada pengajuan setoran.
                        <a href="<?= e(url('/deposits/create')) ?>" class="fw-semibold">Ajukan setoran pertama Anda</a>.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($deposits as $row): ?>
                    <?php
                    $status = (string) $row['status'];
                    $isCompleted = $status === 'completed';
                    $isApproved = $status === 'approved';
                    $isPending = $status === 'pending';
                    ?>
                    <tr>
                        <td class="small text-muted text-nowrap">
                            <?= e(format_datetime($row['created_at'] ?? null)) ?>
                            <div>#<?= e($row['id']) ?></div>
                        </td>
                        <td>
                            <div class="fw-semibold"><?= e($row['receiver_name'] ?? $row['bank_name']) ?><?= !empty($row['bank_name']) ? ' — ' . e($row['bank_name']) : '' ?></div>
                            <div class="small text-muted"><?= e(($row['note'] ?? '') !== '' ? $row['note'] : '-') ?></div>
                        </td>
                        <td class="text-center"><?= e($row['item_count'] ?? 0) ?> kategori</td>
                        <td class="text-end text-nowrap">
                            <?php if ($isCompleted): ?>
                                <span class="fw-semibold text-success-emphasis">+<?= e($row['points_awarded']) ?></span>
                            <?php elseif ($isApproved): ?>
                                <span class="text-info-emphasis">&plusmn; <?= e($row['estimated_points']) ?></span>
                                <div class="small text-muted">berat aktual tercatat</div>
                            <?php elseif ($isPending): ?>
                                <span class="text-muted">&plusmn; <?= e($row['estimated_points']) ?></span>
                                <div class="small text-muted">estimasi</div>
                            <?php else: ?>
                                <span class="text-muted">0</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?= e($statusBadges[$status] ?? 'text-bg-light') ?>">
                                <?= e($statusLabels[$status] ?? ucfirst($status)) ?>
                            </span>
                        </td>
                        <td class="text-end">
                            <a href="<?= e(url('/deposits/' . (int) $row['id'])) ?>" class="btn btn-outline-secondary btn-sm">Detail</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white border-0 pt-2 pb-3">
        <?php require BASE_PATH . '/app/Views/partials/pagination.php'; ?>
    </div>
</div>
