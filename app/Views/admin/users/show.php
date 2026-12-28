<?php
$roleLabels = [
    'admin' => 'Administrator',
    'guru' => 'Guru',
    'siswa' => 'Siswa',
    'masyarakat' => 'Masyarakat',
];
$roleName = (string) ($target['role_name'] ?? '');
$roleLabel = $roleLabels[$roleName] ?? ucfirst($roleName);
$isActive = (int) ($target['is_active'] ?? 0) === 1;
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-1">
                <li class="breadcrumb-item"><a href="<?= e(url('/admin/users')) ?>">Manajemen Pengguna</a></li>
                <li class="breadcrumb-item active" aria-current="page">Detail Pengguna</li>
            </ol>
        </nav>
        <h1 class="h3 fw-bold mb-0">
            <?= e($target['name']) ?>
            <?php if ((int) ($target['is_demo'] ?? 0) === 1): ?>
                <span class="badge text-bg-warning fs-6 align-middle ms-1">Demo</span>
            <?php endif; ?>
        </h1>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(url('/admin/users/' . (int) $target['id'] . '/edit')) ?>" class="btn btn-success btn-sm">Edit &amp; Reset Sandi</a>
        <?php if (!$isSelf): ?>
            <form method="post" action="<?= e(url('/admin/users/' . (int) $target['id'] . '/toggle')) ?>" class="d-inline"
                  data-confirm="<?= e($isActive ? 'Nonaktifkan akun ' . $target['name'] . '?' : 'Aktifkan kembali akun ' . $target['name'] . '?') ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm <?= $isActive ? 'btn-outline-danger' : 'btn-outline-primary' ?>">
                    <?= $isActive ? 'Nonaktifkan Akun' : 'Aktifkan Akun' ?>
                </button>
            </form>
        <?php endif; ?>
        <a href="<?= e(url('/admin/users')) ?>" class="btn btn-outline-secondary btn-sm">Kembali</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4">
                <h2 class="h6 fw-bold mb-0">Informasi pengguna</h2>
            </div>
            <div class="card-body pt-2">
                <dl class="row small mb-0">
                    <dt class="col-5 text-muted fw-normal">ID</dt>
                    <dd class="col-7">#<?= e($target['id']) ?></dd>

                    <dt class="col-5 text-muted fw-normal">Nama</dt>
                    <dd class="col-7 fw-semibold"><?= e($target['name']) ?></dd>

                    <dt class="col-5 text-muted fw-normal">Email</dt>
                    <dd class="col-7 text-break"><?= e($target['email']) ?></dd>

                    <dt class="col-5 text-muted fw-normal">Telepon</dt>
                    <dd class="col-7"><?= e($target['phone'] ?? '-') ?></dd>

                    <dt class="col-5 text-muted fw-normal">Role</dt>
                    <dd class="col-7"><span class="badge text-bg-light border"><?= e($roleLabel) ?></span></dd>

                    <dt class="col-5 text-muted fw-normal">Sekolah</dt>
                    <dd class="col-7"><?= e($target['school_name'] ?? '-') ?></dd>

                    <dt class="col-5 text-muted fw-normal">Kelas</dt>
                    <dd class="col-7"><?= e($target['class_name'] ?? '-') ?></dd>

                    <dt class="col-5 text-muted fw-normal">Status</dt>
                    <dd class="col-7">
                        <?php if ($isActive): ?>
                            <span class="badge text-bg-success">Aktif</span>
                        <?php else: ?>
                            <span class="badge text-bg-secondary">Nonaktif</span>
                        <?php endif; ?>
                    </dd>

                    <dt class="col-5 text-muted fw-normal">Saldo poin eco</dt>
                    <dd class="col-7 fw-semibold"><?= e($target['eco_points_balance'] ?? 0) ?></dd>

                    <dt class="col-5 text-muted fw-normal">Versi sesi</dt>
                    <dd class="col-7"><?= e($target['session_version'] ?? 0) ?></dd>

                    <dt class="col-5 text-muted fw-normal">Terdaftar</dt>
                    <dd class="col-7"><?= e(format_datetime($target['created_at'] ?? null)) ?></dd>

                    <dt class="col-5 text-muted fw-normal">Diperbarui</dt>
                    <dd class="col-7"><?= e(format_datetime($target['updated_at'] ?? null)) ?></dd>

                    <dt class="col-5 text-muted fw-normal">Terakhir masuk</dt>
                    <dd class="col-7"><?= e(format_datetime($target['last_login_at'] ?? null)) ?></dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4">
                <h2 class="h6 fw-bold mb-0">Riwayat aktivitas terbaru</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                    <tr>
                        <th scope="col">Aksi</th>
                        <th scope="col">Pelaku</th>
                        <th scope="col">Waktu</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($auditLogs === []): ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted py-4">Belum ada riwayat aktivitas untuk akun ini.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($auditLogs as $log): ?>
                            <tr>
                                <td><code><?= e($log['action']) ?></code></td>
                                <td><?= e($log['actor_name'] ?? 'Sistem') ?></td>
                                <td class="text-muted text-nowrap"><?= e(format_datetime($log['created_at'] ?? null)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
