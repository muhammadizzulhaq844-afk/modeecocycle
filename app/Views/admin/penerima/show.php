<?php
use App\Models\WasteSubmission;
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Detail Penerima: <?= e($profile['name']) ?></h1>
        <p class="text-secondary mb-0"><?= e($profile['email']) ?> &bull; Hanya data (Penerbit tidak memberi koin).</p>
    </div>
    <a href="<?= e(url('/admin/penerima')) ?>" class="btn btn-outline-secondary btn-sm align-self-start align-self-md-center">Kembali</a>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">Data Diri &amp; Lokasi</h2>
                <dl class="row small mb-0">
                    <dt class="col-5 text-muted">Nama</dt><dd class="col-7"><?= e($profile['name']) ?></dd>
                    <dt class="col-5 text-muted">Email</dt><dd class="col-7"><?= e($profile['email']) ?></dd>
                    <dt class="col-5 text-muted">No. WA</dt><dd class="col-7"><?= e($profile['wa_number'] ?? '-') ?></dd>
                    <dt class="col-5 text-muted">No. KTP</dt><dd class="col-7"><?= e($profile['ktp_number'] ?? '-') ?></dd>
                    <dt class="col-5 text-muted">Lokasi penerimaan</dt><dd class="col-7"><?= e($profile['location_name'] ?? '-') ?></dd>
                    <dt class="col-5 text-muted">Alamat</dt><dd class="col-7"><?= e($profile['address'] ?? '-') ?><?= !empty($profile['city']) ? ', ' . e($profile['city']) : '' ?></dd>
                    <dt class="col-5 text-muted">Bank/Lokasi</dt><dd class="col-7"><?= e($profile['bank_name'] ?? '-') ?></dd>
                    <dt class="col-5 text-muted">Kurs koin</dt><dd class="col-7">1 koin = Rp<?= e(number_format((float) ($profile['coin_rate'] ?? 1), 2)) ?></dd>
                    <dt class="col-5 text-muted">Minimal tarik</dt><dd class="col-7"><?= e($profile['min_withdraw'] ?? 0) ?> koin</dd>
                    <dt class="col-5 text-muted">Status profil</dt>
                    <dd class="col-7">
                        <span class="badge <?= (int) $profile['is_complete'] === 1 ? 'text-bg-success' : 'text-bg-warning' ?>">
                            <?= (int) $profile['is_complete'] === 1 ? 'Lengkap' : 'Belum lengkap' ?>
                        </span>
                    </dd>
                </dl>
            </div>
        </div>
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">Kategori Diterima</h2>
                <?php if ($categories === []): ?>
                    <p class="small text-muted mb-0">Belum ada kategori aktif.</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush small">
                        <?php foreach ($categories as $cat): ?>
                            <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                <span><?= e($cat['name']) ?></span>
                                <span class="text-muted"><?= e(number_format((float) $cat['eco_points_per_unit'], 2)) ?> koin/<?= e($cat['unit']) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="row g-3 mb-4">
            <div class="col-6 col-xl-3">
                <div class="card border-0 shadow-sm h-100"><div class="card-body">
                    <div class="text-muted small text-uppercase fw-semibold">Total setoran</div>
                    <div class="stat-number"><?= e($summary['total'] ?? 0) ?></div>
                </div></div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="card border-0 shadow-sm h-100"><div class="card-body">
                    <div class="text-muted small text-uppercase fw-semibold">Selesai</div>
                    <div class="stat-number"><?= e($summary['completed'] ?? 0) ?></div>
                </div></div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="card border-0 shadow-sm h-100"><div class="card-body">
                    <div class="text-muted small text-uppercase fw-semibold">Menunggu</div>
                    <div class="stat-number"><?= e($summary['pending'] ?? 0) ?></div>
                </div></div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="card border-0 shadow-sm h-100"><div class="card-body">
                    <div class="text-muted small text-uppercase fw-semibold">Koin diberikan</div>
                    <div class="stat-number"><?= e($summary['points_earned'] ?? 0) ?></div>
                </div></div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 pt-4">
                <h2 class="h6 fw-bold mb-0">Setoran Terbaru</h2>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0 small">
                    <thead class="table-light">
                    <tr>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Penyetor</th>
                        <th scope="col" class="text-end">Koin</th>
                        <th scope="col">Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($recent === []): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">Belum ada setoran.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recent as $row): ?>
                            <tr>
                                <td class="text-muted text-nowrap"><?= e(format_datetime($row['created_at'] ?? null)) ?></td>
                                <td><?= e($row['user_name']) ?></td>
                                <td class="text-end"><?= e($row['points_awarded']) ?></td>
                                <td><span class="badge text-bg-light border"><?= e(WasteSubmission::statusLabel((string) $row['status'])) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
