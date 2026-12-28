<?php
$roleLabels = [
    'admin' => 'Administrator',
    'guru' => 'Guru',
    'siswa' => 'Siswa',
    'masyarakat' => 'Masyarakat',
];
$paginationBaseUrl = '/admin/users';
$paginationQuery = [
    'q' => (string) ($filters['q'] ?? ''),
    'role' => (string) ($filters['role'] ?? ''),
    'status' => (string) ($filters['status'] ?? ''),
];
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Manajemen Pengguna</h1>
        <p class="text-secondary mb-0">Kelola akun administrator, guru, siswa, dan masyarakat.</p>
    </div>
    <a href="<?= e(url('/admin/users/create')) ?>" class="btn btn-success align-self-start align-self-md-center">
        + Tambah Pengguna
    </a>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="get" action="<?= e(url('/admin/users')) ?>" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label for="filterQ" class="form-label small text-muted mb-1">Cari nama atau email</label>
                <input type="search" class="form-control" id="filterQ" name="q"
                       value="<?= e($filters['q'] ?? '') ?>" placeholder="Contoh: budi atau @demo">
            </div>
            <div class="col-sm-6 col-md-3">
                <label for="filterRole" class="form-label small text-muted mb-1">Role</label>
                <select class="form-select" id="filterRole" name="role">
                    <option value="">Semua role</option>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?= e($role['name']) ?>"<?= ($filters['role'] ?? '') === $role['name'] ? ' selected' : '' ?>>
                            <?= e($role['label']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-6 col-md-2">
                <label for="filterStatus" class="form-label small text-muted mb-1">Status</label>
                <select class="form-select" id="filterStatus" name="status">
                    <option value="">Semua</option>
                    <option value="active"<?= ($filters['status'] ?? '') === 'active' ? ' selected' : '' ?>>Aktif</option>
                    <option value="inactive"<?= ($filters['status'] ?? '') === 'inactive' ? ' selected' : '' ?>>Nonaktif</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-success flex-grow-1">Filter</button>
                <a href="<?= e(url('/admin/users')) ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
            <tr>
                <th scope="col">Pengguna</th>
                <th scope="col">Role</th>
                <th scope="col">Sekolah / Kelas</th>
                <th scope="col">Status</th>
                <th scope="col">Terdaftar</th>
                <th scope="col" class="text-end">Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($users === []): ?>
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">Tidak ada pengguna yang cocok dengan pencarian.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($users as $row): ?>
                    <?php
                    $isSelf = (int) $row['id'] === (int) $currentAdminId;
                    $isActive = (int) $row['is_active'] === 1;
                    $roleName = (string) $row['role_name'];
                    ?>
                    <tr>
                        <td>
                            <div class="fw-semibold">
                                <?= e($row['name']) ?>
                                <?php if ((int) $row['is_demo'] === 1): ?>
                                    <span class="badge text-bg-warning ms-1">Demo</span>
                                <?php endif; ?>
                                <?php if ($isSelf): ?>
                                    <span class="badge text-bg-info ms-1">Anda</span>
                                <?php endif; ?>
                            </div>
                            <div class="small text-muted text-break"><?= e($row['email']) ?></div>
                        </td>
                        <td>
                            <span class="badge text-bg-light border"><?= e($roleLabels[$roleName] ?? ucfirst($roleName)) ?></span>
                        </td>
                        <td class="small">
                            <?php if (($row['school_name'] ?? null) !== null): ?>
                                <div><?= e($row['school_name']) ?></div>
                                <?php if (($row['class_name'] ?? null) !== null): ?>
                                    <div class="text-muted"><?= e($row['class_name']) ?></div>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($isActive): ?>
                                <span class="badge text-bg-success">Aktif</span>
                            <?php else: ?>
                                <span class="badge text-bg-secondary">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                        <td class="small text-muted text-nowrap"><?= e(format_datetime($row['created_at'] ?? null)) ?></td>
                        <td class="text-end text-nowrap">
                            <div class="d-inline-flex gap-1">
                                <a href="<?= e(url('/admin/users/' . (int) $row['id'])) ?>" class="btn btn-outline-secondary btn-sm">Detail</a>
                                <a href="<?= e(url('/admin/users/' . (int) $row['id'] . '/edit')) ?>" class="btn btn-outline-success btn-sm">Edit</a>
                                <?php if (!$isSelf): ?>
                                    <form method="post" action="<?= e(url('/admin/users/' . (int) $row['id'] . '/toggle')) ?>" class="d-inline"
                                          data-confirm="<?= e($isActive ? 'Nonaktifkan akun ' . $row['name'] . '?' : 'Aktifkan kembali akun ' . $row['name'] . '?') ?>">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm <?= $isActive ? 'btn-outline-danger' : 'btn-outline-primary' ?>">
                                            <?= $isActive ? 'Nonaktifkan' : 'Aktifkan' ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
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
