<?php
use App\Core\Auth;

$admin = Auth::user();
$roleLabels = [
    'admin' => 'Administrator',
    'guru' => 'Guru',
    'siswa' => 'Siswa',
    'masyarakat' => 'Masyarakat',
];
$statusLabels = ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'completed' => 'Selesai', 'rejected' => 'Ditolak'];
$statusBadges = ['pending' => 'text-bg-warning', 'approved' => 'text-bg-info', 'completed' => 'text-bg-success', 'rejected' => 'text-bg-danger'];
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Dashboard Admin</h1>
        <p class="text-secondary mb-0">Halo, <?= e($admin['name'] ?? 'Admin') ?>. Ringkasan data nyata ECOCYCLE (tanpa akun demo).</p>
    </div>
    <span class="badge text-bg-success align-self-start align-self-md-center px-3 py-2">Administrator</span>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small text-uppercase fw-semibold">Pengguna aktif</div>
                <div class="stat-number"><?= e($totalActive) ?></div>
                <div class="small text-muted">Penyetor aktif: <?= e($activeDepositors ?? 0) ?> &bull; Tanpa akun demo</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small text-uppercase fw-semibold">Pengajuan menunggu</div>
                <div class="stat-number"><?= e($pendingDeposits ?? 0) ?></div>
                <div class="small text-muted">
                    <a href="<?= e(url('/admin/deposits')) . '?status=pending' ?>" class="text-decoration-none">Lihat pengajuan</a>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small text-uppercase fw-semibold">Setoran selesai</div>
                <div class="stat-number"><?= e($approvedDeposits ?? 0) ?></div>
                <div class="small text-muted">Total <?= e($totalPoints ?? 0) ?> poin &bull; <?= e(number_format((float) ($totalWeightKg ?? 0), 2)) ?> kg sampah</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small text-uppercase fw-semibold">Konten terbit</div>
                <div class="stat-number"><?= e(($publishedModules ?? 0) + ($publishedQuizzes ?? 0)) ?></div>
                <div class="small text-muted"><?= e($publishedModules ?? 0) ?> materi &bull; <?= e($publishedQuizzes ?? 0) ?> kuis</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4">
                <h2 class="h6 fw-bold mb-0">Pengguna aktif per role</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                    <tr>
                        <th scope="col">Role</th>
                        <th scope="col" class="text-end">Jumlah</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($roleLabels as $key => $label): ?>
                        <tr>
                            <td>
                                <?= e($label) ?>
                                <span class="badge text-bg-light text-muted ms-1"><?= e($key) ?></span>
                            </td>
                            <td class="text-end fw-semibold"><?= e($roleCounts[$key] ?? 0) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white border-0 small text-muted">
                Sekolah: <?= e($schoolCount) ?> &bull; Kelas: <?= e($classCount) ?> &bull; Kategori sampah: <?= e($activeCategoryCount ?? 0) ?>/<?= e($categoryCount ?? 0) ?> aktif &bull; Akun demo: <?= e($demoUsers) ?>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4 d-flex justify-content-between align-items-center gap-2">
                <h2 class="h6 fw-bold mb-0">Pengajuan terbaru menunggu verifikasi penerima</h2>
                <a href="<?= e(url('/admin/deposits')) ?>" class="small text-decoration-none">Semua pengajuan</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                    <tr>
                        <th scope="col">Penyetor</th>
                        <th scope="col">Bank Sampah</th>
                        <th scope="col" class="text-center">Item</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (($recentPending ?? []) === []): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Tidak ada pengajuan yang menunggu verifikasi penerima.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recentPending as $row): ?>
                            <?php $status = (string) $row['status']; ?>
                            <tr>
                                <td class="fw-semibold"><?= e($row['user_name']) ?></td>
                                <td><?= e($row['bank_name']) ?></td>
                                <td class="text-center"><?= e($row['item_count'] ?? 0) ?> kategori</td>
                                <td><span class="badge <?= e($statusBadges[$status] ?? 'text-bg-light') ?>"><?= e($statusLabels[$status] ?? ucfirst($status)) ?></span></td>
                                <td class="text-end">
                                    <a href="<?= e(url('/admin/deposits/' . (int) $row['id'])) ?>" class="btn btn-outline-success btn-sm">Detail</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white border-0">
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= e(url('/admin/users')) ?>" class="btn btn-outline-success btn-sm">Kelola Pengguna</a>
                    <a href="<?= e(url('/admin/waste-banks')) ?>" class="btn btn-outline-success btn-sm">Bank Sampah</a>
                    <a href="<?= e(url('/admin/waste-categories')) ?>" class="btn btn-outline-success btn-sm">Kategori Sampah</a>
                    <a href="<?= e(url('/admin/analytics')) ?>" class="btn btn-outline-success btn-sm">Analitik</a>
                    <a href="<?= e(url('/admin/reports')) ?>" class="btn btn-outline-success btn-sm">Laporan CSV</a>
                    <a href="<?= e(url('/admin/audit-logs')) ?>" class="btn btn-outline-secondary btn-sm">Audit Log</a>
                </div>
            </div>
        </div>
    </div>
</div>
