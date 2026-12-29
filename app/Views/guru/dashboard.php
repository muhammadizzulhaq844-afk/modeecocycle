<?php
use App\Models\WasteSubmission;
?>
<div class="eco-hero-banner mb-4">
    <div class="row align-items-center g-3">
        <div class="col-md-8">
            <span class="badge hero-badge rounded-pill px-3 py-2 mb-2">Penanggulangan &bull; Guru</span>
            <h1 class="h3 fw-bold mb-1">Dashboard Guru</h1>
            <p class="text-secondary mb-3">Halo, <?= e($user['name'] ?? 'Guru') ?>. Buat kuis dengan kode dan setor sampah untuk mendapat koin.</p>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= e(url('/guru/quizzes/create')) ?>" class="btn btn-success btn-sm">+ Buat Kuis</a>
                <a href="<?= e(url('/deposits/create')) ?>" class="btn btn-outline-success btn-sm">+ Ajukan Setoran</a>
            </div>
        </div>
        <div class="col-md-4 d-none d-md-flex justify-content-end">
            <img src="<?= e(asset('images/03_karakter_pengguna.png')) ?>" alt="Ilustrasi karakter edukasi lingkungan" class="eco-hero-illustration" loading="eager">
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <div class="text-muted small text-uppercase fw-semibold">Kuis saya</div>
            <div class="stat-number"><?= e($quizCount) ?></div>
            <div class="small text-muted"><?= e($questionCount) ?> soal dibuat</div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <div class="text-muted small text-uppercase fw-semibold">Total koin</div>
            <div class="stat-number"><?= e($totalCoins) ?></div>
            <div class="small text-muted">Dari setoran selesai</div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <div class="text-muted small text-uppercase fw-semibold">Setoran selesai</div>
            <div class="stat-number"><?= e($depositSummary['completed'] ?? 0) ?></div>
            <div class="small text-muted">Dari <?= e($depositSummary['total'] ?? 0) ?> pengajuan</div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <div class="text-muted small text-uppercase fw-semibold">Setoran menunggu</div>
            <div class="stat-number"><?= e($depositSummary['pending'] ?? 0) ?></div>
            <div class="small text-muted"><?= e($depositSummary['rejected'] ?? 0) ?> ditolak</div>
        </div></div>
    </div>
</div>

<?php require BASE_PATH . '/app/Views/partials/receiver-marketplace.php'; ?>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4 d-flex justify-content-between align-items-center gap-2">
                <h2 class="h6 fw-bold mb-0">Setoran Terbaru Saya</h2>
                <a href="<?= e(url('/deposits')) ?>" class="small text-decoration-none">Lihat semua</a>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0 small">
                    <thead class="table-light">
                    <tr>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Penerima</th>
                        <th scope="col" class="text-end">Koin</th>
                        <th scope="col">Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($recentDeposits === []): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">Belum ada pengajuan setoran. <a href="<?= e(url('/deposits/create')) ?>" class="fw-semibold">Ajukan sekarang</a>.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentDeposits as $row): ?>
                            <tr>
                                <td class="text-muted text-nowrap"><a href="<?= e(url('/deposits/' . (int) $row['id'])) ?>" class="text-decoration-none"><?= e(format_datetime($row['created_at'] ?? null)) ?></a></td>
                                <td><?= e($row['receiver_name'] ?? $row['bank_name']) ?></td>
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
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-0 pt-4">
                <h2 class="h6 fw-bold mb-0">Koin per Penerima</h2>
            </div>
            <div class="card-body pt-2">
                <?php if ($coinBalances === []): ?>
                    <p class="small text-muted mb-0">Belum ada koin. Koin masuk setelah penerima menyelesaikan pengajuan setoran Anda.</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush small">
                        <?php foreach ($coinBalances as $row): ?>
                            <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-semibold"><?= e($row['penerima_name']) ?></div>
                                    <div class="text-muted"><?= e($row['location_name'] ?? '-') ?></div>
                                </div>
                                <span class="fw-bold text-success-emphasis"><?= e($row['balance']) ?> koin</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <a href="<?= e(url('/waste-bank')) ?>" class="btn btn-outline-success btn-sm mt-3">Tarik Koin</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-2">Kuis dengan Kode</h2>
                <p class="small text-secondary mb-3">Buat kuis, tambahkan soal bergambar dan opsi jawaban, lalu bagikan kode kuis kepada pengguna. Pengguna membuka <strong>Gabung Kuis</strong> dan memasukkan kode tersebut.</p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= e(url('/guru/quizzes')) ?>" class="btn btn-outline-success btn-sm">Kuis Saya</a>
                    <a href="<?= e(url('/guru/quizzes/create')) ?>" class="btn btn-success btn-sm">Buat Kuis Baru</a>
                </div>
            </div>
        </div>
    </div>
</div>
