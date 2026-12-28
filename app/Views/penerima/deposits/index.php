<?php

$statusLabels = ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'completed' => 'Selesai', 'rejected' => 'Ditolak'];
$statusBadges = ['pending' => 'text-bg-warning', 'approved' => 'text-bg-info', 'completed' => 'text-bg-success', 'rejected' => 'text-bg-danger'];
$activeStatus = (string) ($filters['status'] ?? '');
$paginationBaseUrl = '/penerima/deposits';
$paginationQuery = ['q' => (string) ($filters['q'] ?? ''), 'status' => $activeStatus];
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Setoran Masuk</h1>
        <p class="text-secondary mb-0">Pengajuan setoran sampah yang ditujukan ke lokasi Anda.</p>
    </div>
    <a href="<?= e(url('/penerima/dashboard')) ?>" class="btn btn-outline-secondary btn-sm align-self-start align-self-md-center">Kembali</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <div class="text-muted small text-uppercase fw-semibold">Menunggu verifikasi</div>
            <div class="stat-number"><?= e($summary['pending'] ?? 0) ?></div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <div class="text-muted small text-uppercase fw-semibold">Disetujui</div>
            <div class="stat-number"><?= e($summary['approved'] ?? 0) ?></div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <div class="text-muted small text-uppercase fw-semibold">Selesai</div>
            <div class="stat-number"><?= e($summary['completed'] ?? 0) ?></div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <div class="text-muted small text-uppercase fw-semibold">Koin diberikan</div>
            <div class="stat-number"><?= e($summary['points_earned'] ?? 0) ?></div>
        </div></div>
    </div>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="get" action="<?= e(url('/penerima/deposits')) ?>" class="row g-2 align-items-end">
            <div class="col-md-6">
                <label for="q" class="form-label small fw-semibold">Cari</label>
                <input type="text" class="form-control" id="q" name="q" value="<?= e($filters['q'] ?? '') ?>" placeholder="Nama penyetor, email, kategori, atau catatan">
            </div>
            <div class="col-md-3">
                <label for="status" class="form-label small fw-semibold">Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">Semua status</option>
                    <?php foreach ($statusLabels as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $activeStatus === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-success w-100">Filter</button>
                <a href="<?= e(url('/penerima/deposits')) ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
            <tr>
                <th scope="col">Tanggal</th>
                <th scope="col">Penyetor</th>
                <th scope="col">Kategori</th>
                <th scope="col" class="text-end">Koin</th>
                <th scope="col">Status</th>
                <th scope="col" class="text-end">Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($deposits === []): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada setoran masuk untuk Anda.</td></tr>
            <?php else: ?>
                <?php foreach ($deposits as $row): ?>
                    <?php $st = (string) $row['status']; ?>
                    <tr>
                        <td class="text-muted text-nowrap"><?= e(format_datetime($row['created_at'] ?? null)) ?><div>#<?= e($row['id']) ?></div></td>
                        <td>
                            <div class="fw-semibold"><?= e($row['user_name']) ?></div>
                            <div class="text-muted"><?= e($row['user_email']) ?></div>
                        </td>
                        <td>
                            <div><?= e($row['item_count'] ?? 0) ?> kategori</div>
                            <div class="text-muted"><?= e(($row['note'] ?? '') !== '' ? $row['note'] : '-') ?></div>
                        </td>
                        <td class="text-end fw-semibold">
                            <?= e($st === 'completed' ? '+' . $row['points_awarded'] : '± ' . $row['estimated_points']) ?>
                        </td>
                        <td><span class="badge <?= e($statusBadges[$st] ?? 'text-bg-light') ?>"><?= e($statusLabels[$st] ?? ucfirst($st)) ?></span></td>
                        <td class="text-end">
                            <a href="<?= e(url('/penerima/deposits/' . (int) $row['id'])) ?>" class="btn btn-outline-success btn-sm">
                                <?= $st === 'pending' ? 'Verifikasi' : 'Detail' ?>
                            </a>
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
