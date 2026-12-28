<?php

declare(strict_types=1);

/**
 * 7 materi edukasi awal ECOCYCLE beserta kuis pendamping (masing-masing 3 soal + pembahasan).
 * Dimuat secara aman oleh scripts/install.php (modul yang slug-nya sudah ada tidak ditimpa).
 * Catatan: reward_points selalu 0 karena poin Eco hanya berasal dari setoran sampah terverifikasi.
 */

return [
    [
        'title' => 'Pengolahan Sampah Organik',
        'slug' => 'pengolahan-sampah-organik',
        'category' => 'Organik',
        'summary' => 'Kenali sumber sampah organik rumah tangga dan cara mengolahnya menjadi kompos atau pupuk cair berguna.',
        'estimated_minutes' => 6,
        'cover_image' => '/assets/img/modules/organik.svg',
        'content' => <<<'HTML'
<h2>Apa Itu Sampah Organik?</h2>
<p>Sampah organik adalah sisa bahan hidup yang dapat terurai secara alami oleh mikroorganisme. Di rumah tangga dan sekolah, sekitar separuh volume sampah harian berasal dari jenis ini.</p>
<h3>Contoh Sampah Organik</h3>
<ul>
  <li><strong>Organik basah</strong>: sisa makanan, kulit buah, potongan sayur, ampas kopi, dan teh.</li>
  <li><strong>Organik kering</strong>: daun gugur, ranting kecil, rumput kering, dan sekam padi.</li>
</ul>
<h3>Manfaat Pengolahan Menjadi Kompos</h3>
<p>Jika dibiarkan menumpuk di tempat pembuangan akhir tanpa oksigen, sampah organik menghasilkan gas metana yang memicu pemanasan global. Dengan pengomposan di rumah atau sekolah, sampah organik justru berubah menjadi nutrisi bagi tanah.</p>
<ol>
  <li>Pisahkan sampah organik dari plastik dan logam sejak dari sumber.</li>
  <li>Seimbangkan bahan hijau (kaya nitrogen seperti sisa sayur) dan bahan cokelat (kaya karbon seperti daun kering).</li>
  <li>Jaga kelembapan seperti spons yang diperas dan aduk seminggu sekali agar udara masuk.</li>
  <li>Dalam 4–8 minggu, kompos matang berwarna cokelat gelap dan berbau tanah siap digunakan.</li>
</ol>
<blockquote>Tip praktis: gunakan wadah komposter tertutup di sudut halaman agar tidak mengundang lalat dan bau tidak sedap.</blockquote>
HTML,
        'quiz' => [
            'title' => 'Kuis Pengolahan Sampah Organik',
            'description' => 'Uji pemahamanmu tentang jenis sampah organik dan langkah pengomposan.',
            'passing_score' => 70,
            'time_limit_minutes' => 10,
            'questions' => [
                [
                    'question_text' => 'Manakah di bawah ini yang termasuk contoh sampah organik kering?',
                    'explanation' => 'Daun gugur dan ranting kecil adalah bahan organik kering kaya karbon yang baik dicampur dengan sampah dapur saat mengompos.',
                    'options' => [
                        ['text' => 'Daun gugur dan ranting kecil', 'correct' => true],
                        ['text' => 'Botol minuman plastik PET', 'correct' => false],
                        ['text' => 'Kaleng minuman aluminium', 'correct' => false],
                        ['text' => 'Baterai bekas jam dinding', 'correct' => false],
                    ],
                ],
                [
                    'question_text' => 'Mengapa sampah organik yang menumpuk di TPA tanpa oksigen berbahaya bagi iklim?',
                    'explanation' => 'Pembusukan anaerob (tanpa oksigen) menghasilkan gas metana yang efek rumah kacanya jauh lebih kuat daripada karbon dioksida.',
                    'options' => [
                        ['text' => 'Menghasilkan gas metana pemicu pemanasan global', 'correct' => true],
                        ['text' => 'Mengubah plastik menjadi logam berat', 'correct' => false],
                        ['text' => 'Menghilangkan kadar oksigen di seluruh kota', 'correct' => false],
                        ['text' => 'Membuat tanah menjadi berbatu permanen', 'correct' => false],
                    ],
                ],
                [
                    'question_text' => 'Bagaimana ciri kompos yang sudah matang dan siap digunakan?',
                    'explanation' => 'Kompos matang berwarna cokelat gelap seperti tanah, bertekstur remah, tidak panas lagi, dan beraroma tanah segar.',
                    'options' => [
                        ['text' => 'Berbau menyengat dan berwarna hijau cerah', 'correct' => false],
                        ['text' => 'Berwarna cokelat gelap, remah, dan berbau tanah', 'correct' => true],
                        ['text' => 'Lengket, sangat basah, dan berair', 'correct' => false],
                        ['text' => 'Sama persis seperti bentuk sisa sayuran awal', 'correct' => false],
                    ],
                ],
            ],
        ],
    ],
    [
        'title' => 'Jenis Plastik dan Daur Ulang',
        'slug' => 'jenis-plastik-dan-daur-ulang',
        'category' => 'Plastik',
        'summary' => 'Pahami kode daur ulang plastik (PET, HDPE, PP, dll.) agar plastik bernilai tinggi dan mudah diproses ulang.',
        'estimated_minutes' => 7,
        'cover_image' => '/assets/img/modules/plastik.svg',
        'content' => <<<'HTML'
<h2>Mengenal Kode Daur Ulang Plastik</h2>
<p>Tidak semua plastik memiliki sifat dan cara daur ulang yang sama. Di bagian bawah kemasan plastik biasanya terdapat simbol segitiga berisi angka 1 sampai 7.</p>
<ul>
  <li><strong>1 — PET</strong> (botol air mineral, botol soda): mudah didaur ulang menjadi serat tekstil atau botol baru.</li>
  <li><strong>2 — HDPE</strong> (botol sampo, galon, jerigen): kuat, tahan bahan kimia, dan bernilai daur ulang tinggi.</li>
  <li><strong>3 — PVC</strong> (pipa, pembungkus kabel): sulit didaur ulang dan perlu penanganan khusus.</li>
  <li><strong>4 — LDPE</strong> (kantong belanja, plastik bungkus): fleksibel, sebagian dapat diproses kembali.</li>
  <li><strong>5 — PP</strong> (wadah makanan tahan panas, tutup botol): aman dipakai ulang dan bernilai baik.</li>
  <li><strong>6 — PS</strong> (styrofoam): sangat sulit didaur ulang dan rapuh.</li>
  <li><strong>7 — Lainnya</strong> (plastik campuran/multilayer): paling sulit dipisahkan saat daur ulang.</li>
</ul>
<h3>Persiapan Sebelum Menyetor Plastik</h3>
<p>Kosongkan isi botol, bilas ringan dari sisa minuman/makanan, lalu keringkan dan pipihkan agar menghemat ruang penyimpanan serta menjaga kualitas bahan daur ulang.</p>
HTML,
        'quiz' => [
            'title' => 'Kuis Jenis Plastik dan Daur Ulang',
            'description' => 'Kenali kode angka plastik dan cara menyiapkannya sebelum didaur ulang.',
            'passing_score' => 70,
            'time_limit_minutes' => 10,
            'questions' => [
                [
                    'question_text' => 'Botol air mineral bening sekali pakai umumnya terbuat dari plastik berkode?',
                    'explanation' => 'Kode 1 (PET / Polyethylene Terephthalate) paling umum dipakai untuk botol minuman bening dan mudah didaur ulang.',
                    'options' => [
                        ['text' => '1 — PET', 'correct' => true],
                        ['text' => '3 — PVC', 'correct' => false],
                        ['text' => '6 — PS', 'correct' => false],
                        ['text' => '7 — Lainnya', 'correct' => false],
                    ],
                ],
                [
                    'question_text' => 'Langkah paling tepat sebelum menyetor botol plastik ke bank sampah adalah?',
                    'explanation' => 'Plastik yang kosong, bersih, kering, dan dipipihkan mencegah bau serta meningkatkan nilai daur ulang.',
                    'options' => [
                        ['text' => 'Membakar sebagian agar lebih kecil', 'correct' => false],
                        ['text' => 'Mengosongkan, membilas, mengeringkan, dan memipihkan', 'correct' => true],
                        ['text' => 'Mengisinya dengan sisa makanan', 'correct' => false],
                        ['text' => 'Mencampurnya dengan baterai bekas', 'correct' => false],
                    ],
                ],
                [
                    'question_text' => 'Jenis plastik berkode 6 (PS) umumnya ditemukan pada benda apa?',
                    'explanation' => 'PS (Polystyrene) umum digunakan untuk styrofoam dan gelas sekali pakai rapuh yang sulit didaur ulang.',
                    'options' => [
                        ['text' => 'Styrofoam', 'correct' => true],
                        ['text' => 'Jerigen air bersih', 'correct' => false],
                        ['text' => 'Botol sampo tebal', 'correct' => false],
                        ['text' => 'Wadah makan tahan panas', 'correct' => false],
                    ],
                ],
            ],
        ],
    ],
    [
        'title' => 'Pengolahan Kertas Bekas',
        'slug' => 'pengolahan-kertas-bekas',
        'category' => 'Kertas',
        'summary' => 'Pelajari cara menjaga serat kertas tetap layak daur ulang serta membedakan kertas bernilai dan residu.',
        'estimated_minutes' => 5,
        'cover_image' => '/assets/img/modules/kertas.svg',
        'content' => <<<'HTML'
<h2>Mengapa Kertas Perlu Didaur Ulang?</h2>
<p>Kertas dibuat dari serat kayu. Mendaur ulang 1 ton kertas dapat menyelamatkan puluhan pohon, menghemat air, dan mengurangi energi dibandingkan membuat kertas dari bahan mentah.</p>
<h3>Kertas yang Layak Didaur Ulang</h3>
<ul>
  <li>Kardus cokelat kering (diratakan sebelum diikat).</li>
  <li>Kertas HVS, buku tulis bekas, koran, dan majalah.</li>
  <li>Karton kemasan kering tanpa lapisan plastik tebal.</li>
</ul>
<h3>Kertas yang Tidak Layak Didaur Ulang</h3>
<ul>
  <li>Tisu bekas, kertas minyak berminyak (seperti kotak pizza basah minyak), dan popok.</li>
  <li>Struk belanja kertas termal dan kertas karbon.</li>
</ul>
<blockquote>Selalu simpan kertas di tempat kering karena serat yang basah, berjamur, atau berminyak tidak dapat diproses ulang oleh pabrik kertas.</blockquote>
HTML,
        'quiz' => [
            'title' => 'Kuis Pengolahan Kertas Bekas',
            'description' => 'Cek kemampuanmu memilah kertas yang layak dan tidak layak daur ulang.',
            'passing_score' => 70,
            'time_limit_minutes' => 10,
            'questions' => [
                [
                    'question_text' => 'Manakah kertas yang masih layak untuk didaur ulang?',
                    'explanation' => 'Kardus kering dan bersih memiliki serat panjang yang sangat bernilai untuk diproses ulang menjadi karton baru.',
                    'options' => [
                        ['text' => 'Kardus cokelat kering dan diratakan', 'correct' => true],
                        ['text' => 'Tisu bekas berminyak', 'correct' => false],
                        ['text' => 'Kertas karbon', 'correct' => false],
                        ['text' => 'Struk kertas termal', 'correct' => false],
                    ],
                ],
                [
                    'question_text' => 'Mengapa kertas yang terkena minyak tidak disarankan masuk ke wadah daur ulang?',
                    'explanation' => 'Minyak menempel pada serat selulosa sehingga menghalangi serat menyatu kembali saat proses bubur kertas (pulping).',
                    'options' => [
                        ['text' => 'Karena minyak mengganggu penyatuan serat saat dibuat bubur kertas', 'correct' => true],
                        ['text' => 'Karena kertas berminyak berubah menjadi kaca', 'correct' => false],
                        ['text' => 'Karena warna tintanya menjadi terlalu terang', 'correct' => false],
                        ['text' => 'Karena kertas berminyak tidak memiliki serat sama sekali', 'correct' => false],
                    ],
                ],
                [
                    'question_text' => 'Apa cara terbaik menyimpan kardus bekas sebelum disetorkan?',
                    'explanation' => 'Melipat atau meratakan kardus serta menyimpannya di tempat kering mencegah jamur dan menghemat tempat.',
                    'options' => [
                        ['text' => 'Merendamnya di air terlebih dahulu', 'correct' => false],
                        ['text' => 'Meratakannya dan menyimpan di tempat kering', 'correct' => true],
                        ['text' => 'Mencampurnya dengan sisa makanan basah', 'correct' => false],
                        ['text' => 'Menaruhnya terbuka di bawah hujan', 'correct' => false],
                    ],
                ],
            ],
        ],
    ],
    [
        'title' => 'Pemanfaatan Sampah Logam',
        'slug' => 'pemanfaatan-sampah-logam',
        'category' => 'Logam',
        'summary' => 'Logam seperti aluminium dan besi dapat didaur ulang berkali-kali tanpa kehilangan kualitas dasarnya.',
        'estimated_minutes' => 5,
        'cover_image' => '/assets/img/modules/logam.svg',
        'content' => <<<'HTML'
<h2>Nilai Tinggi Sampah Logam</h2>
<p>Berbeda dengan sebagian plastik atau kertas yang kualitas seratnya menurun setiap kali didaur ulang, logam seperti aluminium dan baja dapat didaur ulang berulang kali dengan kualitas yang hampir sama.</p>
<h3>Contoh Sampah Logam Sehari-hari</h3>
<ul>
  <li>Kaleng minuman aluminium.</li>
  <li>Kaleng makanan berbahan baja/seng.</li>
  <li>Panci rusak, potongan besi, kawat, dan tutup botol logam.</li>
</ul>
<h3>Tips Aman Mengelola Logam</h3>
<p>Bilas sisa minuman atau makanan di dalam kaleng, pipihkan kaleng aluminium agar ringkas, dan waspadai tepi tajam pada kaleng makanan yang sudah dibuka.</p>
HTML,
        'quiz' => [
            'title' => 'Kuis Pemanfaatan Sampah Logam',
            'description' => 'Pelajari keunggulan daur ulang logam dan penanganan amannya.',
            'passing_score' => 70,
            'time_limit_minutes' => 10,
            'questions' => [
                [
                    'question_text' => 'Keunggulan utama logam aluminium saat didaur ulang adalah?',
                    'explanation' => 'Aluminium dapat didaur ulang berulang kali tanpa kehilangan sifat kualitasnya dan menghemat energi produksi yang sangat besar.',
                    'options' => [
                        ['text' => 'Dapat didaur ulang berulang kali tanpa menurunkan kualitas', 'correct' => true],
                        ['text' => 'Mudah terurai menjadi kompos dalam 3 hari', 'correct' => false],
                        ['text' => 'Bisa dibakar di halaman rumah', 'correct' => false],
                        ['text' => 'Hanya dapat digunakan satu kali saja', 'correct' => false],
                    ],
                ],
                [
                    'question_text' => 'Manakah benda yang termasuk kategori logam?',
                    'explanation' => 'Kaleng minuman terbuat dari aluminium sehingga termasuk logam bernilai daur ulang tinggi.',
                    'options' => [
                        ['text' => 'Kaleng minuman aluminium', 'correct' => true],
                        ['text' => 'Botol air mineral bening', 'correct' => false],
                        ['text' => 'Karton susu kering', 'correct' => false],
                        ['text' => 'Kulit pisang', 'correct' => false],
                    ],
                ],
                [
                    'question_text' => 'Hal penting apa yang perlu diperhatikan saat menangani kaleng makanan terbuka?',
                    'explanation' => 'Tepi kaleng logam sangat tajam dan dapat melukai kulit jika tidak ditangani dengan hati-hati.',
                    'options' => [
                        ['text' => 'Waspadai tepi tajam dan bilas dari sisa makanan', 'correct' => true],
                        ['text' => 'Mencampurnya dengan sampah organik basah', 'correct' => false],
                        ['text' => 'Mengisinya dengan tanah liat', 'correct' => false],
                        ['text' => 'Membuangnya ke saluran air', 'correct' => false],
                    ],
                ],
            ],
        ],
    ],
    [
        'title' => 'Pemilahan dan Daur Ulang Kaca',
        'slug' => 'pemilahan-dan-daur-ulang-kaca',
        'category' => 'Kaca',
        'summary' => 'Kenali sifat kaca yang tidak mudah terurai serta cara memilah dan membungkusnya dengan aman.',
        'estimated_minutes' => 5,
        'cover_image' => '/assets/img/modules/kaca.svg',
        'content' => <<<'HTML'
<h2>Kaca: Tahan Lama dan Dapat Didaur Ulang</h2>
<p>Kaca tidak terurai secara alami di alam, tetapi memiliki keunggulan besar karena dapat dilebur ulang menjadi wadah kaca baru tanpa mengurangi kejernihannya.</p>
<h3>Pemilahan Kaca</h3>
<ul>
  <li>Pisahkan kaca dari sampah organik, plastik, dan kertas.</li>
  <li>Jika memungkinkan, pisahkan berdasarkan warna: bening, hijau, dan cokelat.</li>
  <li>Jangan campurkan kaca kemasan (botol/toples) dengan lampu neon atau cermin yang memiliki lapisan kimia berbeda.</li>
</ul>
<h3>Keselamatan Penanganan</h3>
<p>Gunakan sarung tangan jika menangani pecahan kaca. Bungkus pecahan dengan kertas tebal atau masukkan ke kardus berlabel <em>"Hati-hati Pecahan Kaca"</em> agar tidak melukai petugas kebersihan.</p>
HTML,
        'quiz' => [
            'title' => 'Kuis Pemilahan dan Daur Ulang Kaca',
            'description' => 'Uji pengetahuan tentang pemilahan dan keselamatan sampah kaca.',
            'passing_score' => 70,
            'time_limit_minutes' => 10,
            'questions' => [
                [
                    'question_text' => 'Bagaimana cara aman membuang pecahan kaca?',
                    'explanation' => 'Membungkus pecahan kaca dalam kardus tebal dan memberi label peringatan mencegah luka pada petugas pengelola sampah.',
                    'options' => [
                        ['text' => 'Dibungkus kertas/kardus tebal dan diberi label peringatan', 'correct' => true],
                        ['text' => 'Dimasukkan langsung ke kantong tipis bersama sisa makanan', 'correct' => false],
                        ['text' => 'Ditinggalkan di pinggir selokan', 'correct' => false],
                        ['text' => 'Dicampur langsung ke bak kompos', 'correct' => false],
                    ],
                ],
                [
                    'question_text' => 'Mengapa lampu neon tidak boleh dicampur dengan botol kaca biasa?',
                    'explanation' => 'Lampu neon mengandung zat berbahaya (merkuri) sehingga masuk kategori sampah B3, bukan kaca kemasan biasa.',
                    'options' => [
                        ['text' => 'Karena mengandung zat berbahaya dan termasuk B3', 'correct' => true],
                        ['text' => 'Karena warnanya terlalu putih', 'correct' => false],
                        ['text' => 'Karena lampu neon terbuat dari kertas', 'correct' => false],
                        ['text' => 'Karena botol kaca tidak bisa didaur ulang', 'correct' => false],
                    ],
                ],
                [
                    'question_text' => 'Bagaimana kualitas kaca setelah dilebur ulang menjadi botol baru?',
                    'explanation' => 'Kaca dapat didaur ulang tanpa batas tanpa menurunkan kekuatan atau kualitas dasarnya.',
                    'options' => [
                        ['text' => 'Kualitasnya tetap terjaga dan bisa didaur ulang berulang kali', 'correct' => true],
                        ['text' => 'Berubah menjadi bubuk organik', 'correct' => false],
                        ['text' => 'Hanya bertahan 2 hari', 'correct' => false],
                        ['text' => 'Tidak pernah bisa dilebur lagi', 'correct' => false],
                    ],
                ],
            ],
        ],
    ],
    [
        'title' => 'Pengenalan Sampah Berbahaya (B3)',
        'slug' => 'pengenalan-sampah-berbahaya-b3',
        'category' => 'B3',
        'summary' => 'Kenali bahan berbahaya dan beracun di rumah/sekolah serta cara menyimpannya sebelum diserahkan ke fasilitas khusus.',
        'estimated_minutes' => 6,
        'cover_image' => '/assets/img/modules/b3.svg',
        'content' => <<<'HTML'
<h2>Apa Itu Sampah B3?</h2>
<p><strong>B3</strong> adalah singkatan dari <em>Bahan Berbahaya dan Beracun</em>. Sampah ini mengandung zat kimia yang berpotensi merusak kesehatan manusia, mencemari air tanah, atau menyebabkan kebakaran jika tidak dikelola dengan benar.</p>
<h3>Contoh Sampah B3 Rumah Tangga &amp; Sekolah</h3>
<ul>
  <li>Baterai bekas dan aki kecil.</li>
  <li>Lampu neon dan lampu hemat energi (mengandung merkuri).</li>
  <li>Obat-obatan kedaluwarsa.</li>
  <li>Kaleng aerosol, cat, pelarut, dan pembersih kimia keras.</li>
  <li>Limbah elektronik (kabel rusak, charger, papan sirkuit).</li>
</ul>
<h3>Aturan Wajib Penanganan B3</h3>
<ol>
  <li><strong>Jangan pernah</strong> membuang B3 ke tempat sampah biasa, sungai, atau tanah.</li>
  <li><strong>Jangan</strong> membakar atau membongkar baterai maupun lampu bekas.</li>
  <li>Simpan terpisah dalam wadah kering, tertutup, diberi label, dan jauh dari jangkauan anak-anak.</li>
  <li>Serahkan ke drop box B3 atau fasilitas pengolahan resmi setempat.</li>
</ol>
HTML,
        'quiz' => [
            'title' => 'Kuis Pengenalan Sampah B3',
            'description' => 'Pastikan kamu mengenali jenis limbah B3 dan langkah penanganannya yang aman.',
            'passing_score' => 70,
            'time_limit_minutes' => 10,
            'questions' => [
                [
                    'question_text' => 'Manakah kelompok benda yang seluruhnya termasuk sampah B3?',
                    'explanation' => 'Baterai bekas, lampu neon, dan obat kedaluwarsa mengandung logam berat atau zat kimia aktif yang memerlukan penanganan khusus.',
                    'options' => [
                        ['text' => 'Baterai bekas, lampu neon, dan obat kedaluwarsa', 'correct' => true],
                        ['text' => 'Daun kering, kulit jeruk, dan ampas teh', 'correct' => false],
                        ['text' => 'Koran lama, kardus, dan buku tulis', 'correct' => false],
                        ['text' => 'Botol air mineral bersih dan tutup botol', 'correct' => false],
                    ],
                ],
                [
                    'question_text' => 'Mengapa baterai bekas tidak boleh dibuang sembarangan ke tanah atau tempat sampah biasa?',
                    'explanation' => 'Zat kimia dan logam berat di dalam baterai dapat bocor dan mencemari tanah serta sumber air bersih.',
                    'options' => [
                        ['text' => 'Zat kimia dan logam beratnya bisa mencemari tanah serta air', 'correct' => true],
                        ['text' => 'Membuat daun di sekitarnya tumbuh terlalu cepat', 'correct' => false],
                        ['text' => 'Karena baterai hanya terbuat dari pasir laut', 'correct' => false],
                        ['text' => 'Agar lebih cepat menjadi kompos', 'correct' => false],
                    ],
                ],
                [
                    'question_text' => 'Tindakan paling aman untuk sampah B3 rumah tangga adalah?',
                    'explanation' => 'Sampah B3 harus disimpan terpisah dalam wadah tertutup berlabel lalu diserahkan ke titik pengumpulan B3 resmi.',
                    'options' => [
                        ['text' => 'Menyimpan terpisah berlabel lalu menyerahkan ke titik kumpul B3', 'correct' => true],
                        ['text' => 'Membakarnya di halaman belakang', 'correct' => false],
                        ['text' => 'Menguburnya di dekat sumur', 'correct' => false],
                        ['text' => 'Membongkar isinya dengan tangan kosong', 'correct' => false],
                    ],
                ],
            ],
        ],
    ],
    [
        'title' => 'Prinsip 3R: Reduce, Reuse, Recycle',
        'slug' => 'prinsip-3r-reduce-reuse-recycle',
        'category' => '3R',
        'summary' => 'Pelajari hierarki 3R sebagai kebiasaan harian paling efektif untuk menekan timbulan sampah sejak awal.',
        'estimated_minutes' => 5,
        'cover_image' => '/assets/img/modules/3r.svg',
        'content' => <<<'HTML'
<h2>Mengapa Urutan 3R Itu Penting?</h2>
<p><strong>3R</strong> adalah tiga langkah berurutan dalam mengelola sampah. Daur ulang bukanlah langkah pertama — mengurangi sampah sejak sumber selalu lebih hemat energi dan berdampak lebih besar.</p>
<ol>
  <li><strong>Reduce (Kurangi)</strong>: cegah timbulan sampah sejak awal. Contoh: membawa botol minum sendiri, memilih kemasan isi ulang, dan menolak kantong plastik sekali pakai.</li>
  <li><strong>Reuse (Gunakan Kembali)</strong>: manfaatkan benda yang masih layak pakai berulang kali. Contoh: memakai toples kaca untuk menyimpan bumbu atau menggunakan sisi belakang kertas bekas untuk catatan.</li>
  <li><strong>Recycle (Daur Ulang)</strong>: olah sampah terpilah menjadi bahan baku baru melalui bank sampah atau pusat daur ulang.</li>
</ol>
<blockquote>Semakin banyak kita menerapkan <em>Reduce</em> dan <em>Reuse</em>, semakin sedikit sampah yang harus diproses dengan <em>Recycle</em> maupun dibuang ke TPA.</blockquote>
HTML,
        'quiz' => [
            'title' => 'Kuis Prinsip 3R',
            'description' => 'Uji pemahamanmu mengenai penerapan Reduce, Reuse, dan Recycle.',
            'passing_score' => 70,
            'time_limit_minutes' => 10,
            'questions' => [
                [
                    'question_text' => 'Membawa botol minum isi ulang sendiri ke sekolah termasuk contoh prinsip?',
                    'explanation' => 'Menggunakan botol isi ulang mencegah produksi sampah botol sekali pakai sejak awal, sehingga termasuk Reduce.',
                    'options' => [
                        ['text' => 'Reduce (Mengurangi)', 'correct' => true],
                        ['text' => 'Recycle (Mendaur ulang)', 'correct' => false],
                        ['text' => 'Residu (Pembuangan akhir)', 'correct' => false],
                        ['text' => 'B3 (Bahan berbahaya)', 'correct' => false],
                    ],
                ],
                [
                    'question_text' => 'Memakai kembali toples kaca bekas selai sebagai wadah bumbu dapur merupakan penerapan?',
                    'explanation' => 'Menggunakan benda bekas secara langsung untuk fungsi baru atau sama tanpa melebur ulang disebut Reuse.',
                    'options' => [
                        ['text' => 'Reuse (Menggunakan kembali)', 'correct' => true],
                        ['text' => 'Recycle (Mendaur ulang pabrik)', 'correct' => false],
                        ['text' => 'Pembakaran sampah', 'correct' => false],
                        ['text' => 'Penimbunan tanah', 'correct' => false],
                    ],
                ],
                [
                    'question_text' => 'Urutan prioritas 3R yang paling efektif dari yang pertama adalah?',
                    'explanation' => 'Prioritas utama adalah mencegah sampah (Reduce), lalu memakainya ulang (Reuse), dan terakhir mendaur ulang (Recycle).',
                    'options' => [
                        ['text' => 'Reduce → Reuse → Recycle', 'correct' => true],
                        ['text' => 'Recycle → Reuse → Reduce', 'correct' => false],
                        ['text' => 'Reuse → Recycle → Reduce', 'correct' => false],
                        ['text' => 'Ketiganya hanya bisa dilakukan oleh pabrik', 'correct' => false],
                    ],
                ],
            ],
        ],
    ],
];
