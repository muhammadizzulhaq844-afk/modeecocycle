# ECOCYCLE — IMPLEMENTATION PLAN

Versi: 1.1 — 23 Desember 2026 (selaras dengan blueprint v1.2)
Deadline: 30 Desember 2026
Prinsip: selesaikan satu tahap, uji, laporkan, tunggu persetujuan, lanjut.

## 1. Kalender dan prioritas

Hari ini 23 Desember 2026. Hari ini hanya analisis dan dokumen (tahap 0). Implementasi 24–30 Desember (7 hari).

| Tanggal | Tahap | Prioritas | Hasil yang bisa dilihat |
|---|---|---|---|
| 23 Des | Tahap 0: Analisis & dokumen | Wajib | `GEMINI.md`, blueprint, rencana ini |
| 23 Des | Tahap 1: Fondasi, database, auth | Wajib | Landing, daftar, login, logout, RBAC, schema.sql + installer berjalan (selesai 23 Des) |
| 25 Des | Tahap 2: Pengguna, profil, reset kata sandi, kategori sampah | Wajib | Kode selesai 25 Des; menunggu uji runtime PHP/MySQL |
| 26 Des | Tahap 3: Materi, quiz, progres | Wajib | Kode selesai 25 Des; menunggu uji runtime PHP/MySQL |
| 27 Des | Tahap 4: Bank sampah digital | Wajib | Setor sampah, verifikasi admin, poin masuk |
| 28 Des | Tahap 5: Dashboard, analitik, guru | Wajib | Dashboard tiap role, analitik nyata, monitoring guru |
| 29 Des | Tahap 6: Keamanan, UI, data demo, dokumentasi | Wajib | Checklist keamanan, tampilan rapi, akun demo siap |
| 30 Des | Tahap 7: Uji akhir & rilis | Wajib | Aplikasi ter-deploy, backup, materi lomba siap |

Aturan cutoff: fitur wajib tahap 1–5 harus selesai 28 Des malam. Jika meleset, potong cakupan tahap 5 (audit log UI boleh ditunda), bukan tahap 4.

## 2. Legenda

- **File**: file yang dibuat atau diubah pada tahap itu.
- **Cara kerja**: ringkasan alur.
- **Cara uji**: langkah nyata untuk memverifikasi.
- **Sukses**: kriteria lulus.

## 3. Tahap 0 — Analisis dan dokumen (23 Des)

- **Apa yang dibuat**: pemeriksaan workspace, arsitektur, struktur folder, ERD, daftar tabel, halaman, route, rencana implementasi, risiko.
- **File**: `GEMINI.md`, `docs/PROJECT_BLUEPRINT.md`, `docs/IMPLEMENTATION_PLAN.md`.
- **Cara kerja**: dokumen menjadi acuan implementasi. Tidak ada kode aplikasi.
- **Cara uji**: periksa ketiga file ada dan bisa dibaca; cocokkan nama tabel/route di blueprint dengan rencana tiap tahap.
- **Sukses**: ketiga dokumen lengkap; pemilik proyek menyetujui keputusan di blueprint bagian 10.
- **Status**: selesai, menunggu persetujuan.

## 4. Tahap 1 — Fondasi, database, autentikasi (24 Des) — SELESAI 23 Des 2026

**Apa yang dibuat**
- Bootstrap aplikasi, autoloader, config, `.env.example`, `.gitignore`, front controller, router.
- Core: `Database`, `Request`, `Response`, `View`, `Session`, `Auth`, `Env`, `Config`, `Router`, `HttpException`.
- Helpers: `functions.php`, `Validator`, `Csrf` (`Upload`, `HtmlSanitizer` menyusul Tahap 3–4).
- Middleware: `CsrfMiddleware`, `AuthMiddleware`, `GuestMiddleware`, `RoleMiddleware`, `SchoolMiddleware`.
- Database: `database/schema.sql` (6 tabel Tahap 1: roles, schools, classes, users, login_attempts, audit_logs), `database/seed.sql` (4 role), `database/seed_demo.sql` (opsional: 2 sekolah demo, 4 kelas demo, 6 akun demo `is_demo = 1`; hanya dengan `--demo`), `scripts/install.php` (buat DB, jalankan schema + seed, buat admin dari `.env`; `--demo` memuat data demo, ditolak saat `APP_ENV=production`).
- Layout Bootstrap lokal (guest dan app), halaman error 403/404/405/500, landing, login, register, logout, dashboard pengalihan, dashboard admin, dashboard guru, data sekolah guru, dashboard siswa/masyarakat.
- Uji: `tests/run.php`, `tests/TestCase.php`, `tests/Unit/ValidatorTest.php`, `tests/Unit/CsrfTest.php`, `tests/Unit/PasswordTest.php`, `tests/Integration/SchemaTest.php`, `tests/Integration/AuthFlowTest.php`.

**File**
`bootstrap.php`, `.env.example`, `.gitignore`, `README.md`, `public/index.php`, `public/.htaccess`, `public/uploads/.htaccess`, `public/assets/css/app.css`, `public/assets/js/app.js`, `public/assets/vendor/bootstrap/*`, `config/app.php`, `config/database.php`, `config/security.php`, `routes/web.php`, `app/Core/*` (10 file), `app/Middleware/*` (6 file), `app/Helpers/functions.php`, `Validator.php`, `Csrf.php`, `app/Controllers/HomeController.php`, `AuthController.php`, `DashboardController.php`, `ErrorController.php`, `Admin/DashboardController.php`, `Guru/DashboardController.php`, `Guru/SchoolController.php`, `Learner/DashboardController.php`, `app/Services/AuthService.php`, `AuditService.php`, `app/Models/Role.php`, `User.php`, `School.php`, `SchoolClass.php`, `LoginAttempt.php`, `AuditLog.php`, `app/Views/layouts/*`, `partials/*`, `home/index.php`, `auth/login.php`, `auth/register.php`, `errors/*`, `admin/dashboard.php`, `guru/dashboard.php`, `guru/school.php`, `learner/dashboard.php`, `database/schema.sql`, `database/seed.sql`, `database/seed_demo.sql`, `scripts/install.php`, 5 file uji di atas.

**Cara kerja**
- `bootstrap.php` memuat autoloader, `.env`, config, timezone, error handler, dan memulai session dengan cookie aman. Jika PHP built-in server dan file statis ada di `public/`, front controller mengembalikan `false` agar file dilayani langsung.
- Router mencocokkan method + path (atau `?r=`), menjalankan middleware berurutan (`auth`, `role`, `guest`, `csrf`, `school`), lalu memanggil controller.
- Login: validasi server → cek rate limit `login_attempts` → `password_verify` → cek `is_active` → `session_regenerate_id(true)` → rotasi token CSRF → simpan `user_id` → catat `last_login_at` dan audit. Gagal dicatat di `login_attempts` dengan pesan generik.
- Register: role dikunci `masyarakat` di server, email dinormalisasi lowercase, cek unik, `password_hash`, simpan, arahkan ke login.
- Auth middleware memuat ulang user dari database setiap request, cek `is_active`, cek idle timeout (default 60 menit). Akun nonaktif langsung kehilangan sesi.
- CSRF: token 32 byte acak per session; `csrf_field()` di view; middleware POST menolak jika token tidak cocok.
- Skema: `scripts/install.php` membuat database, menjalankan `schema.sql` lalu `seed.sql` (aman diulang), lalu membuat admin dari `.env`. Data demo hanya dimuat dengan `--demo`. Profil dan reset kata sandi belum ada (Tahap 2).

**Cara uji**
1. `php -l` semua file PHP.
2. Salin `.env.example` → isi `.env`, jalankan `php scripts/install.php`.
3. Jalankan `php -S 127.0.0.1:8000 -t public public/index.php`.
4. Buka `/`, `/login`, `/register`, `/halaman-tidak-ada`, `/index.php?r=/login`.
5. Daftar akun baru → login → dashboard menampilkan role Masyarakat → logout.
6. Login salah 6 kali → percobaan ke-6 diblokir sementara.
7. Login `siswa1@demo.ecocycle.test` → buka `/admin/dashboard` → 403.
8. Login `guru1@demo.ecocycle.test` → `/guru/schools/2` → 403, `/guru/schools/1` → 200.
9. Kirim form lewat curl tanpa `_token` → 403.
10. `php tests/run.php` → 84 assertion lulus.

**Sukses**
- 6 tabel Tahap 1 terbentuk dengan FK dan index sesuai blueprint; data `roles` berisi 4 role; akun admin ada dengan `password_hash` bukan teks biasa.
- Register dan login berjalan; password salah dan email tidak terdaftar memberi pesan sama.
- Akses lintas role ditolak 403; guru tidak bisa membuka data sekolah lain; POST tanpa token ditolak; route salah 404; method salah 405.
- Sesi aman: cookie `httponly`, `SameSite=Lax`, ID session berubah setelah login, idle timeout mengakhiri sesi, akun nonaktif kehilangan sesi.
- `php tests/run.php` lulus untuk 5 file uji Tahap 1.

**Status**: selesai 23 Desember 2026 (lihat bagian 15).

## 5. Tahap 2 — Pengguna, profil, reset kata sandi, kategori sampah (25 Des)

**Apa yang dibuat**
- Manajemen pengguna admin: daftar + filter role/status + cari, tambah, edit (termasuk role, sekolah, kelas), toggle aktif.
- Reset kata sandi oleh admin dari halaman edit pengguna: kata sandi sementara baru, naikkan `users.session_version` sehingga semua sesi lama pengguna tidak berlaku, audit log.
- Profil pengguna: ubah nama/telepon dan ganti kata sandi (wajib kata sandi lama; menaikkan `session_version` dan memperbarui sesi sendiri).
- Manajemen kategori sampah: daftar, tambah, edit, toggle aktif.
- Tambahan skema: kolom `users.session_version INT UNSIGNED NOT NULL DEFAULT 0` (ALTER idempoten + update `schema.sql`, tanpa tabel baru).
- Layout sidebar per role, komponen tabel, form, pagination, flash.

**File**
`database/schema.sql` (kolom `session_version`), `scripts/install.php` (ALTER idempoten untuk instalasi lama), `app/Controllers/Admin/UserController.php`, `WasteCategoryController.php`, `ProfileController.php`, `app/Services/AuthService.php` (ganti/reset kata sandi), `app/Services/AuditService.php` (tambah aksi), `app/Core/Auth.php` (cek `session_version`), `app/Models/User.php`, `WasteCategory.php`, `app/Helpers/Validator.php` (aturan tambahan bila perlu), `app/Views/admin/users/index.php`, `form.php`, `app/Views/admin/waste-categories/index.php`, `form.php`, `app/Views/profile/edit.php`, `app/Views/partials/pagination.php`, `routes/web.php` (tambah route), `tests/Integration/UserManagementTest.php`, `tests/Integration/PasswordResetTest.php`, `tests/Integration/SchemaTest.php` (tambah cek kolom `session_version`).

**Cara kerja**
- Semua aksi admin lewat middleware `auth` + `role:admin` + CSRF. `AuditService` mencatat pembuatan user, perubahan role, toggle status, reset kata sandi, perubahan kategori.
- Admin tidak boleh menonaktifkan atau menurunkan role akunnya sendiri (dicek di server).
- Email unik dicek di server (normalisasi lowercase). Kata sandi awal wajib diisi admin, minimal 8 karakter dengan huruf dan angka.
- Sekolah dan kelas dipilih dari data yang ada; `class_id` wajib milik `school_id` yang sama. Guru/siswa boleh punya sekolah; siswa boleh punya kelas; masyarakat tidak terikat sekolah.
- Reset kata sandi admin (`POST /admin/users/{id}/reset-password`): validasi kata sandi sementara (min. 8, huruf + angka), `password_hash`, `session_version = session_version + 1`, audit `user.password_reset`. Ditolak untuk akun admin sendiri (pakai profil).
- Profil: `POST /profile` mengubah nama/telepon; `POST /profile/password` wajib kata sandi lama yang benar, kata sandi baru min. 8 huruf+angka dan konfirmasi; setelah berhasil, `session_version` naik dan sesi saat ini diperbarui agar pengguna tidak langsung keluar.
- `Auth::user()` mencocokkan `users.session_version` dengan versi di session; jika berbeda, sesi dianggap tidak login.
- Kategori: `slug` dibuat otomatis dari nama, dicek unik. Kategori nonaktif tetap tampil di riwayat lama, tidak bisa dipilih pada setoran baru.

**Cara uji**
1. Jalankan `php scripts/install.php`, lalu `php tests/run.php` (termasuk `UserManagementTest`, `PasswordResetTest`).
2. Login admin → `/admin/users` → buat akun guru dan siswa (pilih sekolah/kelas); coba kirim kelas dari sekolah lain → ditolak.
3. Edit akun siswa → ganti role, simpan, cek di database.
4. Nonaktifkan akun; coba login akun itu di jendela lain → harus gagal.
5. Coba nonaktifkan akun admin sendiri → ditolak dengan pesan.
6. Reset kata sandi siswa dari halaman edit → login dengan kata sandi baru berhasil; sesi siswa yang lama (jendela lain) langsung teralih ke login.
7. Login sebagai pengguna → `/profile` → ubah nama; ganti kata sandi dengan kata sandi lama salah → ditolak; dengan benar → berhasil dan sesi lama lain berakhir.
8. `/admin/waste-categories` → tambah, edit poin, nonaktifkan. Cek data di database dan audit log.
9. Login sebagai masyarakat → akses `/admin/users` → 403; akses `/profile` → 200.

**Sukses**
- CRUD berjalan, data tersimpan benar, audit log mencatat setiap aksi admin.
- Akun nonaktif langsung kehilangan akses. Admin tidak bisa mengunci dirinya sendiri.
- Validasi server menolak email ganda, email tidak valid, kata sandi lemah, poin negatif, kelas yang bukan milik sekolah.
- Reset kata sandi admin dan ganti kata sandi profil membatalkan semua sesi lama pengguna; kata sandi disimpan sebagai hash.
- Profil pengguna berfungsi untuk semua role; tidak ada perubahan poin dari aksi Tahap 2.

**Status**: selesai dan diuji runtime 25 Desember 2026 (PHP 8.3.38 + MariaDB 10.11): `php -l` bersih, `php scripts/install.php --demo` sukses, tes integrasi lulus, uji HTTP lulus (lihat bagian 18).

## 6. Tahap 3 — Materi, quiz, dan progres belajar (26 Des)

**Apa yang dibuat**
- Admin: CRUD materi (draft/terbit, sanitasi HTML, slug unik, urutan), CRUD quiz, kelola soal + opsi (pilihan tunggal, 2–4 opsi, tepat 1 benar).
- Pembelajar: daftar & detail materi, tandai selesai (modul tanpa quiz), mulai quiz, kerjakan quiz, hasil, halaman progres.
- Layanan: `ProgressService`, `QuizService`, `PointService` (hadiah quiz), `HtmlSanitizer`.

**File**
`app/Controllers/Admin/ModuleController.php`, `Admin/QuizController.php`, `MaterialController.php`, `QuizController.php`, `AttemptController.php`, `ProgressController.php`, `app/Services/QuizService.php`, `ProgressService.php`, `PointService.php`, `app/Models/LearningModule.php`, `Quiz.php`, `Question.php`, `Option.php`, `QuizAttempt.php`, `QuizAttemptAnswer.php`, `LearningProgress.php`, `EcoPointTransaction.php`, `app/Views/admin/modules/*`, `admin/quizzes/*`, `learner/materials/*`, `learner/quizzes/show.php`, `learner/attempts/*`, `learner/progress/index.php`, `public/assets/js/quiz-admin.js`, `app/Helpers/HtmlSanitizer.php`, `routes/web.php`, `tests/Unit/HtmlSanitizerTest.php`, `tests/Unit/QuizScoringTest.php`, `tests/Integration/LearningQuizTest.php`.

**Cara kerja**
- Materi disimpan setelah `HtmlSanitizer` menyaring HTML dengan whitelist tag dan atribut. `e()` dipakai untuk semua output lain.
- Modul tanpa quiz: tombol "Tandai selesai" mengubah `learning_progress` menjadi `completed`.
- Mulai quiz: buat `quiz_attempts` (`in_progress`, snapshot `total_questions`). Jika masih ada attempt `in_progress` untuk quiz yang sama, lanjutkan attempt itu (jika belum lewat batas waktu); jika lewat batas waktu, tutup dengan skor 0.
- Halaman pengerjaan hanya memuat teks soal dan opsi tanpa `is_correct`. Timer (jika ada) hanya tampilan; batas waktu dicek di server saat submit.
- Submit: transaksi → lock attempt (`FOR UPDATE`, status `in_progress`, milik user) → validasi jumlah jawaban → hitung benar/skor = `round(benar / total × 100, 2)` → `passed = skor >= passing_score` → simpan jawaban (unique per soal) → update attempt.
- Jika lulus dan belum ada attempt lulus sebelumnya untuk quiz itu: panggil `PointService::awardQuizReward` di transaksi yang sama (buku besar + saldo). Jika sudah pernah lulus, poin 0. Lulus quiz juga menandai materi terkait `completed`.
- Poin quiz hanya untuk role `siswa` dan `masyarakat`. Admin dan guru boleh mencoba quiz sebagai pratinjau: attempt dicatat dan skor tampil, tetapi `PointService::awardQuizReward` menolak (poin 0), `learning_progress` tidak dibuat, dan attempt mereka tidak dihitung dalam analitik quiz.
- Publikasi quiz ditolak jika belum ada soal valid. Hapus soal ditolak jika sudah dipakai attempt (`quiz_attempt_answers`).

**Cara uji**
1. Admin buat materi draft → login siswa → materi tidak muncul di `/materials`.
2. Admin terbitkan → siswa buka detail → cek `learning_progress` menjadi `in_progress` → tanpa quiz klik "Tandai selesai" → `completed`, persen progres naik.
3. Admin buat quiz 3 soal; coba terbitkan sebelum ada soal → ditolak.
4. Siswa buka `/quizzes/{id}` → mulai → lihat sumber HTML halaman attempt: tidak ada `is_correct`, tidak ada kunci.
5. Submit jawaban benar semua → skor 100, lulus, poin bertambah `reward_points` sekali. Ulangi quiz dan lulus lagi → poin tidak bertambah.
6. Submit jawaban salah semua lewat curl langsung → skor 0, tidak lulus.
7. Dua tab submit attempt yang sama → satu diproses, satu ditolak.
8. User lain buka `/attempts/{id}` milik orang lain → 403.
9. Login admin atau guru → kerjakan quiz dan lulus → saldo poin tidak bertambah, tidak ada baris `learning_progress`, dan poin siswa tidak terpengaruh.

**Sukses**
- Materi draft tidak bocor ke pembelajar; publikasi quiz tanpa soal ditolak.
- Skor dan status lulus benar untuk semua kombinasi jawaban.
- Kunci jawaban tidak bisa dilihat sebelum submit; penilaian hanya di server.
- Hadiah poin hanya sekali untuk kelulusan pertama; saldo dan buku besar konsisten; hanya untuk siswa/masyarakat.
- Attempt admin/guru tidak memberi poin, tidak membuat progres, dan tidak dihitung di analitik quiz.
- Progres belajar tampil sesuai data.

**Status**: selesai dan diuji runtime 25 Desember 2026 (PHP 8.3.38 + MariaDB 10.11), termasuk uji HTTP halaman materi/kuis/progres dan pratinjau admin/guru (lihat bagian 18). Kebijakan pemilik proyek diterapkan: **membaca materi dan mengerjakan/lulus kuis tidak memberikan poin Eco** (`reward_points = 0`).

## 7. Tahap 4 — Bank sampah digital (27 Des)

> Catatan 25 Des 2026: rencana pada bagian ini digantikan revisi Tahap 4 (Smart Waste Management & Digital Waste Bank) yang tercatat di bagian 19. Tabel `waste_deposits` tidak lagi dipakai; pengajuan kini multi-item melalui `waste_banks`, `waste_bank_categories`, `waste_submissions`, `waste_submission_items`.

**Apa yang dibuat**
- Pembelajar: form setoran (kategori aktif, jumlah, satuan otomatis, catatan, foto opsional), daftar setoran + filter status, detail setoran, estimasi poin transparan ("estimasi, dihitung ulang saat verifikasi").
- Admin: daftar setoran + filter status, detail dengan foto, tombol Setujui / Tolak dengan alasan.
- Halaman `/waste-bank`: saldo, riwayat poin, ringkasan setoran.
- `Upload`, `DepositService`, `PointService` lengkap.

**File**
`app/Controllers/DepositController.php`, `WalletController.php`, `Admin/DepositController.php`, `app/Services/DepositService.php`, `PointService.php` (tambah `awardDepositReward` dengan cek role), `app/Helpers/Upload.php`, `app/Models/WasteDeposit.php`, `EcoPointTransaction.php` (tambah method), `app/Views/learner/deposits/index.php`, `create.php`, `show.php`, `learner/wallet/index.php`, `admin/deposits/index.php`, `show.php`, `routes/web.php`, `tests/Unit/PointFormulaTest.php`, `tests/Integration/DepositFlowTest.php`.

**Cara kerja**
- Simpan setoran: validasi server (kategori ada dan aktif, jumlah angka > 0 dan <= 1000, catatan <= 255, foto opsional) → ambil kategori → simpan snapshot `unit` dan `points_per_unit` → unggah foto (validasi `finfo` MIME jpg/png/webp, maks 2 MB, nama acak 32 hex, folder `public/uploads/deposits/`) → simpan `waste_deposits` status `pending`.
- Setujui (transaksi):
  1. `BEGIN`. Ambil setoran `FOR UPDATE`; tolak jika tidak ada atau status bukan `pending`.
  2. Hitung `poin = (int) round(quantity × points_per_unit)`.
  3. Ambil user `FOR UPDATE`. `balance_after = saldo + poin`.
  4. Insert `eco_point_transactions` (`deposit_reward`, referensi `waste_deposit`/id). Unique index mencegah poin ganda.
  5. Update `users.eco_points_balance = balance_after`.
  6. Update setoran: `approved`, `verified_by`, `verified_at`, `points_awarded`.
  7. Audit log, `COMMIT`. Error → `ROLLBACK`, pesan ke pengguna.
- Tolak (transaksi): hanya dari `pending`, alasan wajib 5–255 karakter, isi `rejected`, `rejection_reason`, `verified_by`, `verified_at`, tanpa poin.
- Hapus file foto jika setoran ditolak? Tidak otomatis; foto tetap sebagai bukti. File yatim dibersihkan manual oleh admin lewat panduan di `GEMINI.md`.

**Cara uji**
1. Siswa setor kategori dengan tarif tertentu, misal 2 kg × 5 poin → status `pending`, poin belum masuk.
2. Admin buka detail → Setujui → saldo siswa +10 dan ada satu baris buku besar; halaman `/waste-bank` cocok.
3. Admin teka Setujui lagi pada setoran yang sama → ditolak "Setoran sudah diverifikasi".
4. Setoran lain ditolak tanpa alasan → ditolak; dengan alasan → status `rejected`, alasan tampil di sisi siswa.
5. Setor dengan jumlah 0, negatif, teks, atau kategori nonaktif → ditolak validasi.
6. Unggah file `.php` yang diganti nama `.jpg` → ditolak. Unggah file 3 MB → ditolak.
7. User lain buka `/deposits/{id}` milik orang lain → 403.
8. `php tests/run.php` (termasuk `PointFormulaTest` dan `DepositFlowTest`): setor → setujui → saldo == jumlah poin; setujui ulang → exception; rollback saat error tidak mengubah saldo; `awardDepositReward` untuk role admin/guru ditolak.

**Sukses**
- Poin sama dengan `round(quantity × points_per_unit)` snapshot; saldo = jumlah buku besar.
- Verifikasi ganda dan race tidak menggandakan poin.
- Semua setoran hanya bisa dilihat pemiliknya atau admin.
- Upload berbahaya ditolak; foto tampil di halaman admin.
- Hanya siswa/masyarakat yang dapat menyetor dan menerima `deposit_reward`; admin/guru ditolak di middleware role dan di `PointService`.

**Status**: selesai dan diuji runtime 25 Desember 2026: `PointFormulaTest`, `DepositFlowTest`, uji HTTP 61 pemeriksaan (setor dengan foto, tolak file PHP palsu, approve/tolak, verifikasi ganda, IDOR, CSRF) lulus (lihat bagian 18).

## 8. Tahap 5 — Dashboard, analitik, dan monitoring guru (28 Des)

**Apa yang dibuat**
- `AnalyticsService`: semua angka dari query nyata, filter rentang tanggal, parameter `include_demo` (default 0).
- Dashboard admin, guru, dan pembelajar yang berisi data nyata.
- Halaman analitik admin dengan grafik (Chart.js lokal atau grafik CSS sederhana; pilih Chart.js lokal jika waktu cukup, jika tidak tabel + bar CSS).
- Halaman guru: daftar siswa (progres, rata-rata skor quiz, saldo poin), detail siswa, daftar setoran siswa.
- Halaman audit log admin.

**File**
`app/Services/AnalyticsService.php`, `app/Controllers/Admin/DashboardController.php`, `AnalyticsController.php`, `AuditLogController.php`, `Guru/DashboardController.php`, `Guru/StudentController.php`, `app/Models/User.php` (query progres), `LearningProgress.php`, `WasteDeposit.php`, `QuizAttempt.php` (tambah method agregasi), `app/Views/admin/dashboard.php`, `analytics/index.php`, `audit/index.php`, `guru/dashboard.php`, `guru/students/index.php`, `show.php`, `learner/dashboard.php` (diperbarui dengan data nyata), `public/assets/js/analytics.js` (jika Chart.js), `routes/web.php`, `tests/Integration/AnalyticsTest.php`.

**Cara kerja**
- Analitik admin:
  - Total sampah terverifikasi per kategori (SUM `quantity` untuk `approved`, dikelompokkan per kategori, sesuai satuan masing-masing; tidak menjumlahkan kg dengan item).
  - Tren bulanan (jumlah setoran disetujui dan total poin per bulan, 6–12 bulan).
  - Kontributor teratas (total poin dari setoran `approved`).
  - Penyelesaian materi: jumlah `completed` / jumlah pengguna aktif (siswa/masyarakat) × 100.
  - Rata-rata skor quiz dan tingkat kelulusan: hanya attempt milik role siswa dan masyarakat (attempt pratinjau admin/guru tidak dihitung).
  - Semua query menyaring `is_demo = 0` kecuali opsi dicentang; jika dicentang, tampilkan banner "Termasuk data demo".
- Dashboard pembelajar: progres belajar, quiz terakhir, saldo poin, setoran pending.
- Dashboard guru: agregat siswa aktif saja; detail siswa menampilkan data baca saja, tanpa tombol aksi.
- Rentang tanggal divalidasi format `Y-m-d`; jika tidak valid, pakai default 30 hari terakhir.

**Cara uji**
1. Masukkan data nyata (beberapa setoran disetujui, quiz dikerjakan). Bandingkan setiap angka di dashboard dan analitik dengan query SQL manual. Jalankan `php tests/run.php` (termasuk `AnalyticsTest`).
2. Uji filter tanggal dan opsi "termasuk data demo".
3. Jalankan `php scripts/install.php --demo` (flag sudah ada sejak review Tahap 1) → tanpa centang, angka tidak berubah; dengan centang, muncul banner dan angka bertambah.
4. Login guru → daftar siswa, detail siswa, setoran siswa; pastikan tidak ada form/tombol ubah; akses `POST` admin dari akun guru → 403.
5. Login pembelajar → dashboard menampilkan data sendiri saja.

**Sukses**
- Semua angka cocok dengan database; tidak ada angka statis di view.
- Data demo tidak memengaruhi statistik default.
- Guru tidak bisa mengubah data (ditolak di server, bukan hanya UI).
- Guru hanya melihat siswa dan setoran dari sekolahnya sendiri (siswa sekolah lain → 403).
- Halaman kosong menampilkan pesan "Belum ada data", bukan grafik palsu.

**Status**: selesai dan diuji runtime 25 Desember 2026: `AnalyticsTest` (angka cocok dengan SQL manual, demo filter, pratinjau guru tidak dihitung, batas sekolah guru) dan uji HTTP 33 pemeriksaan lulus (lihat bagian 18).

## 9. Tahap 6 — Keamanan, UI, data demo, dokumentasi (29 Des)

**Apa yang dibuat**
- Data demo: sekolah, kelas, dan akun demo (`@demo.ecocycle.test`) sudah dipindah ke `database/seed_demo.sql` pada review Tahap 1 (installer hanya memuatnya dengan `--demo`). Tahap 6 menambahkan 3 modul, 2 quiz, dan 8 setoran contoh serta kategori sampah demo di file yang sama. Semua diberi `is_demo = 1` dan judul materi/quiz berawalan `[DEMO]`. `seed.sql` tetap berisi role dan kategori sampah awal (kategori awal ditambahkan Tahap 2).
- Hardening: security headers di `public/.htaccess` dan fallback di PHP (X-Content-Type-Options, X-Frame-Options DENY, Referrer-Policy, CSP dasar), ambang rate limit di `config/security.php`, pengecekan ulang semua controller untuk IDOR.
- Polish UI: konsistensi warna, ikon lokal, tampilan kosong, pesan error/sukses, tampilan ponsel 375px, fokus ke halaman utama tiap role.
- README singkat cara install di hosting (XAMPP/Laragon + virtual host) dan daftar akun demo (hanya jika seed demo dijalankan).
- `tests/Integration/SecurityAccessTest.php` baru: RBAC semua route admin, IDOR attempt/deposit/detail setoran, CSRF semua POST, security header, dan akun demo tidak ada bila seed demo tidak dijalankan.

**File**
`database/seed.sql`, `database/seed_demo.sql`, `scripts/install.php` (flag `--demo`), `public/.htaccess`, `config/security.php`, `app/Views/**` (perbaikan UI), `app/Views/layouts/app.php` (sidebar final), `README.md`, `tests/Integration/SecurityAccessTest.php`, `tests/Integration/SchemaTest.php` (menyesuaikan pemisahan seed demo).

**Cara uji**
1. Jalankan `php scripts/install.php --demo` di lokal; buka analitik dengan dan tanpa opsi demo. Jalankan `php tests/run.php` (14 file uji).
2. Coba akses semua route admin dengan akun guru/siswa/masyarakat (harus 403), dan semua POST tanpa token (harus ditolak).
3. Periksa header respons: X-Frame-Options, X-Content-Type-Options, CSP.
4. Uji tampilan di lebar 375px, 768px, 1280px untuk halaman utama tiap role.
5. Cari tombol/link mati di semua halaman (klik setiap aksi).
6. Jalankan `php tests/run.php` dengan `APP_DEBUG=false`; cek `storage/logs/app.log` tidak berisi error.

**Sukses**
- Instalasi tanpa flag `--demo` tidak membuat akun/data demo (sudah sejak review Tahap 1); dengan flag `--demo`, data demo berlabel dan tidak masuk statistik default.
- Semua checklist keamanan di blueprint bagian 7.6 lulus.
- Tidak ada tombol mati; semua form menghasilkan aksi nyata atau pesan validasi.
- Tampilan rapi di ponsel dan desktop (dicek manual; laporkan apa yang belum terlihat jika ada).

**Status**: selesai dan diuji runtime 25 Desember 2026: `SecurityAccessTest` (tabel route, RBAC, IDOR setoran & attempt, CSRF, header, pemisahan demo), `seed_demo.sql` berisi 8 setoran contoh + buku besar poin yang konsisten, CSP diperbaiki agar komponen Bootstrap berfungsi, README diperbarui (lihat bagian 18). Tampilan responsif 375/768/1280px belum diperiksa visual di browser.

## 10. Tahap 7 — Uji akhir dan rilis (30 Des)

**Apa yang dibuat**
- Deployment ke hosting (jika belum), `.env` produksi dengan `APP_DEBUG=false`, `APP_ENV=production`, kata sandi admin kuat.
- Backup database (file `.sql`) dan arsip kode.
- Uji asap (smoke test) di lingkungan produksi.
- Bahan lomba: daftar akun demo (jika dipakai saat presentasi), ringkasan fitur, daftar teknologi, penjelasan keamanan.

**File**
Tidak ada file kode baru wajib. Jika ada perbaikan bug, catat file yang diubah di laporan. Jalankan `php tests/run.php` (14 file uji).

**Cara kerja**
- Unggah file, arahkan document root ke `public/`, impor database jika hosting menyediakan. Jalankan `php scripts/install.php` (tanpa flag `--demo`) lewat CLI, atau impor `database/schema.sql` + `database/seed.sql` lalu `php scripts/install.php --admin-only`. Pastikan folder `public/uploads` dan `storage/logs` dapat ditulis.
- Jika hosting tidak punya CLI, ekspor struktur dan data dari lokal lalu impor lewat phpMyAdmin; akun admin dibuat lewat installer lokal dan datanya diekspor, atau minta hosting menyediakan CLI.

**Cara uji**
1. Buka landing, login admin, jalankan satu siklus: buat akun → setor → verifikasi → cek poin → cek analitik.
2. Login guru → cek monitoring. Login siswa → kerjakan quiz.
3. Cek upload foto tampil di hosting.
4. Cek halaman error 404/403 dan log tidak berisi error.
5. Cek backup bisa diimpor ke database kosong.

**Sukses**
- Semua alur utama berjalan di URL produksi.
- `APP_DEBUG=false`; tidak ada stack trace yang tampil.
- Backup tersimpan di dua tempat (lokal dan cloud/lain).
- Materi lomba siap.

## 11. Keputusan scope: AI waste scanner

- **Keputusan**: tidak termasuk MVP. Waktu tersisa setelah tahap 5 (jika ada) dipakai untuk hardening dan kestabilan, bukan AI.
- **Alasan**: 7 hari, 1 developer, dan fitur ini butuh model atau API eksternal, dataset, serta pengujian akurasi. Hasil karangan melanggar aturan proyek dan menurunkan nilai kejujuran.
- **Jika waktu tersisa dan pemilik proyek setuju**: buat sebagai fitur eksperimen terpisah berlabel "Eksperimen — hasil dapat salah": pengguna mengunggah foto, sistem menampilkan hasil dari layanan yang benar-benar dipanggil (dengan kunci API di `.env`) atau menampilkan pesan "layanan tidak tersedia". Tanpa kunci API, fitur tidak ditampilkan di menu. Tabel baru (opsional): `waste_scans` (id, user_id, image_path, predicted_category, confidence, model_info, created_at) — dirancang sebelum implementasi; tidak termasuk 16 tabel MVP (total menjadi 17 bila dibuat).
- **Alternatif jujur non-AI**: halaman "Panduan Pemilahan" berisi daftar kategori sampah dan contoh barang dari admin (sudah tersedia lewat `waste_categories.description`). Ini bisa disebut panduan, bukan AI. Rekomendasi: tampilkan ini di landing/dashboard jika scanner tidak dibuat.

## 12. Definisi selesai (Definition of Done) per fitur

Sebuah fitur dianggap selesai jika:
1. Backend dan database berfungsi (bukan data statis).
2. Validasi server dan otorisasi role/ownership ada.
3. CSRF pada semua POST.
4. Query prepared statement.
5. Tampilan memakai layout Bootstrap dan responsif.
6. Tidak ada tombol/link mati.
7. Diuji manual sesuai bagian "Cara uji" dan lulus kriteria sukses.
8. `php -l` bersih untuk file yang diubah.
9. File yang ditambah/diubah dilaporkan ke pemilik proyek.
10. File uji baru mengikuti daftar final di blueprint bagian 3 dan 8 (14 file uji + runner).
11. Untuk fitur poin: hanya siswa/masyarakat yang menerima poin; admin/guru hanya pratinjau tanpa poin.

## 13. Risiko dan rencana cadangan

| Risiko | Tanda awal | Tindakan |
|---|---|---|
| Tahap 3 (quiz) molor | 26 Des siang belum selesai CRUD soal | Sederhanakan: quiz langsung satu paket soal per quiz, tanpa edit soal terpisah |
| Tahap 4 molor | 27 Des siang verifikasi belum jalan | Tunda grafik; utamakan alur setor → verifikasi → poin |
| Tahap 5 molor | 28 Des malam analitik belum selesai | Tunda audit log UI dan grafik; dashboard tetap dengan angka nyata |
| Hosting tidak mendukung `mod_rewrite` | URL bersih 404 | Pakai fallback `?r=` (sudah dirancang di router) |
| Upload tidak bisa ditulis di hosting | Foto gagal disimpan | Cek izin folder; jika tetap gagal, setoran tanpa foto tetap berfungsi |
| Data demo terpakai saat produksi | Statistik tercampur | Filter `is_demo` default; seed demo menolak produksi |
| Kelelahan / sakit | Progres tertinggal | Kerjakan urutan prioritas; setiap hari berakhir dengan aplikasi bisa dijalankan dan di-commit |

## 14. Persetujuan pemilik proyek

- 23 Desember 2026: blueprint dan 4 keputusan di `docs/PROJECT_BLUEPRINT.md` bagian 10 disetujui. Tahap 1 disetujui selesai.
- Penajaman v1.2 di `docs/PROJECT_BLUEPRINT.md` bagian 12 (lupa kata sandi, poin quiz, daftar file uji, jumlah tabel/route) menjadi acuan Tahap 2 dan seterusnya.
- Lingkungan: XAMPP/Laragon atau hosting dengan PHP >= 8.1 dan MySQL/MariaDB. Komputer pengembangan saat ini belum memasang PHP/MySQL global (lihat bagian 15).

Setiap tahap berakhir dengan laporan, pemeriksaan, dan persetujuan pemilik proyek sebelum tahap berikutnya dimulai.

## 15. Catatan pelaksanaan Tahap 1 (23 Desember 2026)

Tahap 1 selesai. Perbedaan dari rencana awal (disetujui lewat instruksi Tahap 1 pemilik proyek):

- Skema memakai `database/schema.sql` dan `database/seed.sql`, bukan `migrations/` per file. Installer: `scripts/install.php` (menggantikan `migrate.php` dan `seed.php`). Pemisahan seed demo ke `database/seed_demo.sql` dengan flag `--demo` awalnya dijadwalkan Tahap 6, lalu dimajukan ke review Tahap 1.
- Tabel Tahap 1: `roles`, `schools`, `classes`, `users`, `login_attempts`, `audit_logs`. `schools` dan `classes` menggantikan kolom teks `institution`/`class_name` pada `users`.
- Seed berisi akun demo bertanda `is_demo = 1` (guru, siswa, masyarakat). Akun admin dibuat installer dari `.env`.
- Route tambahan Tahap 1: `/guru/schools/{school}` dengan middleware `school` untuk menguji batas kewenangan guru terhadap data sekolah.
- Dashboard: admin (`/admin/dashboard`), guru (`/guru/dashboard`), siswa/masyarakat (`/learner/dashboard`), pengalihan di `/dashboard`.
- Profil belum dibuat pada Tahap 1 (tidak termasuk ruang lingkup yang diminta).
- Hasil uji: `php tests/run.php` lulus 84 assertion (unit + integrasi database); uji HTTP end-to-end server lokal lulus 74 pemeriksaan (registrasi, login, session regeneration, CSRF, otorisasi role, batas sekolah, idle timeout, akun nonaktif, 404/405).
- Catatan lingkungan: komputer pengembangan saat ini belum memasang PHP/MySQL global. Pengujian dilakukan dengan PHP 8.3.38 dan MariaDB 10.11 portable di folder temp (sudah dibersihkan). Ikuti `README.md` untuk instalasi di XAMPP/Laragon/hosting.
- Tahap 2 (pengguna, profil, reset kata sandi, kategori sampah) belum dimulai dan menunggu persetujuan.
- 23 Des 2026 (v1.2): dokumen diselaraskan dengan blueprint v1.2 — lupa kata sandi lewat reset admin (`users.session_version`), poin quiz hanya siswa/masyarakat, daftar file uji final 14 file, dan angka final 16 tabel / 65 route.
- 23 Des 2026 (review Tahap 1): perbaikan penting saja — seed demo dipisah ke `database/seed_demo.sql` (installer `--demo`, ditolak saat `APP_ENV=production`), pengecekan `realpath` file statis, query ganda login dihapus, query jumlah siswa per kelas disederhanakan, method/helper/config mati dihapus, `SchemaTest` menyesuaikan mode tanpa/dengan demo. Rincian di blueprint bagian 12 nomor 5.
- Hasil uji ulang review Tahap 1: `php -l` 64 file bersih; `php tests/run.php` lulus 85 assertion dengan `--demo` (tanpa `--demo`: 73 lulus, 1 dilewati); uji HTTP end-to-end 41 pemeriksaan lulus; tanpa error di log.

## 16. Catatan pelaksanaan Tahap 2 (25 Desember 2026)

Seluruh kode Tahap 2 telah diimplementasikan sesuai prompt Tahap 2, blueprint v1.2, dan rencana di bagian 5.

**File baru / diubah:**
- Skema & seed: `database/schema.sql` (kolom `users.session_version` dan tabel `waste_categories`), `database/seed.sql` (7 kategori awal: `organik`, `plastik`, `kertas`, `logam`, `kaca`, `b3`, `residu` dengan `ON DUPLICATE KEY UPDATE` aman diulang), `scripts/install.php` (migrasi idempoten `ensureSchemaUpgrades()` untuk kolom `users.session_version`).
- Core, Helper & Model: `app/Core/Auth.php` (validasi `session_version` di setiap request + `refreshSessionVersion()`), `app/Helpers/Validator.php` (aturan `in`, `numeric`, `integer`, `min_value`, `max_value`, keep-raw password fields), `app/Models/Role.php`, `School.php`, `SchoolClass.php`, `User.php`, `WasteCategory.php` (baru).
- Service & Controller: `app/Services/AuthService.php` (`changePassword()`, `resetPasswordByAdmin()`), `app/Controllers/ProfileController.php` (baru), `app/Controllers/Admin/UserController.php` (baru), `app/Controllers/Admin/WasteCategoryController.php` (baru), `app/Controllers/Admin/DashboardController.php` (statistik kategori nyata).
- Route: `routes/web.php` (+18 route Tahap 2: `/profile*`, `/admin/users*` termasuk detail `/admin/users/{id}`, `/admin/waste-categories*` termasuk hapus terproteksi `/admin/waste-categories/{id}/delete`). Total route aktif sekarang 29 route.
- View & JS: `app/Views/profile/edit.php`, `app/Views/partials/pagination.php`, `app/Views/admin/users/index.php`, `show.php`, `form.php`, `app/Views/admin/waste-categories/index.php`, `form.php`, update `app/Views/partials/sidebar.php`, `app/Views/layouts/app.php`, `app/Views/admin/dashboard.php`, `app/Views/auth/login.php`, dan `public/assets/js/app.js` (filter kelas per sekolah & dialog konfirmasi tanpa inline script).
- Uji: `tests/Unit/ValidatorTest.php` (aturan baru), `tests/Integration/SchemaTest.php` (cek `session_version`, `waste_categories`, 7 kategori awal), `tests/Integration/UserManagementTest.php` (baru), `tests/Integration/PasswordResetTest.php` (baru).

**Catatan pengujian:**
- `php`, `mysql`, dan `mysqld` tidak tersedia di mesin ini, sehingga `php -l`, `php scripts/install.php`, `php tests/run.php`, dan uji HTTP **belum dapat dijalankan**.
- Tahap 2 **belum dinyatakan selesai** sampai pengujian runtime dijalankan di lingkungan PHP >= 8.1 + MySQL/MariaDB.
- Tahap 3 belum dimulai dan tetap menunggu persetujuan.

## 17. Catatan pelaksanaan Tahap 3 (25 Desember 2026)

Seluruh kode Tahap 3 (Environmental Education & Quiz System) telah diimplementasikan dengan mengacu pada 6 referensi visual yang diberikan pemilik proyek (Kite Insights, TemplateOnWeb, NOViQ, EcoQuest, Lumo, Academy LMS).

**Perubahan kebijakan yang diterapkan atas instruksi pemilik proyek:**
- **Poin Eco tidak diberikan** dari membaca materi maupun mengerjakan/lulus kuis (`quizzes.reward_points = 0`). Poin Eco hanya berasal dari aktivitas setoran sampah terverifikasi (Tahap 4).
- Ditambahkan kolom `quiz_questions.explanation` untuk menampilkan **pembahasan** jawaban pada halaman hasil kuis.
- Monitoring progres belajar siswa oleh guru (`/guru/students`, `/guru/students/{id}`, baca saja, terbatas `users.school_id` milik guru) diaktifkan sejak Tahap 3 agar kriteria Tahap 3 terpenuhi.

**File baru / diubah:**
- Database & ilustrasi: `database/schema.sql` (+7 tabel: `learning_modules`, `quizzes`, `quiz_questions` dengan `explanation`, `quiz_options`, `quiz_attempts`, `quiz_attempt_answers`, `learning_progress`), `database/education_data.php` (7 materi edukasi awal: Organik, Plastik, Kertas, Logam, Kaca, B3, 3R + 7 kuis / 21 soal lengkap pembahasan), `scripts/install.php` (migrasi `explanation` + `seedEducationContent()` idempoten), 7 ilustrasi SVG lokal di `public/assets/img/modules/`.
- Helper & Model: `app/Helpers/HtmlSanitizer.php`, `Upload.php`, `app/Models/LearningModule.php`, `Quiz.php`, `Question.php`, `Option.php`, `QuizAttempt.php`, `QuizAttemptAnswer.php`, `LearningProgress.php`.
- Service & Controller: `app/Services/ProgressService.php`, `QuizService.php`, `app/Controllers/MaterialController.php`, `QuizController.php`, `AttemptController.php`, `ProgressController.php`, `Admin/ModuleController.php`, `Admin/QuizController.php`, `Guru/StudentController.php`.
- UI, CSS & JS: `public/assets/css/app.css` (gaya Tahap 3 terpadu dengan tema hijau ECOCYCLE), `public/assets/js/quiz-take.js`, `quiz-admin.js`, update `app/Views/layouts/app.php` (`$extraScripts`), `partials/sidebar.php`, `admin/dashboard.php`, serta 14 view baru di `learner/materials/`, `learner/quizzes/`, `learner/attempts/`, `learner/progress/`, `admin/modules/`, `admin/quizzes/`, `guru/students/`.
- Route: `routes/web.php` (+28 route Tahap 3; total **57 route aktif**).
- Uji: `tests/Unit/HtmlSanitizerTest.php`, `tests/Unit/QuizScoringTest.php`, `tests/Integration/LearningQuizTest.php`, update `tests/Integration/SchemaTest.php` (cek 14 tabel & `explanation`).

**Catatan pengujian:**
- PHP dan MySQL/MariaDB tidak terpasang di lingkungan ini sehingga pengujian runtime (`php -l`, `php scripts/install.php`, `php tests/run.php`, uji HTTP) belum dapat dijalankan. Tahap 3 tidak dinyatakan selesai penuh sampai uji runtime dijalankan.

## 18. Catatan pelaksanaan Tahap 4–6 dan pengujian runtime (25 Desember 2026)

> Catatan: implementasi Tahap 4 pada bagian ini (berbasis `waste_deposits`) telah digantikan revisi Tahap 4 di bagian 19. File `WasteDeposit.php`, `DepositService.php`, `DepositController.php`, dan `Admin/DepositController.php` sudah dihapus; kode Tahap 5–6 tetap dipakai dan diadaptasi ke tabel pengajuan baru.

Lingkungan uji: PHP 8.3.38 + MariaDB 10.11 portable (folder temp). Perintah: `php -l` seluruh file, `php scripts/install.php --demo`, `php tests/run.php`, server `php -S 127.0.0.1:8010 -t public public/index.php`, uji HTTP dengan curl.

**Hasil:**
- `php -l`: 136 file PHP bersih.
- `php tests/run.php` (dengan `--demo`): **402 assertion lulus, 0 gagal, 0 dilewati** — 6 file unit + 8 file integrasi (14 file uji lengkap).
  - Bug yang ditemukan dan diperbaiki saat pengujian: `SchemaTest` memakai ulang prepared statement dengan jumlah parameter berbeda; urutan tes snapshot tarif di `DepositFlowTest`; urutan cleanup di `AnalyticsTest` (modul/quiz harus dihapus sebelum akun admin pembuatnya); asersi daftar setoran guru yang belum memperhitungkan siswa demo di sekolah demo.
- Uji HTTP end-to-end Tahap 4: 61 pemeriksaan lulus (setor dengan foto valid, tolak file PHP yang diganti nama `.jpg`, CSRF, IDOR setoran, RBAC, approve/tolak, verifikasi ganda, saldo & buku besar, profil).
- Uji HTTP end-to-end Tahap 5: 33 pemeriksaan lulus (dashboard admin/guru/siswa, analitik + filter tanggal + opsi demo, audit log, setoran siswa guru, detail siswa, RBAC).
- `storage/logs/app.log` kosong.

**Tahap 4 (Bank Sampah Digital):** selesai. File utama: `app/Models/WasteDeposit.php`, `EcoPointTransaction.php`, `app/Services/PointService.php`, `DepositService.php`, `app/Controllers/DepositController.php`, `WalletController.php`, `Admin/DepositController.php`, view `learner/deposits/*`, `learner/wallet/index.php`, `admin/deposits/*`, `public/assets/js/deposit-form.js`, `tests/Unit/PointFormulaTest.php`, `tests/Integration/DepositFlowTest.php`, tabel `waste_deposits` + `eco_point_transactions`.

**Tahap 5 (Dashboard, analitik, guru):** selesai. File utama: `app/Services/AnalyticsService.php`, `app/Controllers/Admin/AnalyticsController.php`, `AuditLogController.php`, pembaruan `Admin/DashboardController`, `Guru/DashboardController`, `Guru/StudentController` (tambah `deposits`), `Learner/DashboardController`, view `admin/analytics/index.php`, `admin/audit/index.php`, `guru/deposits/index.php`, pembaruan dashboard & sidebar, `tests/Integration/AnalyticsTest.php`.

**Tahap 6 (Keamanan, UI, data demo, dokumentasi):** selesai kecuali pengecekan visual browser. File utama: `database/seed_demo.sql` (+8 setoran demo & buku besar poin), `app/Core/Router.php` (dukungan HEAD), `app/Core/Response.php` + `public/.htaccess` (CSP & header), `app/Controllers/HomeController.php` + `app/Views/home/index.php` (statistik nyata termasuk setoran & poin), `README.md`, `tests/Integration/SecurityAccessTest.php`. `GEMINI.md`, blueprint, dan rencana ini sudah diselaraskan.

**Tahap 7 (rilis):** belum dilakukan — perlu hosting, `.env` produksi (`APP_ENV=production`, `APP_DEBUG=false`), backup database, uji asap produksi, dan bahan lomba. Pengecekan tampilan visual 375/768/1280px juga belum dilakukan.

## 19. Revisi Tahap 4 — Smart Waste Management & Digital Waste Bank (25 Desember 2026)

Implementasi Tahap 4 diganti sesuai prompt Tahap 4 baru. Tahap 5–6 lama tetap ada (diadaptasi ke sumber data `waste_submissions`); AI Waste Scanner dan Tahap 7 tidak dikerjakan.

### 19.1 Fitur yang dibuat
- **Siswa/masyarakat**: daftar bank sampah aktif (`/waste-banks`), detail bank + kategori diterima & tarif (`/waste-banks/{id}`), pengajuan setoran multi-item dengan foto opsional (`/deposits/create`, maks 10 item, semua item wajib kategori aktif yang diterima bank, perkiraan berat > 0), riwayat dengan filter status, detail pengajuan + poin, saldo & buku besar (`/waste-bank`).
- **Admin**: dashboard pengajuan, daftar pengajuan dengan cari + filter status/bank, detail verifikasi, isi berat aktual per item lalu setujui, selesaikan (poin otomatis), tolak dengan alasan 5–255 karakter; CRUD bank sampah (tambah/edit/toggle aktif), pengaturan kategori diterima & tarif poin per bank; riwayat setoran & transaksi poin.
- **Guru**: hanya baca — `/guru/deposits` dan riwayat pengajuan di detail siswa, dibatasi sekolah sendiri; tidak dapat approve/complete atau mengubah saldo (403).
- **Status**: `pending → approved → completed` (poin sekali) atau `pending → rejected` (tanpa poin); `completed`/`rejected` final.
- **Poin**: `Σ round(berat_aktual × points_per_unit)` per item dari snapshot saat pengajuan; hanya role `siswa`/`masyarakat`; buku besar + saldo dalam satu transaksi; cegah ganda dengan status, validasi service, dan unique index `uq_point_tx_reference`.
- **Keamanan**: prepared statement, validasi server, CSRF, escape output, middleware auth+role, cek kepemilikan, transaksi DB, audit log aksi admin, berat aktual & poin tidak pernah dipercaya dari browser.

### 19.2 File dibuat / diubah / dihapus
- **Database & installer**: `database/schema.sql` (19 tabel; 4 tabel baru + CHECK + unique index), `database/seed.sql` (3 bank + 16 mapping kategori/tarif), `database/seed_demo.sql` (ditulis ulang: 8 pengajuan, 9 item, 4 buku besar, saldo 29/29/22/12; guard untuk DB hasil migrasi), `scripts/install.php` (`migrateLegacyDeposits()`).
- **Model**: baru `WasteBank.php`, `WasteBankCategory.php`, `WasteSubmission.php`, `WasteSubmissionItem.php`; diubah `WasteCategory.php` (hitungan pemakaian + cek pemakaian bank).
- **Service**: baru `SubmissionService.php`; diubah `PointService.php` (`awardSubmissionReward`), `AnalyticsService.php` (query pengajuan selesai).
- **Controller**: baru `BankController.php`, `SubmissionController.php`, `Admin/WasteBankController.php`, `Admin/SubmissionController.php`; diubah `WalletController.php`, `Learner/DashboardController.php`, `Guru/DashboardController.php`, `Guru/StudentController.php`, `Admin/DashboardController.php`.
- **Route**: `routes/web.php` (80 route; +8 route admin bank sampah, +2 route daftar/detail bank, +`POST /admin/deposits/{id}/complete`).
- **View & JS**: baru `learner/banks/{index,show}.php`, `admin/waste-banks/{index,form,categories}.php`; ditulis ulang `learner/deposits/{index,create,show}.php`, `learner/wallet/index.php`, `learner/dashboard.php`, `admin/deposits/{index,show}.php`, `admin/dashboard.php`, `guru/deposits/index.php`, `public/assets/js/deposit-form.js`; diubah `guru/students/show.php`, `admin/analytics/index.php`, `partials/sidebar.php`.
- **Dihapus**: `app/Models/WasteDeposit.php`, `app/Services/DepositService.php`, `app/Controllers/DepositController.php`, `app/Controllers/Admin/DepositController.php`.
- **Tes**: `tests/Unit/PointFormulaTest.php`, `tests/Integration/SchemaTest.php`, `DepositFlowTest.php`, `AnalyticsTest.php`, `SecurityAccessTest.php` (diperbarui/ditulis ulang).
- **Dokumentasi**: `README.md`, `GEMINI.md`, `docs/PROJECT_BLUEPRINT.md`, `docs/IMPLEMENTATION_PLAN.md`.

### 19.3 Perubahan database
- Tabel baru: `waste_banks`, `waste_bank_categories`, `waste_submissions`, `waste_submission_items`; `eco_point_transactions` dipertahankan; total 19 tabel di skema.
- Database lama: `waste_deposits` tetap ada sebagai arsip (tidak dipakai runtime); 8 baris lama di DB pengembangan dimigrasikan menjadi 8 pengajuan + 8 item dengan `legacy_deposit_id` terisi; buku besar lama (`waste_deposit`) dan saldo (13/9/15/8) tidak diubah.
- Instalasi fresh diuji di DB temp: 19 tabel, 8 pengajuan demo, 9 item, 4 baris buku besar, saldo 29/29/22/12; rerun tidak menggandakan data.

### 19.4 Hasil pengujian
- `php -l` seluruh file PHP bersih.
- `php tests/run.php` (dengan `--demo`): **517 lulus, 0 gagal, 0 dilewati** (14 file uji: 6 unit, 8 integrasi). Dua kegagalan awal diperbaiki: asersi NULL berat aktual di `DepositFlowTest`; seed demo yang menambah buku besar untuk data hasil migrasi (kini dilewati untuk pengajuan ber-`legacy_deposit_id`) dan pembersihan 4 baris buku besar ganda di DB pengembangan.
- Uji HTTP end-to-end Tahap 4 revisi: **85 pemeriksaan lulus** (dashboard & halaman admin, CRUD bank + kategori/tarif, daftar/detail bank siswa, pengajuan multi-item + estimasi poin, tolak berat negatif & kategori tidak diterima, IDOR siswa 403, guru 403 approve & admin 403, approve berat aktual tanpa poin, complete + poin 30 sekali, complete ulang ditolak, reject alasan pendek ditolak & reject valid tanpa poin, riwayat/detail/filter/analitik, aset JS, `storage/logs/app.log` kosong). Data uji dibersihkan setelah pengujian.
- Bug yang ditemukan saat uji HTTP dan diperbaiki: `SubmissionController::create` memanggil `old('items', [])` pada helper yang meng-escape string sehingga menimbulkan `Array to string conversion` di log; kini membaca array item lama langsung dari `$_SESSION['_old']` dengan aman.

### 19.5 Keterbatasan / belum selesai
- Ekspor laporan (PDF/Excel) belum ada; laporan admin berupa halaman & analitik.
- Tampilan visual responsif 375/768/1280px belum dicek di browser (baru diuji lewat HTTP/HTML).
- Tahap 7 (deploy hosting, `.env` produksi, backup, uji asap produksi) belum dilakukan.

### 19.6 Cara menjalankan & mendemonstrasikan
1. `php scripts/install.php --demo`, lalu `php -S 127.0.0.1:8000 -t public public/index.php`.
2. Login admin (`ADMIN_EMAIL`/`ADMIN_PASSWORD` di `.env`) → `/admin/waste-banks` untuk melihat 3 bank dan mengatur kategori/tarif.
3. Login `siswa1@demo.ecocycle.test` / `SiswaDemo123!` → `/waste-banks` → pilih bank → **Ajukan Setoran** (mis. 2 kg plastik + 1 kg kertas) → detail pengajuan berstatus Menunggu Verifikasi.
4. Login admin → `/admin/deposits` → buka pengajuan → isi berat aktual → **Setujui** → **Selesaikan** → saldo siswa bertambah dan satu baris buku besar terbentuk; klik ulang ditolak.
5. Pengajuan lain → **Tolak** dengan alasan → tanpa poin.
6. Login guru → `/guru/deposits` (hanya baca, hanya siswa sekolah sendiri). Login `siswa2@demo.ecocycle.test` → `/deposits/{id}` milik siswa1 → 403.
7. Jalankan `php tests/run.php` untuk verifikasi otomatis (517 assertion).

## 20. Persiapan Tahap 7 — uji produksi lokal, backup, bahan rilis (25 Desember 2026)

Deploy ke hosting belum dilakukan (menunggu akses/kredensial hosting). Bagian lokal Tahap 7 sudah dikerjakan:

- **Uji mode produksi lokal** (server terpisah dengan `APP_ENV=production`, `APP_DEBUG=false`): landing 200, login 200, URL tidak ada → 404 tanpa stack trace, `/admin/dashboard` tanpa sesi → 302, header keamanan lengkap, `storage/logs/app.log` kosong. `install.php --demo` saat produksi ditolak dan tidak membuat database.
- **Backup**: `scripts/backup.php` (baru) mengekspor struktur + data semua tabel ke `storage/backups/ecocycle-YYYYmmdd-His.sql` (opsi `--out=`). Hasil: 20 tabel (19 tabel skema + arsip `waste_deposits`), 231 baris, 53,8 KB. File diimpor ke database kosong: 20 tabel, 8 pengajuan (2 pending, 4 completed, 2 rejected), 4 buku besar, 7 pengguna — cocok. `.gitignore` menambah `/storage/backups/*`.
- **Uji HTTP halaman utama** admin/guru/siswa (28 pemeriksaan) lulus; analitik + data demo (1–31 Des 2026) menampilkan total poin 45 dan banner "Termasuk data demo"; log kosong.
- **Dokumen**: `docs/RELEASE.md` (baru) berisi checklist pra-deploy, langkah deploy, backup/restore, uji asap produksi, dan bahan lomba (akun demo, ringkasan fitur, teknologi, keamanan); README diperbarui.

**Sisa untuk hosting:** unggah kode, document root ke `public/`, buat database + impor `schema.sql` + `seed.sql`, jalankan `php scripts/install.php --admin-only`, isi `.env` produksi (`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `DB_*`, admin kuat), pastikan folder upload/log dapat ditulis, lalu uji asap sesuai `docs/RELEASE.md` bagian 5.

## 21. Revisi Tahap 5 — Dashboard Analytics & Environmental Impact (25 Desember 2026)

Implementasi Tahap 5 disempurnakan sesuai prompt Tahap 5: dashboard admin berbasis data nyata, dashboard guru berbasis sekolah sendiri (baca saja), bagian Environmental Impact tanpa klaim emisi/pohon, dan laporan CSV admin.

### 21.1 Yang dibuat
- **Service**: `AnalyticsService` diperluas dengan `summary()` (total berat/volume, aktif penyetor), `monthlyTrend()` (berat/volume/pengguna aktif), `bankPerformance()`, `schoolOverview()`, `schoolStudentRanking()`; `dashboard()` menambah total berat dan aktif penyetor. `ReportService` baru: 4 laporan CSV (`deposits`, `categories`, `users`, `points`), escape formula injection, BOM UTF-8, filter demo.
- **Controller**: baru `Admin\ReportController` (`index`, `export`/`download`); diperbarui `Admin\AnalyticsController` (bank performance), `Admin\DashboardController` (total berat & aktif penyetor), `Guru\DashboardController` (overview sekolah, ranking, filter tanggal).
- **Route**: `/admin/reports`, `/admin/reports/export` (auth + role admin).
- **View**: `admin/reports/index.php` (filter periode + 4 tombol unduh CSV); `admin/analytics/index.php` (+ Dampak Lingkungan, Performa Bank Sampah, tautan laporan); `admin/dashboard.php` (+ total berat & penyetor aktif); `guru/dashboard.php` (filter tanggal, kartu ringkasan sekolah, peringkat siswa).
- **CSS**: grafik batang server-side (`.eco-bar-*`) di `public/assets/css/app.css`.

### 21.2 Hasil pengujian
- `php -l` seluruh file PHP bersih.
- `php tests/run.php`: **517 lulus, 0 gagal, 0 dilewati**.
- Uji HTTP: admin dashboard 200 (total berat & penyetor aktif), analitik 200 (Dampak Lingkungan + Performa Bank Sampah + tautan laporan), laporan 200, ekspor CSV 200 dengan BOM UTF-8 dan `Content-Disposition` benar; guru dashboard 200 (filter tanggal + ringkasan + peringkat); `storage/logs/app.log` kosong.

### 21.3 Keterbatasan
- Ekspor PDF belum ada (hanya CSV).
- Tampilan visual responsif 375/768/1280px belum dicek di browser (baru HTTP/HTML).
- Poin Eco tidak berubah; perhitungan tetap dari setoran completed.
