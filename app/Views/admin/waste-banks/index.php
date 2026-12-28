<?php
$paginationBaseUrl = '/admin/waste-banks';
$paginationQuery = [
    'q' => (string) ($filters['q'] ?? ''),
    'status' => (string) ($filters['status'] ?? ''),
];
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Bank Sampah</h1>
        <p class="text-secondary mb-0">Kelola bank sampah tujuan dan kategori sampah yang diterima di setiap bank.</p>
    </div>
    <a href="<?= e(url('/admin/waste-banks/create')) ?>" class="btn btn-success btn-sm align-self-start align-self-md-center">+ Tambah Bank Sampah</a>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="get" action="<?= e(url('/admin/waste-banks')) ?>" class="row g-2 align-items-end">
            <div class="col-md-6">
                <label for="bankQ" class="form-label small text-muted mb-1">Cari nama, kota, atau alamat</label>
                <input type="search" class="form-control" id="bankQ" name="q"
                       value="<?= e($filters['q'] ?? '') ?>" placeholder="Contoh: Sekolah">
            </div>
            <div class="col-sm-6 col-md-3">
                <label for="bankStatus" class="form-label small text-muted mb-1">Status</label>
                <select class="form-select" id="bankStatus" name="status">
                    <option value="">Semua</option>
                    <option value="active"<?= ($filters['status'] ?? '') === 'active' ? ' selected' : '' ?>>Aktif</option>
                    <option value="inactive"<?= ($filters['status'] ?? '') === 'inactive' ? ' selected' : '' ?>>Nonaktif</option>
                </select>
            </div>
            <div class="col-sm-6 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-success flex-grow-1">Filter</button>
                <a href="<?= e(url('/admin/waste-banks')) ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
            <tr>
                <th scope="col">Bank Sampah</th>
                <th scope="col">Alamat</th>
                <th scope="col" class="text-center">Kategori</th>
                <th scope="col" class="text-center">Pengajuan</th>
                <th scope="col">Status</th>
                <th scope="col" class="text-end">Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($banks === []): ?>
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">Belum ada bank sampah yang sesuai.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($banks as $row): ?>
                    <?php $isActive = (int) $row['is_active'] === 1; ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= e($row['name']) ?></div>
                            <div class="small text-muted"><?= e($row['slug']) ?></div>
                        </td>
                        <td class="small">
                            <?= e($row['address']) ?>
                            <?php if (($row['city'] ?? '') !== ''): ?>
                                <div class="text-muted"><?= e($row['city']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-center"><?= e($row['accepted_category_count'] ?? 0) ?></td>
                        <td class="text-center"><?= e($row['submission_count'] ?? 0) ?></td>
                        <td>
                            <span class="badge <?= $isActive ? 'text-bg-success' : 'text-bg-secondary' ?>">
                                <?= $isActive ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <td class="text-end">
                            <div class="d-flex flex-wrap justify-content-end gap-1">
                                <a href="<?= e(url('/admin/waste-banks/' . (int) $row['id'] . '/categories')) ?>" class="btn btn-outline-success btn-sm">Kategori &amp; Tarif</a>
                                <a href="<?= e(url('/admin/waste-banks/' . (int) $row['id'] . '/edit')) ?>" class="btn btn-outline-secondary btn-sm">Edit</a>
                                <form method="post" action="<?= e(url('/admin/waste-banks/' . (int) $row['id'] . '/toggle')) ?>" class="d-inline"
                                      data-confirm="<?= $isActive ? 'Nonaktifkan' : 'Aktifkan' ?> bank sampah <?= e($row['name']) ?>?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm <?= $isActive ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                                        <?= $isActive ? 'Nonaktifkan' : 'Aktifkan' ?>
                                    </button>
                                </form>
                            </div>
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
