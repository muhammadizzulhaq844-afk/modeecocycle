<?php
$roleLabels = [
    'siswa' => 'Siswa',
    'masyarakat' => 'Masyarakat',
];
$roleName = (string) ($user['role_name'] ?? '');
$roleLabel = $roleLabels[$roleName] ?? ucfirst($roleName);

$features = [
    ['Edukasi Lingkungan', 'Modul pembelajaran tentang pemilahan sampah dan lingkungan. Setiap modul punya ringkasan dan estimasi waktu baca.', '<path d="M12 7v14"/><path d="M3 18a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h5a4 4 0 0 1 4 4 4 4 0 0 1 4-4h5a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1h-6a3 3 0 0 0-3 3 3 3 0 0 0-3-3z"/>'],
    ['Kuis Pemahaman', 'Uji pemahaman lewat kuis pilihan ganda. Skor dihitung di server dan progres belajar tercatat.', '<rect width="8" height="4" x="8" y="2" rx="1" ry="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="m9 14 2 2 4-4"/>'],
    ['Bank Sampah Digital', 'Ajukan setoran sampah ke bank sampah terdekat. Admin memeriksa dan menimbang berat aktualnya.', '<path d="M7 19H4.815a1.83 1.83 0 0 1-1.57-.881 1.785 1.785 0 0 1-.004-1.784L7.196 9.5"/><path d="M11 19h8.2a1.8 1.8 0 0 0 1.55-.89l.04-.07a1.8 1.8 0 0 0 0-1.8L17 9.5"/><path d="m14 16-3 3 3 3"/><path d="M8.293 13.596 7.196 9.5 3.1 10.598"/><path d="m9.344 5.811 1.093-1.892A1.83 1.83 0 0 1 11.985 3a1.784 1.784 0 0 1 1.546.888l3.943 6.843"/><path d="m13.378 9.633 4.096 1.098 1.097-4.096"/>'],
    ['Poin Eco', 'Poin Eco masuk ke akun setelah setoran selesai diverifikasi. Poin dihitung dari berat aktual dan tarif kategori.', '<circle cx="8" cy="8" r="6"/><path d="M18.09 10.37A6 6 0 1 1 10.34 18"/><path d="M7 6h1v4"/><path d="m16.71 13.88.7.71-2.82 2.82"/>'],
];

$steps = [
    ['1', 'Belajar', 'Buka materi lingkungan untuk memahami jenis sampah dan cara memilahnya.'],
    ['2', 'Kerjakan Kuis', 'Jawab kuis di akhir materi untuk menguji pemahamanmu.'],
    ['3', 'Setor Sampah', 'Pilih bank sampah, tentukan kategori dan perkiraan berat, lalu kirim pengajuan setoran.'],
];

$roles = [
    ['Siswa', 'Belajar, mengerjakan kuis, dan menyetor sampah untuk mendapatkan poin Eco.'],
    ['Masyarakat', 'Memakai fitur belajar dan Bank Sampah Digital seperti siswa.'],
    ['Guru', 'Melihat data sekolah sendiri: siswa, progres belajar, dan setoran siswa.'],
    ['Admin', 'Mengelola pengguna, bank sampah, kategori, materi, kuis, verifikasi setoran, analitik, dan laporan.'],
];
?>
<div class="eco-hero-banner mb-4">
    <div class="row align-items-center g-3">
        <div class="col-md-8">
            <span class="badge hero-badge rounded-pill px-3 py-2 mb-2"><?= e($roleLabel) ?> &bull; Learn. Sort. Act.</span>
            <h1 class="h3 fw-bold mb-1">Tentang ECOCYCLE</h1>
            <p class="text-secondary mb-0">Halo, <?= e($user['name'] ?? '') ?>. Kenali dulu apa itu ECOCYCLE dan cara memakainya.</p>
        </div>
        <div class="col-md-4 d-none d-md-flex justify-content-end">
            <img src="<?= e(asset('images/01_bumi_daur_ulang.png')) ?>" alt="Ilustrasi bumi dan daur ulang ECOCYCLE" class="eco-hero-illustration" loading="eager">
        </div>
    </div>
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


<section class="mb-4">
    <h2 class="h4 fw-bold mb-3">Fitur utama</h2>
    <div class="row g-3">
        <?php foreach ($features as $feature): ?>
            <div class="col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="feature-icon mb-3">
                            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $feature[2] ?></svg>
                        </div>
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
