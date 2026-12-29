(function () {
    'use strict';

    var FEATURES = {
        'materi-edukasi': {
            title: 'Materi Edukasi',
            category: 'Edukasi Lingkungan',
            desc: 'Modul pembelajaran lingkungan yang tersusun rapi tentang jenis sampah, cara memilah, dan dampaknya bagi bumi, lengkap dengan ringkasan serta estimasi waktu baca.',
            benefit: 'Meningkatkan literasi lingkungan secara terstruktur dan mudah dipahami.',
            users: 'Pengguna (Siswa & Masyarakat), Guru, Admin'
        },
        'kuis-interaktif': {
            title: 'Kuis Interaktif',
            category: 'Edukasi Lingkungan',
            desc: 'Evaluasi pemahaman melalui kuis pilihan ganda yang dapat diakses dengan kode kuis. Skor dihitung langsung oleh server dengan pembahasan setiap soal.',
            benefit: 'Memastikan materi dipahami dengan baik dan mendorong belajar aktif.',
            users: 'Pengguna (Siswa & Masyarakat), Guru'
        },
        'progres-pembelajaran': {
            title: 'Progres Pembelajaran',
            category: 'Edukasi Lingkungan',
            desc: 'Pencatatan otomatis modul yang telah dibaca dan riwayat hasil kuis yang telah dikerjakan oleh setiap pengguna.',
            benefit: 'Membantu pengguna dan guru memantau perkembangan belajar secara nyata.',
            users: 'Pengguna (Siswa & Masyarakat), Guru'
        },
        'pengajuan-setoran': {
            title: 'Pengajuan Setoran',
            category: 'Pengelolaan Sampah',
            desc: 'Fitur yang memungkinkan pengguna mengajukan setoran sampah melalui platform ECOCYCLE untuk diteruskan kepada pihak penerima atau pengelola sampah.',
            benefit: 'Menyediakan alur setor sampah yang jelas, tercatat, dan transparan.',
            users: 'Pengguna (Siswa & Masyarakat), Guru'
        },
        'verifikasi-setoran': {
            title: 'Verifikasi Setoran',
            category: 'Pengelolaan Sampah',
            desc: 'Proses pemeriksaan kategori, penimbangan berat aktual, serta persetujuan, penolakan, dan penyelesaian setoran sampah oleh penerima.',
            benefit: 'Menjaga akurasi data berat sampah dan validitas pemberian koin Eco.',
            users: 'Penerima Setoran (Penanggulangan)'
        },
        'riwayat-setoran': {
            title: 'Riwayat Setoran',
            category: 'Pengelolaan Sampah',
            desc: 'Daftar lengkap seluruh pengajuan setoran sampah beserta statusnya (Menunggu, Disetujui, Selesai, atau Ditolak) dan rincian berat aktual.',
            benefit: 'Memudahkan pelacakan setiap setoran dari awal hingga selesai.',
            users: 'Pengguna, Penerima Setoran, Admin'
        },
        'bank-sampah-digital': {
            title: 'Bank Sampah Digital',
            category: 'Pengelolaan Sampah',
            desc: 'Direktori lokasi penerima sampah aktif beserta kategori sampah yang diterima dan tarif poin per satuan yang dikelola secara transparan.',
            benefit: 'Menghubungkan penyetor dengan penerima sampah terdekat dengan cepat.',
            users: 'Pengguna, Guru, Penerima Setoran'
        },
        'eco-points': {
            title: 'Eco Points',
            category: 'Apresiasi Pengguna',
            desc: 'Sistem apresiasi yang memberikan koin Eco kepada pengguna setelah setoran sampah berhasil diverifikasi dan diselesaikan oleh penerima.',
            benefit: 'Memotivasi kebiasaan memilah dan menyetor sampah secara konsisten.',
            users: 'Pengguna (Siswa & Masyarakat), Guru'
        },
        'penarikan-koin': {
            title: 'Penarikan Koin',
            category: 'Apresiasi Pengguna',
            desc: 'Pengajuan pencairan atau penarikan koin Eco sesuai saldo yang dimiliki pada masing-masing penerima sampah.',
            benefit: 'Memberikan nilai nyata atas kontribusi pengelolaan sampah pengguna.',
            users: 'Pengguna, Penerima Setoran'
        },
        'riwayat-poin': {
            title: 'Riwayat Poin',
            category: 'Apresiasi Pengguna',
            desc: 'Buku besar transaksi koin Eco yang mencatat setiap penambahan dari setoran selesai maupun penarikan koin beserta saldo akhir.',
            benefit: 'Menjamin transparansi penuh dan mudah diaudit kapan saja.',
            users: 'Pengguna, Penerima Setoran, Admin'
        },
        'dashboard-admin': {
            title: 'Dashboard Admin',
            category: 'Monitoring & Pengelolaan',
            desc: 'Pusat kontrol utama bagi penerbit untuk melihat ringkasan pengguna aktif, setoran menunggu, statistik sampah, dan aktivitas terbaru secara real-time.',
            benefit: 'Memberikan gambaran menyeluruh terhadap operasional platform ECOCYCLE.',
            users: 'Admin (Penerbit)'
        },
        'analitik-lingkungan': {
            title: 'Analitik Lingkungan',
            category: 'Monitoring & Pengelolaan',
            desc: 'Visualisasi data nyata terkait volume sampah terkumpul per kategori, tren setoran, dan aktivitas pembelajaran di seluruh platform.',
            benefit: 'Mendukung pengambilan keputusan berbasis data lingkungan aktual.',
            users: 'Admin (Penerbit)'
        },
        'manajemen-pengguna': {
            title: 'Manajemen Pengguna',
            category: 'Monitoring & Pengelolaan',
            desc: 'Daftar terpusat untuk mencari, memfilter berdasarkan role atau status, menambah, mengubah data, serta menonaktifkan akun pengguna.',
            benefit: 'Menjaga keamanan dan keteraturan seluruh akun dalam ekosistem.',
            users: 'Admin (Penerbit)'
        },
        'laporan-aktivitas': {
            title: 'Laporan Aktivitas',
            category: 'Monitoring & Pengelolaan',
            desc: 'Fitur ekspor laporan CSV dan Audit Log yang mencatat setiap aktivitas penting sistem beserta waktu dan pelakunya.',
            benefit: 'Memudahkan dokumentasi, evaluasi, dan akuntabilitas platform.',
            users: 'Admin (Penerbit)'
        },
        'dashboard-guru': {
            title: 'Dashboard Guru',
            category: 'Kolaborasi Pendidikan',
            desc: 'Halaman utama guru untuk mengelola kuis berkode, memantau aktivitas setoran pribadi, serta mengakses materi edukasi lingkungan.',
            benefit: 'Mendukung proses belajar mengajar berbasis aksi lingkungan.',
            users: 'Guru (Penanggulangan)'
        },
        'pemantauan-siswa': {
            title: 'Pemantauan Siswa',
            category: 'Kolaborasi Pendidikan',
            desc: 'Tampilan baca-saja bagi guru untuk memantau progres belajar, hasil kuis, dan riwayat setoran siswa di sekolah yang sama.',
            benefit: 'Membantu guru mengevaluasi partisipasi dan pemahaman lingkungan siswa.',
            users: 'Guru (Penanggulangan)'
        },
        'pengelolaan-soal-kuis': {
            title: 'Pengelolaan Soal Kuis',
            category: 'Kolaborasi Pendidikan',
            desc: 'Pembuatan dan pengelolaan kuis lengkap dengan kode akses unik, pertanyaan pilihan ganda, opsi jawaban, dan pembahasan.',
            benefit: 'Memungkinkan guru menyusun evaluasi lingkungan sesuai kebutuhan kelas.',
            users: 'Guru (Penanggulangan), Admin'
        }
    };

    var overlay = document.getElementById('exploreFeaturesOverlay');
    var openBtn = document.getElementById('openExploreFeatures');
    var closeBtn = document.getElementById('closeExploreFeatures');
    var detailPanel = document.getElementById('exploreDetailPanel');
    var detailTitle = document.getElementById('exploreDetailTitle');
    var detailCategory = document.getElementById('exploreDetailCategory');
    var detailDesc = document.getElementById('exploreDetailDesc');
    var detailBenefit = document.getElementById('exploreDetailBenefit');
    var detailUsers = document.getElementById('exploreDetailUsers');
    var detailEmpty = document.getElementById('exploreDetailEmpty');
    var detailContent = document.getElementById('exploreDetailContent');

    if (!overlay || !openBtn) {
        return;
    }

    function openOverlay() {
        overlay.classList.add('is-open');
        overlay.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');
        if (closeBtn) {
            closeBtn.focus();
        }
    }

    function closeOverlay() {
        overlay.classList.remove('is-open');
        overlay.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('overflow-hidden');
        openBtn.focus();
    }

    function selectFeature(key, btn) {
        var data = FEATURES[key];
        if (!data) {
            return;
        }
        var nodes = overlay.querySelectorAll('.explore-node');
        for (var i = 0; i < nodes.length; i++) {
            nodes[i].classList.remove('is-active');
            nodes[i].setAttribute('aria-pressed', 'false');
        }
        if (btn) {
            btn.classList.add('is-active');
            btn.setAttribute('aria-pressed', 'true');
        }
        if (detailEmpty) {
            detailEmpty.classList.add('d-none');
        }
        if (detailContent) {
            detailContent.classList.remove('d-none');
        }
        if (detailTitle) {
            detailTitle.textContent = data.title;
        }
        if (detailCategory) {
            detailCategory.textContent = data.category;
        }
        if (detailDesc) {
            detailDesc.textContent = data.desc;
        }
        if (detailBenefit) {
            detailBenefit.textContent = data.benefit;
        }
        if (detailUsers) {
            detailUsers.textContent = data.users;
        }
        if (detailPanel && window.innerWidth < 992) {
            detailPanel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }

    openBtn.addEventListener('click', openOverlay);
    if (closeBtn) {
        closeBtn.addEventListener('click', closeOverlay);
    }

    overlay.addEventListener('click', function (e) {
        if (e.target === overlay) {
            closeOverlay();
        }
        var nodeBtn = e.target.closest('.explore-node');
        if (nodeBtn) {
            selectFeature(nodeBtn.getAttribute('data-feature'), nodeBtn);
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && overlay.classList.contains('is-open')) {
            closeOverlay();
        }
    });
})();
