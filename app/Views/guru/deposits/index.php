<?php
$statusLabels = ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'completed' => 'Selesai', 'rejected' => 'Ditolak'];
$statusBadges = ['pending' => 'text-bg-warning', 'approved' => 'text-bg-info', 'completed' => 'text-bg-success', 'rejected' => 'text-bg-danger'];
$paginationBaseUrl = '/guru/deposits';
$paginationQuery = [
    'q' => (string) ($filters['q'] ?? ''),
    'status' => (string) ($filters['status'] ?? ''),
];
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Setoran Siswa</h1>
        <p class="text-secondary mb-0">
            <?= $school !== null ? 'Pengajuan setoran sampah siswa di ' . e($school['name']) . ' (baca saja).' : 'Pantau setoran sampah siswa sekolah Anda.' ?>
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2 align-self-start align-self-md-center">
        <?php if ($school !== null && (int) ($school['is_demo'] ?? 0) === 1): ?>
            <span class="badge text-bg-warning px-3 py-2">Data Demo</span>
        <?php endif; ?>
        <a href="<?= e(url('/guru/students')) ?>" class="btn btn-outline-success btn-sm">Progres Siswa</a>
    </div>
</div>

<?php if ($school === null): ?>
    <div class="alert alert-warning shadow-sm">
        Akun Anda belum terhubung ke sekolah mana pun. Hubungi Administrator untuk menghubungkan akun Anda.
    </div>
<?php else: ?>
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="get" action="<?= e(url('/guru/deposits')) ?>" class="row g-2 align-items-end">
                <div class="col-md-6">
                    <label for="gDepQ" class="form-label small text-muted mb-1">Cari siswa, bank, kategori, atau catatan</label>
                    <input type="search" class="form-control" id="gDepQ" name="q"
                           value="<?= e($filters['q'] ?? '') ?>" placeholder="Contoh: siswa1 atau plastik">
                </div>
                <div class="col-sm-6 col-md-3">
                    <label for="gDepStatus" class="form-label small text-muted mb-1">Status</label>
                    <select class="form-select" id="gDepStatus" name="status">
                        <option value="">Semua</option>
                        <?php foreach ($statusLabels as $key => $label): ?>
                            <option value="<?= e($key) ?>"<?= ($filters['status'] ?? '') === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-sm-6 col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-success flex-grow-1">Filter</button>
                    <a href="<?= e(url('/guru/deposits')) ?>" class="btn btn-outline-secondary">Reset</a>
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
                    <th scope="col">Siswa</th>
                    <th scope="col">Bank Sampah</th>
                    <th scope="col" class="text-center">Item</th>
                    <th scope="col" class="text-end">Poin</th>
                    <th scope="col">Status</th>
                    <th scope="col">Catatan / Alasan</th>
                </tr>
                </thead>
                <tbody>
                <?php if ($deposits === []): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Belum ada pengajuan setoran siswa yang sesuai.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($deposits as $row): ?>
                        <?php
                        $status = (string) $row['status'];
                        $isCompleted = $status === 'completed';
                        $isRejected = $status === 'rejected';
                        ?>
                        <tr>
                            <td class="text-muted text-nowrap">
                                <?= e(format_datetime($row['created_at'] ?? null)) ?>
                                <div>#<?= e($row['id']) ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold">
                                    <?= e($row['user_name']) ?>
                                    <?php if ((int) ($row['user_is_demo'] ?? 0) === 1): ?>
                                        <span class="badge text-bg-warning ms-1">Demo</span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-muted text-break"><?= e($row['user_email']) ?></div>
                            </td>
                            <td><?= e($row['bank_name']) ?></td>
                            <td class="text-center"><?= e($row['item_count'] ?? 0) ?> kategori</td>
                            <td class="text-end fw-semibold text-nowrap">
                                <?= $isCompleted ? '+' . e($row['points_awarded']) : '0' ?>
                            </td>
                            <td>
                                <span class="badge <?= e($statusBadges[$status] ?? 'text-bg-light') ?>">
                                    <?= e($statusLabels[$status] ?? ucfirst($status)) ?>
                                </span>
                            </td>
                            <td class="text-muted" style="max-width: 220px;">
                                <?php if ($isRejected): ?>
                                    <span class="text-danger"><?= e($row['rejection_reason'] ?? '-') ?></span>
                                <?php else: ?>
                                    <?= e(($row['note'] ?? '') !== '' ? $row['note'] : '-') ?>
                                <?php endif; ?>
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
<?php endif; ?>
