<?php
use App\Core\Auth;

$isLoggedIn = Auth::check();

$goals = [
    ['Meningkatkan literasi lingkungan', 'Membantu siswa, guru, dan masyarakat memahami jenis sampah, cara memilah, dan dampaknya bagi lingkungan.'],
    ['Mempermudah setor sampah', 'Menghubungkan penyetor dengan penerima sampah aktif melalui satu alur pengajuan yang jelas dan tercatat.'],
    ['Menghargai kontribusi', 'Memberikan koin Eco dari setoran yang sudah diverifikasi penerima, dengan tarif dan saldo yang transparan.'],
    ['Menyediakan data nyata', 'Menampilkan statistik setoran, pembelajaran, dan kontribusi pengguna sebagai dasar evaluasi lingkungan.'],
];

$features = [
    ['Edukasi Lingkungan', 'Modul pembelajaran lingkungan yang tersusun rapi, lengkap dengan ringkasan dan estimasi waktu baca.'],
    ['Kuis Pemahaman', 'Uji pemahaman lewat kuis pilihan ganda. Skor dihitung di server dan progres belajar tercatat.'],
    ['Bank Sampah Digital', 'Ajukan setoran sampah ke penerima, lalu pantau status pengajuan sampai selesai.'],
    ['Verifikasi Penerima', 'Penerima memeriksa berat aktual dan kategori sampah sebelum koin Eco diberikan.'],
    ['Koin Eco', 'Koin masuk ke akun setelah setoran selesai diverifikasi. Saldo tercatat per penerima.'],
    ['Analitik & Laporan', 'Statistik sampah, pembelajaran, dan kontribusi pengguna dihitung dari data nyata.'],
];

$profileItems = [
    ['Pembuat', 'Tim ECOCYCLE'],
    ['Kompetisi', 'Traspac Competition 2027'],
    ['Teknologi', 'PHP Native, Supabase/PostgreSQL, Bootstrap 5'],
    ['Fokus', 'Pendidikan lingkungan dan bank sampah digital'],
    ['Status', 'Aktif — Versi 1.0'],
];
?>
<section class="container py-4 py-lg-5">
    <div class="hero p-4 p-lg-5 shadow-sm">
        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <span class="badge hero-badge rounded-pill px-3 py-2 mb-3">Smart Waste Management &amp; Environmental Education</span>
                <h1 class="display-5 fw-bold text-success-emphasis mb-3">Belajar lingkungan, kelola sampah, raih poin.</h1>
                <p class="lead text-secondary mb-4">
                    ECOCYCLE menyatukan pendidikan lingkungan dengan bank sampah digital.
                    Materi, kuis, setoran sampah, dan verifikasi penerima ada dalam satu platform.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <?php if ($isLoggedIn): ?>
                        <a class="btn btn-success btn-lg px-4" href="<?= e(url(dashboard_path((string) Auth::role()))) ?>">Buka Dashboard</a>
                    <?php else: ?>
                        <a class="btn btn-success btn-lg px-4" href="<?= e(url('/login')) ?>">Masuk</a>
                        <a class="btn btn-outline-success btn-lg px-4" href="<?= e(url('/register')) ?>">Daftar Akun</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="container pb-4" id="pengertian">
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4 p-lg-5">
            <span class="badge text-bg-success mb-2">Pengertian</span>
            <h2 class="h4 fw-bold mb-3">Apa itu ECOCYCLE?</h2>
            <p class="text-secondary mb-3">
                ECOCYCLE adalah platform pendidikan lingkungan dan bank sampah digital.
                Platform ini mempertemukan penyetor sampah, penerima sampah, guru, dan pengelola data
                dalam satu tempat yang aman dan mudah dipakai.
            </p>
            <p class="text-secondary mb-0">
                Pengguna dapat membaca materi, mengerjakan kuis, mengajukan setoran sampah,
                memantau verifikasi, dan melihat koin Eco yang diperoleh dari setoran selesai.
                Penerima sampah dapat mempromosikan lokasi dan kategori yang diterima melalui profil mereka.
            </p>
        </div>
    </div>
</section>

<section class="container pb-4" id="tujuan">
    <h2 class="h4 fw-bold mb-3">Tujuan</h2>
    <div class="row g-3">
        <?php foreach ($goals as $index => $goal): ?>
            <div class="col-sm-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body d-flex gap-3">
                        <div class="step-number"><?= e($index + 1) ?></div>
                        <div>
                            <h3 class="h6 fw-bold mb-1"><?= e($goal[0]) ?></h3>
                            <p class="small text-secondary mb-0"><?= e($goal[1]) ?></p>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="container pb-4" id="fitur-dukungan">
    <h2 class="h4 fw-bold mb-3">Fitur Dukungan</h2>
    <div class="row g-3">
        <?php foreach ($features as $feature): ?>
            <div class="col-sm-6 col-xl-4">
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

<section class="container pb-5" id="profil-web">
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4 p-lg-5">
            <span class="badge text-bg-success mb-2">Profil Web</span>
            <h2 class="h4 fw-bold mb-3">Tentang Pembuat</h2>
            <div class="row g-4 align-items-start">
                <div class="col-lg-7">
                    <ul class="list-group list-group-flush">
                        <?php foreach ($profileItems as $item): ?>
                            <li class="list-group-item px-0 d-flex flex-column flex-sm-row gap-1">
                                <span class="text-muted small text-uppercase fw-semibold" style="min-width: 130px;"><?= e($item[0]) ?></span>
                                <span class="fw-semibold"><?= e($item[1]) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <div class="col-lg-5">
                    <div class="bg-eco p-4 rounded-4 border h-100">
                        <h3 class="h6 fw-bold mb-2">ECOCYCLE</h3>
                        <p class="small text-secondary mb-3">
                            Smart Waste Management &amp; Environmental Education Platform.
                            Dibuat untuk mendukung pembelajaran lingkungan dan pengelolaan sampah yang tercatat.
                        </p>
                        <div class="d-flex flex-wrap gap-2">
                            <?php if ($isLoggedIn): ?>
                                <a class="btn btn-success btn-sm" href="<?= e(url(dashboard_path((string) Auth::role()))) ?>">Buka Dashboard</a>
                            <?php else: ?>
                                <a class="btn btn-success btn-sm" href="<?= e(url('/register')) ?>">Daftar Akun</a>
                                <a class="btn btn-outline-success btn-sm" href="<?= e(url('/login')) ?>">Masuk</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
