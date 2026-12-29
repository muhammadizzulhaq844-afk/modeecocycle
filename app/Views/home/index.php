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
    ['Edukasi Lingkungan', 'Modul pembelajaran lingkungan yang tersusun rapi, lengkap dengan ringkasan dan estimasi waktu baca.', '<path d="M12 7v14"/><path d="M3 18a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h5a4 4 0 0 1 4 4 4 4 0 0 1 4-4h5a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1h-6a3 3 0 0 0-3 3 3 3 0 0 0-3-3z"/>'],
    ['Kuis Pemahaman', 'Uji pemahaman lewat kuis pilihan ganda. Skor dihitung di server dan progres belajar tercatat.', '<rect width="8" height="4" x="8" y="2" rx="1" ry="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="m9 14 2 2 4-4"/>'],
    ['Bank Sampah Digital', 'Ajukan setoran sampah ke penerima, lalu pantau status pengajuan sampai selesai.', '<path d="M7 19H4.815a1.83 1.83 0 0 1-1.57-.881 1.785 1.785 0 0 1-.004-1.784L7.196 9.5"/><path d="M11 19h8.2a1.8 1.8 0 0 0 1.55-.89l.04-.07a1.8 1.8 0 0 0 0-1.8L17 9.5"/><path d="m14 16-3 3 3 3"/><path d="M8.293 13.596 7.196 9.5 3.1 10.598"/><path d="m9.344 5.811 1.093-1.892A1.83 1.83 0 0 1 11.985 3a1.784 1.784 0 0 1 1.546.888l3.943 6.843"/><path d="m13.378 9.633 4.096 1.098 1.097-4.096"/>'],
    ['Verifikasi Penerima', 'Penerima memeriksa berat aktual dan kategori sampah sebelum koin Eco diberikan.', '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>'],
    ['Koin Eco', 'Koin masuk ke akun setelah setoran selesai diverifikasi. Saldo tercatat per penerima.', '<circle cx="8" cy="8" r="6"/><path d="M18.09 10.37A6 6 0 1 1 10.34 18"/><path d="M7 6h1v4"/><path d="m16.71 13.88.7.71-2.82 2.82"/>'],
    ['Analitik & Laporan', 'Statistik sampah, pembelajaran, dan kontribusi pengguna dihitung dari data nyata.', '<path d="M12 16v5"/><path d="M16 14v7"/><path d="M20 10v11"/><path d="m22 3-8.646 8.646a.5.5 0 0 1-.708 0L9.354 8.354a.5.5 0 0 0-.707 0L2 15"/><path d="M4 18v3"/><path d="M8 14v7"/>'],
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
                <p class="lead text-secondary mb-0">
                    ECOCYCLE menyatukan pendidikan lingkungan dengan bank sampah digital.
                    Materi, kuis, setoran sampah, dan verifikasi penerima ada dalam satu platform.
                </p>
                <?php if ($isLoggedIn): ?>
                    <div class="d-flex flex-wrap gap-2 mt-4">
                        <a class="btn btn-success btn-lg rounded-pill px-4" href="<?= e(url(dashboard_path((string) Auth::role()))) ?>">Buka Dashboard</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<section class="container pb-4" id="pengertian">
    <div class="card border-0 shadow-sm pengertian-bg-card">
        <div class="card-body p-4 p-lg-5">
            <span class="badge mb-2">Pengertian</span>
            <h2 class="h4 fw-bold mb-3 text-white">Apa itu ECOCYCLE?</h2>
            <p class="text-white-50 mb-3" style="max-width:640px;">
                ECOCYCLE adalah platform pendidikan lingkungan dan bank sampah digital.
                Platform ini mempertemukan penyetor sampah, penerima sampah, guru, dan pengelola data
                dalam satu tempat yang aman dan mudah dipakai.
            </p>
            <p class="text-white-50 mb-0" style="max-width:640px;">
                Pengguna dapat membaca materi, mengerjakan kuis, mengajukan setoran sampah,
                memantau verifikasi, dan melihat koin Eco yang diperoleh dari setoran selesai.
                Penerima sampah dapat mempromosikan lokasi dan kategori yang diterima melalui profil mereka.
            </p>
        </div>
    </div>
</section>

<section class="container pb-4" id="tujuan">
    <div class="row g-4 align-items-stretch">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4 p-lg-5 d-flex flex-column justify-content-center">
                    <span class="badge text-bg-success align-self-start mb-3">Tujuan</span>
                    <h2 class="h4 fw-bold mb-3">Tujuan ECOCYCLE</h2>
                    <p class="text-secondary mb-3">
                        ECOCYCLE hadir untuk mengubah kesadaran lingkungan menjadi aksi nyata melalui integrasi edukasi dan pengelolaan sampah digital. Platform ini bertujuan meningkatkan pengetahuan masyarakat, membangun kebiasaan memilah sampah, serta menghubungkan pengguna dengan pihak pengelola agar setiap setoran memiliki alur penanganan yang jelas dan bertanggung jawab.
                    </p>
                    <p class="text-secondary mb-0">
                        Melalui kolaborasi antara siswa, masyarakat, guru, dan pengelola sampah, ECOCYCLE berupaya menciptakan lingkungan yang lebih bersih, edukatif, dan berkelanjutan.
                    </p>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm overflow-hidden h-100">
                <img src="<?= e(asset('images/tujuan-sampah.jpg')) ?>" alt="Kondisi pengelolaan sampah di TPA" class="w-100 h-100" style="object-fit:cover;min-height:360px;max-height:460px;display:block;" loading="lazy">
            </div>
        </div>
    </div>
</section>

<section class="container pb-4" id="fitur-dukungan">
    <h2 class="h4 fw-bold mb-3">Fitur Dukungan</h2>
    <div class="row g-3">
        <?php foreach ($features as $feature): ?>
            <div class="col-sm-6 col-xl-4">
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
