<?php
use App\Models\WasteSubmission;

$status = (string) (($profile['is_complete'] ?? 0) == 1 ? 'Aktif' : 'Belum lengkap');
?>
<div class="eco-hero-banner mb-4">
    <div class="row align-items-center g-3">
        <div class="col-md-8">
            <span class="badge hero-badge rounded-pill px-3 py-2 mb-2">Penanggulangan &bull; Penerima</span>
            <h1 class="h3 fw-bold mb-1">Dashboard Penerima</h1>
            <p class="text-secondary mb-3">Halo, <?= e($profile['name'] ?? 'Penerima') ?>. Kelola setoran sampah dan koin yang Anda berikan.</p>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= e(url('/penerima/deposits')) ?>" class="btn btn-success btn-sm">Setoran Masuk</a>
                <a href="<?= e(url('/penerima/withdrawals')) ?>" class="btn btn-outline-success btn-sm">Penarikan Koin</a>
            </div>
        </div>
        <div class="col-md-4 d-none d-md-flex justify-content-end">
            <img src="<?= e(asset('images/04_tempat_sampah_terpilah.png')) ?>" alt="Ilustrasi tempat sampah terpilah" class="eco-hero-illustration" loading="eager">
        </div>
    </div>
</div>

<?php if ((int) ($profile['is_complete'] ?? 0) !== 1): ?>
    <div class="alert alert-warning">
        Profil penerima belum lengkap. <a href="<?= e(url('/penerima/profil')) ?>" class="fw-semibold">Lengkapi data diri, no WA, KTP, dan lokasi penerimaan sampah</a> terlebih dahulu.
    </div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small text-uppercase fw-semibold">Setoran menunggu</div>
                <div class="stat-number"><?= e($summary['pending'] ?? 0) ?></div>
                <div class="small text-muted">Perlu ditimbang & disetujui</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small text-uppercase fw-semibold">Setoran selesai</div>
                <div class="stat-number"><?= e($summary['completed'] ?? 0) ?></div>
                <div class="small text-muted">Dari <?= e($summary['total'] ?? 0) ?> pengajuan</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small text-uppercase fw-semibold">Koin diberikan</div>
                <div class="stat-number"><?= e($coinsGiven) ?></div>
                <div class="small text-muted">Total koin yang sudah masuk ke penyetor</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small text-uppercase fw-semibold">Penarikan menunggu</div>
                <div class="stat-number"><?= e($pendingWithdrawals) ?></div>
                <div class="small text-muted"><?= e($acceptedCategories) ?> kategori diterima</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4 d-flex justify-content-between align-items-center gap-2">
                <h2 class="h6 fw-bold mb-0">Setoran Terbaru</h2>
                <a href="<?= e(url('/penerima/deposits')) ?>" class="small text-decoration-none">Lihat semua</a>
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
                        <tr><td colspan="4" class="text-center text-muted py-4">Belum ada setoran masuk.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recent as $row): ?>
                            <?php $st = (string) $row['status']; ?>
                            <tr>
                                <td class="text-muted text-nowrap"><?= e(format_datetime($row['created_at'] ?? null)) ?></td>
                                <td><?= e($row['user_name']) ?></td>
                                <td class="text-end"><?= e($st === 'completed' ? '+' . $row['points_awarded'] : '± ' . $row['estimated_points']) ?></td>
                                <td><span class="badge text-bg-light border"><?= e(WasteSubmission::statusLabel($st)) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">Profil &amp; Lokasi Penerimaan</h2>
                <?php if ($bank !== null): ?>
                    <dl class="row small mb-3">
                        <dt class="col-5 text-muted">Lokasi</dt><dd class="col-7"><?= e($profile['location_name'] ?? $bank['name']) ?></dd>
                        <dt class="col-5 text-muted">Alamat</dt><dd class="col-7"><?= e($profile['address'] ?? $bank['address']) ?><?= !empty($profile['city']) ? ', ' . e($profile['city']) : '' ?></dd>
                        <dt class="col-5 text-muted">No. WA</dt><dd class="col-7"><?= e($profile['wa_number'] ?? '-') ?></dd>
                        <dt class="col-5 text-muted">Kurs koin</dt><dd class="col-7">1 koin = Rp<?= e(number_format((float) ($profile['coin_rate'] ?? 1), 2)) ?></dd>
                        <dt class="col-5 text-muted">Min. tarik</dt><dd class="col-7"><?= e($profile['min_withdraw'] ?? 0) ?> koin</dd>
                    </dl>
                <?php else: ?>
                    <p class="small text-muted">Data lokasi belum diisi.</p>
                <?php endif; ?>
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= e(url('/penerima/profil')) ?>" class="btn btn-outline-success btn-sm">Edit Profil</a>
                    <a href="<?= e(url('/penerima/kategori')) ?>" class="btn btn-outline-success btn-sm">Kategori &amp; Tarif</a>
                </div>
            </div>
        </div>
    </div>
</div>
