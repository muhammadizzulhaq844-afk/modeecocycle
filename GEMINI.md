# GEMINI.md — Panduan Kerja Proyek ECOCYCLE

Dokumen ini adalah kontrak kerja antara developer dan AI coding agent di repositori ini.
Baca dokumen ini sebelum mengubah apa pun.

## 1. Ringkasan proyek

- **Nama**: ECOCYCLE — Smart Waste Management & Environmental Education Platform
- **Jenis**: Web Application (kompetisi Traspac Competition 2027, kategori Web/Mobile Apps)
- **Stack**: PHP Native (>= 8.1), MySQL/MariaDB, PDO, HTML, CSS, JavaScript, Bootstrap 5
- **Developer**: 1 orang, level intermediate
- **Deadline**: 30 Desember 2026
- **Status saat ini**: Tahap 1–6 selesai diimplementasikan dan diuji runtime (PHP 8.3.38 + MariaDB 10.11) pada 25 Desember 2026, termasuk revisi Tahap 4 (Smart Waste Management & Digital Waste Bank). Tahap 7 (rilis/deploy) belum dilakukan. Lihat bagian 10 (Tahap 1), bagian 11 (Tahap 2–6), dan bagian 12 (revisi Tahap 4).

## 2. Dokumen acuan

| Dokumen | Isi |
|---|---|
| `GEMINI.md` | Aturan kerja, konvensi, cara menjalankan proyek (dokumen ini) |
| `docs/PROJECT_BLUEPRINT.md` | Arsitektur, struktur folder, ERD, tabel, halaman, route, risiko |
| `docs/IMPLEMENTATION_PLAN.md` | Rencana implementasi per hari, kriteria uji, definisi selesai |

Jika kode dan dokumen berbeda, dokumen adalah acuan. Perbarui dokumen jika keputusan berubah.

## 3. Peran pengguna

| Role | Kode | Kewenangan utama |
|---|---|---|
| Admin | `admin` | Kelola pengguna, kategori sampah, bank sampah & kategori/tarif yang diterima, materi, quiz, verifikasi pengajuan setoran (berat aktual, setujui/tolak/selesaikan), analitik, audit log |
| Guru | `guru` | Lihat materi/quiz, pantau progres dan hasil quiz siswa, lihat pengajuan setoran siswa sekolah sendiri (baca saja; tidak boleh verifikasi atau ubah saldo) |
| Siswa | `siswa` | Materi, quiz, progres belajar, pengajuan setoran ke bank sampah, saldo & riwayat poin |
| Masyarakat | `masyarakat` | Sama dengan siswa (fitur pembelajaran + bank sampah digital) |

Registrasi mandiri hanya membuat akun `masyarakat`. Role `guru` dan `siswa` hanya diberikan oleh Admin.

Aturan poin dan kata sandi:
- Poin eco (`deposit_reward`) **hanya** untuk role `siswa` dan `masyarakat` dari setoran sampah terverifikasi. Sesuai keputusan pemilik proyek pada Tahap 3 (25 Des 2026), **membaca materi dan mengerjakan/lulus kuis tidak memberikan poin Eco** (`quizzes.reward_points = 0`). Admin dan guru boleh mengerjakan quiz sebagai pratinjau konten, tetapi tidak mencatat progres dan tidak dihitung dalam analitik quiz.
- Lupa kata sandi: tidak ada reset mandiri lewat email. Admin mereset kata sandi pengguna lewat `POST /admin/users/{id}/reset-password` (Tahap 2). Setiap reset atau ganti kata sandi menaikkan `users.session_version`, sehingga semua sesi lama pengguna tidak berlaku.

## 4. Aturan wajib (tidak boleh dilanggar)

1. **Jangan satu file untuk semua.** Pisahkan Controllers, Models, Middleware, Services, Helpers, Views, Config, Routes.
2. **PDO + prepared statement.** Tidak ada query SQL yang dirakit dari input pengguna. Nilai selalu lewat placeholder `?` atau `:nama`.
3. **Password**: `password_hash()` dan `password_verify()`. Jangan gunakan MD5/SHA1.
4. **Session security**: `session_regenerate_id(true)` saat login, cookie `httponly`, `samesite=Lax`, `secure` saat HTTPS, idle timeout, cek `is_active` pengguna di setiap request.
5. **Otorisasi di server**: setiap route punya middleware `Auth` dan/atau `Role`. Cek kepemilikan resource (IDOR): setoran/attempt hanya boleh diakses pemiliknya. Jangan hanya menyembunyikan tombol.
6. **CSRF**: semua form POST memakai `csrf_field()` dan diverifikasi middleware CSRF dengan `hash_equals()`.
7. **Validasi di server**: semua input divalidasi di server. Validasi JS hanya pelengkap.
8. **Transaksi database** untuk proses berantai: verifikasi setoran + poin, submit quiz + poin, pembuatan soal + opsi.
9. **Foreign key dan index** wajib sesuai blueprint. Tidak menghapus data pengguna secara fisik (nonaktifkan dengan `is_active`).
10. **Escape output** dengan `e()` di semua view, kecuali konten materi yang sudah disanitasi `HtmlSanitizer`.
11. **Jangan fitur palsu.** Tidak ada tombol mati, angka karangan, atau "AI" yang mengarang hasil.
12. **Data demo harus ditandai** dengan `is_demo = 1` dan tidak masuk statistik produksi.
13. **Jangan hapus/ganti kode atau file yang sudah berfungsi** tanpa menjelaskan alasannya ke pemilik proyek.
14. **Jangan operasi destruktif** (drop database, hapus file proyek, reset) tanpa persetujuan pemilik proyek.
15. **Rahasia tidak masuk repo.** `.env` masuk `.gitignore`; rahasia hanya di `.env` atau variabel lingkungan.
16. **Poin hanya untuk pembelajar.** `PointService` wajib menolak pemberian poin untuk role selain `siswa` dan `masyarakat`.
17. **Reset kata sandi.** Hanya Admin (atau pengguna sendiri lewat profil dengan verifikasi kata sandi lama). Jangan membuat reset mandiri tanpa verifikasi email. Naikkan `session_version` setiap kata sandi berubah.
18. **File uji.** Nama dan lokasi file uji baru wajib mengikuti daftar di `docs/PROJECT_BLUEPRINT.md` bagian 3 dan 8 (14 file uji + `tests/run.php` + `tests/TestCase.php`).

## 5. Struktur folder target

```
ecocycle/
├── public/                  # document root web server
│   ├── index.php            # front controller
│   ├── .htaccess            # rewrite ke index.php
│   ├── uploads/             # unggahan pengguna (tanpa eksekusi PHP)
│   └── assets/              # css, js, img, vendor bootstrap lokal
├── app/
│   ├── Core/                # Router, Request, Response, View, Database, Session, Auth, Env
│   ├── Controllers/         # Auth, Profile, Material, Quiz, Attempt, Bank, Submission, Wallet, ...
│   │   ├── Admin/
│   │   └── Guru/
│   ├── Models/              # satu kelas per tabel
│   ├── Middleware/          # AuthMiddleware, RoleMiddleware, CsrfMiddleware, GuestMiddleware
│   ├── Services/            # AuthService, SubmissionService, QuizService, PointService, AnalyticsService, AuditService
│   ├── Helpers/             # functions.php, Validator, Csrf, Upload, HtmlSanitizer
│   └── Views/               # layouts, partials, admin, guru, learner, auth, errors
├── config/                  # app.php, database.php, security.php
├── routes/                  # web.php (tabel route)
├── database/
│   ├── schema.sql           # skema tabel (aman dijalankan ulang, tanpa DROP)
│   ├── seed.sql             # role dasar (admin, guru, siswa, masyarakat)
│   └── seed_demo.sql        # opsional: sekolah/kelas/akun demo (is_demo = 1), hanya dengan flag --demo
├── scripts/                 # install.php (buat DB, jalankan schema + seed, buat admin dari .env)
├── storage/logs/            # log aplikasi
├── tests/                   # run.php, TestCase.php, Unit/ (6 file), Integration/ (8 file) — daftar di blueprint bagian 3
├── docs/                    # PROJECT_BLUEPRINT.md, IMPLEMENTATION_PLAN.md
├── .env.example
├── .gitignore
└── GEMINI.md
```

Daftar file per tahap ada di `docs/IMPLEMENTATION_PLAN.md`.

## 6. Konvensi kode

- **Namespace**: `App\` → folder `app/` (autoloader sederhana `spl_autoload_register` di `bootstrap.php`).
- **Kelas**: PascalCase, satu kelas per file, nama file = nama kelas.
- **Method/function/variabel**: camelCase. **Tabel dan kolom**: snake_case, tabel plural.
- **Controller**: tipis. Logika bisnis di Service. Akses data di Model.
- **Model**: mengembalikan array/objek data; tidak mencetak HTML.
- **View**: hanya presentasi; tidak berisi query SQL.
- **Route**: daftar di `routes/web.php`, format `['GET', '/path/{id}', [Controller::class, 'method'], ['auth', 'role:admin']]`.
- **Redirect setelah POST**: pola POST-Redirect-GET. Pesan memakai flash session.
- **Pesan error login**: generik ("Email atau kata sandi salah"), tidak membocorkan email terdaftar.
- **Komentar**: Bahasa Indonesia singkat, jelaskan "mengapa".

## 7. Cara menjalankan

Prasyarat: PHP >= 8.1 dengan ekstensi `pdo_mysql`, `mbstring`; MySQL/MariaDB; Apache dengan `mod_rewrite` (XAMPP/Laragon) atau PHP built-in server. Panduan lengkap ada di `README.md`.

```bash
# 1. Siapkan environment
cp .env.example .env        # isi DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS, APP_URL, ADMIN_EMAIL, ADMIN_PASSWORD

# 2. Buat database, jalankan schema.sql + seed.sql, buat akun admin dari .env
php scripts/install.php
#    Tambahkan --demo hanya untuk lokal/presentasi (memuat database/seed_demo.sql):
#    php scripts/install.php --demo

# 3. Jalankan server (PHP built-in server)
php -S 127.0.0.1:8000 -t public public/index.php
#    Atau arahkan virtual host Apache ke folder public/ dan set APP_URL sesuai alamatnya.

# 4. Uji
php tests/run.php
```

Jika `mod_rewrite` tidak aktif, router menerima fallback `?r=/path` (mis. `public/index.php?r=/login`). `.htaccess` tetap disediakan untuk Apache.

Catatan Tahap 1: tabel yang sudah ada di database adalah `roles`, `schools`, `classes`, `users`, `login_attempts`, `audit_logs`. Tabel pembelajaran, quiz, dan bank sampah ditambahkan pada tahap berikutnya. Setiap penambahan tabel baru harus tetap aman dijalankan ulang dan tidak destruktif.

## 8. Alur kerja yang diharapkan dari AI agent

1. Baca `docs/PROJECT_BLUEPRINT.md` dan tahap aktif di `docs/IMPLEMENTATION_PLAN.md`.
2. Kerjakan **hanya tahap yang disetujui**. Jangan melompati tahap.
3. Buat file sesuai daftar file tahap tersebut. Jelaskan file yang diubah/ditambah.
4. Jalankan pemeriksaan tahap: `php -l` untuk file PHP yang diubah, lalu `php tests/run.php` bila ada.
5. Laporkan: apa yang dibuat, cara menguji, hasil pemeriksaan, dan risiko yang tersisa.
6. Berhenti dan tunggu persetujuan sebelum lanjut ke tahap berikutnya.

## 9. Batasan tahap berikutnya

- Tahap 1–6 selesai dan diuji runtime. Sisa satu tahap: Tahap 7 (rilis) — deploy ke hosting, `.env` produksi (`APP_ENV=production`, `APP_DEBUG=false`), backup database, uji asap di URL produksi, bahan lomba.
- Jangan mengerjakan fitur di luar MVP tanpa persetujuan pemilik proyek. AI waste scanner **tidak** masuk MVP (lihat `docs/IMPLEMENTATION_PLAN.md` bagian 11).
- Perubahan skema harus lewat `database/schema.sql` (tambahan tabel/kolom) dan tetap kompatibel dengan data yang sudah ada. Jangan menambah `DROP`/`DELETE`. Total 19 tabel: Tahap 1 = 6, Tahap 2 = 1 (`waste_categories`), Tahap 3 = 7, Tahap 4 = 5 (`waste_banks`, `waste_bank_categories`, `waste_submissions`, `waste_submission_items`, `eco_point_transactions`). Tabel lama `waste_deposits` tidak ada di skema baru; pada database lama tabel itu menjadi arsip dan datanya dimigrasikan otomatis oleh installer ke `waste_submissions` + `waste_submission_items` (`legacy_deposit_id`).
- Data demo dipisah ke `database/seed_demo.sql` (sekolah, kelas, 6 akun, 8 pengajuan contoh dengan 9 item beserta buku besar poin; `eco_point_transactions.reference_type = 'waste_submission'`) dan hanya dijalankan dengan `php scripts/install.php --demo`. Installer default tidak membuat akun/data demo; `--demo` ditolak saat `APP_ENV=production`.
- Poin Eco hanya berasal dari pengajuan setoran berstatus `completed` untuk role `siswa` dan `masyarakat`: dihitung dari berat aktual yang diinput Admin × snapshot tarif `points_per_unit` per item, diberikan sekali dalam transaksi bersama pembaruan saldo dan unique index referensi. Kuis dan materi tidak memberikan poin.
- Header CSP saat ini: `style-src 'self' 'unsafe-inline'` (diperlukan komponen Bootstrap) dan `script-src 'self'` (tanpa inline script; semua JS di `public/assets/js/`).

## 10. Ringkasan Tahap 1 (selesai 23 Des 2026)

- **Database**: `database/schema.sql` (roles, schools, classes, users, login_attempts, audit_logs; FK + index), `database/seed.sql` (4 role), `database/seed_demo.sql` (2 sekolah demo, 4 kelas demo, 6 akun demo dengan `is_demo = 1`; hanya dengan `install.php --demo`).
- **Autentikasi**: registrasi (role dikunci `masyarakat`), login (rate limit 5 gagal/15 menit, pesan generik, `password_verify`, rehash otomatis), logout (POST + CSRF), audit log.
- **Session security**: cookie `HttpOnly`, `SameSite=Lax`, `Secure` di HTTPS, strict mode, ID diganti saat login/logout, idle timeout, status `is_active` dan role dicek ulang dari database setiap request; akun nonaktif langsung kehilangan sesi.
- **Otorisasi**: middleware `auth`, `role`, `guest`, `csrf`, `school`. Route `/guru/schools/{school}` hanya bisa dibuka guru pemilik sekolah (atau admin).
- **Route aktif (11 route)**: `/`, `/login` (GET, POST), `/register` (GET, POST), `/logout` (POST), `/dashboard`, `/admin/dashboard`, `/guru/dashboard`, `/guru/schools/{school}`, `/learner/dashboard`. Total rencana 65 route (lihat blueprint bagian 7).
- **Admin awal**: dibuat `scripts/install.php` dari `ADMIN_EMAIL` dan `ADMIN_PASSWORD` di `.env` (atau kata sandi acak yang ditampilkan satu kali). Tidak ada kata sandi admin di kode/seed.
- **Uji**: 5 file uji Tahap 1 (`ValidatorTest`, `CsrfTest`, `PasswordTest`, `SchemaTest`, `AuthFlowTest`). Setelah review Tahap 1: `php -l` 64 file bersih; `php tests/run.php` lulus 85 assertion dengan `--demo` (tanpa `--demo`: 73 lulus, 1 dilewati); uji HTTP end-to-end 41 pemeriksaan lulus; log error kosong. Total rencana 14 file uji (daftar di blueprint bagian 3 dan 8).
- **Review Tahap 1 (23 Des)**: seed demo dipisah ke `database/seed_demo.sql`; file statis built-in server dicek dengan `realpath`; query ganda saat login dihapus; query jumlah siswa per kelas disederhanakan; method/helper/config yang tidak dipakai dihapus. Rincian di blueprint bagian 12 nomor 5 dan plan bagian 15.
- **Dokumen**: revisi skema dan route Tahap 1 dicatat di `docs/PROJECT_BLUEPRINT.md` bagian 11; penajaman lupa kata sandi, poin quiz, daftar file uji, jumlah tabel/route, dan hasil review Tahap 1 dicatat di bagian 12. Ringkasan pelaksanaan ada di `docs/IMPLEMENTATION_PLAN.md` bagian 15.

## 12. Revisi Tahap 4 — Smart Waste Management & Digital Waste Bank (25 Desember 2026)

- **Tabel baru**: `waste_banks`, `waste_bank_categories` (kategori diterima + tarif poin per bank), `waste_submissions`, `waste_submission_items`; total skema 19 tabel. `eco_point_transactions` tetap dengan referensi `waste_submission` dan unique index `uq_point_tx_reference`.
- **Status**: `pending → approved` (admin mengisi berat aktual) → `completed` (admin menyelesaikan, poin diberikan sekali); `pending → rejected` (alasan 5–255 karakter). Status `completed`/`rejected` final.
- **Poin**: hanya role `siswa`/`masyarakat`; `Σ round(berat_aktual × snapshot points_per_unit)` per item; dihitung server dari data DB; saldo + buku besar dalam satu transaksi; rollback tidak mengubah saldo.
- **Role**: admin mengelola bank, kategori/tarif, verifikasi, laporan; guru hanya melihat pengajuan siswa sekolah sendiri (baca saja); siswa/masyarakat mengajukan dan hanya melihat pengajuan miliknya.
- **Route**: 80 route aktif, termasuk `/waste-banks`, `/waste-banks/{id}`, `/admin/waste-banks*`, `/admin/deposits/{id}/complete`.
- **Migrasi & demo**: data `waste_deposits` lama dimigrasikan otomatis oleh installer ke format baru tanpa mengubah saldo/buku besar lama; `seed_demo.sql` memuat 8 pengajuan + 9 item + 4 buku besar untuk instalasi fresh. `waste_deposits` hanya arsip di DB lama; tidak ada di skema baru.
- **Berkas lama dihapus**: `WasteDeposit.php`, `DepositService.php`, `DepositController.php`, `Admin/DepositController.php`.
- **Uji**: `php tests/run.php` → **517 lulus, 0 gagal, 0 dilewati**; uji HTTP end-to-end Tahap 4 revisi → 85 pemeriksaan lulus; log kosong.
