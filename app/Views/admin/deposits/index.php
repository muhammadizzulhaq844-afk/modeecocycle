<?php
$statusLabels = ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'completed' => 'Selesai', 'rejected' => 'Ditolak'];
$statusBadges = ['pending' => 'text-bg-warning', 'approved' => 'text-bg-info', 'completed' => 'text-bg-success', 'rejected' => 'text-bg-danger'];
$paginationBaseUrl = '/admin/deposits';
$paginationQuery = [
    'q' => (string) ($filters['q'] ?? ''),
    'status' => (string) ($filters['status'] ?? ''),
    'bank_id' => (string) ($filters['bank_id'] ?? ''),
];
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Data Pengajuan Setoran</h1>
        <p class="text-secondary mb-0">Data pengajuan setoran sampah. Penerbit hanya melihat data; verifikasi dan pemberian koin dilakukan penerima tujuan.</p>
    </div>
    <span class="badge text-bg-warning align-self-start align-self-md-center px-3 py-2">
        <?= e($pendingCount) ?> menunggu verifikasi penerima
    </span>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="get" action="<?= e(url('/admin/deposits')) ?>" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="depositQ" class="form-label small text-muted mb-1">Cari penyetor, email, bank, kategori, atau catatan</label>
                <input type="search" class="form-control" id="depositQ" name="q"
                       value="<?= e($filters['q'] ?? '') ?>" placeholder="Contoh: siswa1 atau plastik">
            </div>
            <div class="col-sm-6 col-md-3">
                <label for="depositStatus" class="form-label small text-muted mb-1">Status</label>
                <select class="form-select" id="depositStatus" name="status">
                    <option value="">Semua</option>
                    <?php foreach ($statusLabels as $key => $label): ?>
                        <option value="<?= e($key) ?>"<?= ($filters['status'] ?? '') === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-6 col-md-2">
                <label for="depositBank" class="form-label small text-muted mb-1">Bank sampah</label>
                <select class="form-select" id="depositBank" name="bank_id">
                    <option value="">Semua</option>
                    <?php foreach ($banks as $bank): ?>
                        <option value="<?= e($bank['id']) ?>"<?= (string) ($filters['bank_id'] ?? '') === (string) $bank['id'] ? ' selected' : '' ?>>
                            <?= e($bank['name']) ?><?= (int) $bank['is_active'] === 1 ? '' : ' (nonaktif)' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-success flex-grow-1">Filter</button>
                <a href="<?= e(url('/admin/deposits')) ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
            <tr>
                <th scope="col">Penyetor</th>
                <th scope="col">Penerima</th>
                <th scope="col">Bank Sampah</th>
                <th scope="col" class="text-center">Item</th>
                <th scope="col" class="text-end">Poin</th>
                <th scope="col">Status</th>
                <th scope="col">Tanggal</th>
                <th scope="col" class="text-end">Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($deposits === []): ?>
                <tr>
                    <td colspan="8" class="text-center text-muted py-4">Belum ada pengajuan setoran yang sesuai.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($deposits as $row): ?>
                    <?php
                    $status = (string) $row['status'];
                    $isPending = $status === 'pending';
                    $isApproved = $status === 'approved';
                    $isCompleted = $status === 'completed';
                    ?>
                    <tr>
                        <td>
                            <div class="fw-semibold">
                                <?= e($row['user_name']) ?>
                                <?php if ((int) ($row['user_is_demo'] ?? 0) === 1): ?>
                                    <span class="badge text-bg-warning ms-1">Demo</span>
                                <?php endif; ?>
                            </div>
                            <div class="small text-muted text-break"><?= e($row['user_email']) ?></div>
                        </td>
                        <td>
                            <div class="fw-semibold"><?= e($row['receiver_name'] ?? '-') ?></div>
                            <div class="small text-muted"><?= e($row['receiver_email'] ?? '') ?></div>
                        </td>
                        <td>
                            <div class="fw-semibold"><?= e($row['bank_name']) ?></div>
                        </td>
                        <td class="text-center"><?= e($row['item_count'] ?? 0) ?> kategori</td>
                        <td class="text-end text-nowrap">
                            <?php if ($isCompleted): ?>
                                <span class="fw-semibold text-success-emphasis">+<?= e($row['points_awarded']) ?></span>
                            <?php elseif ($isApproved): ?>
                                <span class="text-info-emphasis">siap diselesaikan</span>
                                <div class="small text-muted">estimasi &plusmn; <?= e($row['estimated_points']) ?></div>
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
                        <td class="small text-muted text-nowrap"><?= e(format_datetime($row['created_at'] ?? null)) ?></td>
                        <td class="text-end">
                            <a href="<?= e(url('/admin/deposits/' . (int) $row['id'])) ?>"
                               class="btn btn-outline-secondary btn-sm">Detail</a>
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
