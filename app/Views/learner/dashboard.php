<?php
$roleLabels = [
    'siswa' => 'Siswa',
    'masyarakat' => 'Masyarakat',
];
$roleName = (string) ($user['role_name'] ?? '');
$roleLabel = $roleLabels[$roleName] ?? ucfirst($roleName);

$features = [
    ['Edukasi Lingkungan', 'Modul pembelajaran tentang pemilahan sampah dan lingkungan. Setiap modul punya ringkasan dan estimasi waktu baca.'],
    ['Kuis Pemahaman', 'Uji pemahaman lewat kuis pilihan ganda. Skor dihitung di server dan progres belajar tercatat.'],
    ['Bank Sampah Digital', 'Ajukan setoran sampah ke bank sampah terdekat. Admin memeriksa dan menimbang berat aktualnya.'],
    ['Poin Eco', 'Poin Eco masuk ke akun setelah setoran selesai diverifikasi. Poin dihitung dari berat aktual dan tarif kategori.'],
];

$steps = [
    ['1', 'Belajar', 'Buka materi lingkungan untuk memahami jenis sampah dan cara memilahnya.'],
    ['2', 'Kerjakan Kuis', 'Jawab kuis di akhir materi untuk menguji pemahamanmu.'],
    ['3', 'Setor Sampah', 'Pilih bank sampah, tentukan kategori dan perkiraan berat, lalu kirim pengajuan setoran.'],
    ['4', 'Verifikasi Admin', 'Admin memeriksa dan menimbang berat aktual. Setelah disetujui dan diselesaikan, poin Eco masuk ke akunmu.'],
];

$roles = [
    ['Siswa', 'Belajar, mengerjakan kuis, dan menyetor sampah untuk mendapatkan poin Eco.'],
    ['Masyarakat', 'Memakai fitur belajar dan Bank Sampah Digital seperti siswa.'],
    ['Guru', 'Melihat data sekolah sendiri: siswa, progres belajar, dan setoran siswa.'],
    ['Admin', 'Mengelola pengguna, bank sampah, kategori, materi, kuis, verifikasi setoran, analitik, dan laporan.'],
];
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Tentang ECOCYCLE</h1>
        <p class="text-secondary mb-0">Halo, <?= e($user['name'] ?? '') ?>. Kenali dulu apa itu ECOCYCLE dan cara memakainya.</p>
    </div>
    <span class="badge text-bg-success align-self-start align-self-md-center px-3 py-2"><?= e($roleLabel) ?></span>
</div>

<div class="hero p-4 p-lg-5 shadow-sm mb-4">
    <div class="row align-items-center g-4">
        <div class="col-lg-8">
            <span class="badge hero-badge rounded-pill px-3 py-2 mb-3">Smart Waste Management &amp; Environmental Education</span>
            <h2 class="h3 fw-bold text-success-emphasis mb-3">Apa itu ECOCYCLE?</h2>
            <p class="text-secondary mb-3">
                ECOCYCLE adalah platform pendidikan lingkungan dan bank sampah digital.
                ECOCYCLE menyatukan tiga hal dalam satu tempat: belajar materi lingkungan,
                mengerjakan kuis, dan menyetor sampah ke bank sampah untuk mendapatkan poin Eco.
            </p>
            <p class="text-secondary mb-0">
                Tujuannya membantu siswa dan masyarakat memahami cara memilah sampah,
                lalu mengubah kebiasaan itu menjadi kontribusi nyata yang tercatat.
            </p>
        </div>
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="fw-semibold mb-2">Mulai dari sini</div>
                    <div class="d-grid gap-2">
                        <a href="<?= e(url('/materials')) ?>" class="btn btn-success btn-sm">Mulai Belajar</a>
                        <a href="<?= e(url('/waste-banks')) ?>" class="btn btn-outline-success btn-sm">Lihat Bank Sampah</a>
                        <a href="<?= e(url('/deposits/create')) ?>" class="btn btn-outline-success btn-sm">Ajukan Setoran</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require BASE_PATH . '/app/Views/partials/receiver-marketplace.php'; ?>

<section class="mb-4">
    <h2 class="h4 fw-bold mb-3">Fitur utama</h2>
    <div class="row g-3">
        <?php foreach ($features as $feature): ?>
            <div class="col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="feature-icon mb-3"><?= e(mb_substr($feature[0], 0, 1)) ?></div>
                        <h3 class="h6 fw-bold"><?= e($feature[0]) ?></h3>
                        <p class="small text-secondary mb-0"><?= e($feature[1]) ?></p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="mb-4">
    <h2 class="h4 fw-bold mb-3">Cara kerja</h2>
    <div class="row g-3">
        <?php foreach ($steps as $step): ?>
            <div class="col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body d-flex gap-3">
                        <div class="step-number"><?= e($step[0]) ?></div>
                        <div>
                            <h3 class="h6 fw-bold mb-1"><?= e($step[1]) ?></h3>
                            <p class="small text-secondary mb-0"><?= e($step[2]) ?></p>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="mb-4">
    <h2 class="h4 fw-bold mb-3">Peran pengguna</h2>
    <div class="row g-3">
        <?php foreach ($roles as $role): ?>
            <div class="col-sm-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h3 class="h6 fw-bold mb-1"><?= e($role[0]) ?></h3>
                        <p class="small text-secondary mb-0"><?= e($role[1]) ?></p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
        <div>
            <div class="fw-semibold">Siap mencoba?</div>
            <div class="small text-secondary">Mulai dari materi belajar, lalu ajukan setoran sampah pertamamu.</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= e(url('/materials')) ?>" class="btn btn-success btn-sm">Belajar Sekarang</a>
            <a href="<?= e(url('/deposits/create')) ?>" class="btn btn-outline-success btn-sm">Ajukan Setoran</a>
            <a href="<?= e(url('/waste-bank')) ?>" class="btn btn-outline-success btn-sm">Bank Sampah Digital</a>
        </div>
    </div>
</div>
