# ECOCYCLE — Smart Waste Management & Environmental Education Platform

ECOCYCLE adalah web application PHP Native + MySQL (PDO) untuk pendidikan lingkungan dan pengelolaan sampah (bank sampah digital). Proyek kompetisi Traspac Competition 2027.

Dokumen acuan: `GEMINI.md`, `docs/PROJECT_BLUEPRINT.md`, `docs/IMPLEMENTATION_PLAN.md`.

## Status implementasi (25 Desember 2026)

Tahap 1–6 selesai diimplementasikan dan diuji runtime (PHP 8.3.38 + MariaDB 10.11):

- **Tahap 1**: fondasi modular, router, middleware, session aman, CSRF, autentikasi, registrasi, RBAC, layout Bootstrap lokal, installer CLI.
- **Tahap 2**: manajemen pengguna admin (tambah, edit, toggle aktif, reset kata sandi), profil & ganti kata sandi, kategori sampah, kolom `users.session_version`.
- **Tahap 3**: materi edukasi (7 modul awal), kuis pilihan ganda, pembahasan jawaban, progres belajar, monitoring siswa oleh guru. Sesuai keputusan pemilik proyek, kuis tidak memberikan poin Eco.
- **Tahap 4 (revisi Smart Waste Management & Digital Waste Bank)**: daftar & detail bank sampah, kategori yang diterima tiap bank + tarif poin per satuan, pengajuan setoran multi-item dengan foto opsional, alur status `pending → approved → completed` atau `pending → rejected`, verifikasi berat aktual oleh admin, poin Eco otomatis masuk buku besar `eco_point_transactions` dan saldo pengguna.
- **Tahap 5**: dashboard nyata per role, analitik lingkungan admin (filter tanggal + opsi data demo), audit log admin, monitoring pengajuan setoran siswa oleh guru.
- **Tahap 6**: hardening keamanan, header keamanan, data demo (`is_demo = 1`), `SecurityAccessTest`, README.

**Tahap 7 (rilis)**: persiapan lokal selesai — uji mode produksi lokal (`APP_ENV=production`, `APP_DEBUG=false`), `scripts/backup.php` (backup `.sql`, sudah diuji restore ke database kosong), panduan deploy, uji asap, dan bahan lomba di `docs/RELEASE.md`. Deploy ke hosting, `.env` produksi, dan uji asap di URL produksi belum dilakukan.

**Restrukturisasi role, koin, dan kuis (27 Des 2026):**
- Pendaftaran 3 pilihan: **Pengguna** (role `masyarakat`), **Penanggulangan** (pilih Guru atau Penerima), **Penerbit** (role `admin`).
- **Penerbit** hanya melihat data (pengguna, penerima, setoran, penarikan koin); tidak dapat memberi koin. Route verifikasi admin dihapus.
- **Penerima** (data lama `waste_banks` dimigrasikan menjadi akun penerima) mengisi profil (nama, WA, KTP, lokasi, tarif koin, minimum tarik) saat pertama masuk, mengatur kategori & tarif koin, serta menyetujui/menolak/menyelesaikan setoran dan memberi koin.
- Koin dicatat per penerima (`penerima_coin_balances`); koin dari penerima A hanya dapat ditarik di penerima A. Pengguna/Guru mengajukan penarikan; Penerima menyetujui lalu membayar via Midtrans Iris (atau menandai transfer manual bila API key kosong), atau menolak dengan pengembalian koin.
- Guru dapat menyetor sampah, membuat kuis dari nol (soal, opsi, jawaban benar, gambar) dengan kode akses 6 karakter; semua pengguna bergabung lewat `/quiz/join` dengan kode.
- Monitoring sekolah/kelas dihapus dari menu (tabel dan route arsip tetap ada).

Total: **22 tabel** di `database/schema.sql` (MySQL) dan `database/postgres/schema.sql` (PostgreSQL/Supabase), **111 route aktif**, **14 file uji** (6 unit, 8 integrasi) + runner. Database yang sebelumnya memakai Tahap 4 versi awal masih menyimpan tabel arsip `waste_deposits` (tidak dipakai runtime); datanya dimigrasikan otomatis oleh installer ke format baru.

## Kebutuhan

- PHP >= 8.1 dengan ekstensi `pdo_pgsql` (untuk Supabase/PostgreSQL) atau `pdo_mysql` (untuk MySQL/MariaDB lokal), `mbstring`, `fileinfo`, `openssl`
- PostgreSQL >= 14 (Supabase) atau MySQL >= 8.0 / MariaDB >= 10.4 (driver lama, `DB_DRIVER=mysql`)
- Apache dengan `mod_rewrite` (XAMPP/Laragon) **atau** PHP built-in server

## Instalasi

### 1. Siapkan environment

```bash
cp .env.example .env
```

Edit `.env`:

| Variabel | Keterangan |
|---|---|
| `APP_URL` | Alamat aplikasi. Built-in server: `http://127.0.0.1:8000`. Apache di subfolder: `http://localhost/ecocycle/public` |
| `APP_DEBUG` | `true` untuk lokal, `false` untuk produksi |
| `APP_ENV` | `local` atau `production` (`--demo` ditolak saat `production`) |
| `DB_DRIVER` | `pgsql` (default, Supabase/PostgreSQL) atau `mysql` (MySQL/MariaDB lokal) |
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | Kredensial database. Supabase: host pooler, port 5432, `DB_NAME=postgres`, `DB_USER=postgres.<project-ref>` |
| `DB_SSLMODE` | Mode SSL PostgreSQL (default `require`, wajib untuk Supabase) |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | Akun admin awal. Jika `ADMIN_PASSWORD` kosong, installer membuat kata sandi acak dan menampilkannya satu kali |
| `SESSION_IDLE_MINUTES` | Batas waktu sesi tanpa aktivitas (default 60) |
| `LOGIN_MAX_ATTEMPTS`, `LOGIN_DECAY_MINUTES` | Pembatasan percobaan login (default 5 kali per 15 menit) |
| `MIDTRANS_IRIS_API_KEY`, `MIDTRANS_IRIS_CREATOR_KEY`, `MIDTRANS_IRIS_APPROVER_KEY` | Kunci Midtrans Iris untuk pembayaran penarikan koin penerima (opsional; kosong = transfer manual) |
| `MIDTRANS_IRIS_BASE_URL`, `MIDTRANS_IRIS_PAYOUT_PATH`, `MIDTRANS_IRIS_APPROVE_PATH` | Endpoint Midtrans Iris (default `https://api.midtrans.com`, `/v2/payouts`, `/v2/payouts/approve`) |

### 2. Buat database dan isi data

```bash
php scripts/install.php            # instalasi bersih (tanpa akun/data demo)
php scripts/install.php --demo     # instalasi + data demo untuk lokal/presentasi
```

Perintah ini: untuk MySQL membuat database `DB_NAME` jika belum ada; untuk PostgreSQL/Supabase memakai database yang sudah ada. Lalu menjalankan schema (`database/postgres/schema.sql` untuk `pgsql`, `database/schema.sql` untuk `mysql`; 22 tabel, aman diulang), seed (`database/postgres/seed.sql` atau `database/seed.sql`) berisi (5 role: admin/Penerbit, guru, siswa, masyarakat/Pengguna, penerima; 7 kategori sampah awal, 3 bank sampah dengan 16 mapping kategori & tarif), upgrade kolom/constraint baru secara idempoten, memigrasikan bank sampah lama menjadi akun penerima (`waste_banks.owner_user_id`), mengisi profil penerima & saldo koin per penerima (`penerima_coin_balances`), memigrasikan data `waste_deposits` lama (bila tabel arsip ada) ke `waste_submissions` + `waste_submission_items`, membuat akun admin dari `.env`, dan memuat 7 materi + 7 kuis edukasi awal. Data demo hanya dimuat dengan `--demo`. Installer menolak `--demo` saat `APP_ENV=production`.

**Migrasi dari Tahap 4 versi awal:** installer mendeteksi tabel `waste_deposits`, memindahkan setiap baris ke `waste_submissions` (bank `bank-sampah-induk`, satu item per setoran, `legacy_deposit_id` terisi) tanpa mengubah saldo atau buku besar lama. Jika pengajuan demo hasil migrasi sudah ada, `seed_demo.sql` tidak menambah pengajuan/poin demo baru sehingga data dan saldo lama tetap utuh. Tabel `waste_deposits` dibiarkan sebagai arsip dan tidak dipakai aplikasi.

**Instalasi manual (Supabase SQL Editor):** jalankan `database/postgres/schema.sql`, `database/postgres/seed.sql`, opsional `database/postgres/seed_demo.sql`, lalu jalankan `php scripts/install.php --admin-only` dengan `DB_DRIVER=pgsql` dan kredensial Supabase. Untuk MySQL/phpMyAdmin: buat database `utf8mb4_unicode_ci`, impor `database/schema.sql`, `database/seed.sql`, opsional `database/seed_demo.sql`, lalu jalankan `php scripts/install.php --admin-only` dengan `DB_DRIVER=mysql`. Materi/kuis awal dibuat oleh installer; jika tidak bisa CLI, minta hosting menyediakan akses CLI.

### 3. Jalankan aplikasi

**A. PHP built-in server:**

```bash
php -S 127.0.0.1:8000 -t public public/index.php
```

**B. XAMPP/Laragon (Apache):**

Arahkan document root virtual host ke folder `public/`, atau akses `http://localhost/ecocycle/public/`. Atur `APP_URL` sesuai alamat tersebut. Jika `mod_rewrite` tidak aktif, gunakan `index.php?r=/login`.

Folder `public/uploads` (dan subfolder `deposits`) dan `storage/logs` harus dapat ditulis oleh web server.

### 4. Akun demo

Dibuat oleh `database/seed_demo.sql`, semua bertanda `is_demo = 1` (tidak dihitung di statistik default). Dimuat hanya dengan `php scripts/install.php --demo`. Jangan dimuat di produksi.

| Email | Kata sandi | Role | Sekolah |
|---|---|---|---|
| `guru1@demo.ecocycle.test` | `GuruDemo123!` | Guru | SMA Demo Nusantara |
| `guru2@demo.ecocycle.test` | `GuruDemo123!` | Guru | SMP Demo Nusantara |
| `siswa1@demo.ecocycle.test` | `SiswaDemo123!` | Siswa (X IPA 1) | SMA Demo Nusantara |
| `siswa2@demo.ecocycle.test` | `SiswaDemo123!` | Siswa (X IPA 2) | SMA Demo Nusantara |
| `siswa3@demo.ecocycle.test` | `SiswaDemo123!` | Siswa (VIII A) | SMP Demo Nusantara |
| `warga1@demo.ecocycle.test` | `WargaDemo123!` | Pengguna (masyarakat) | - |
| `penerima1@demo.ecocycle.test` | `PenerimaDemo123!` | Penerima (Bank Sampah Induk) | - |
| `penerima2@demo.ecocycle.test` | `PenerimaDemo123!` | Penerima (Bank Sampah Sekolah) | - |
| `penerima3@demo.ecocycle.test` | `PenerimaDemo123!` | Penerima (Bank Sampah Komunitas) | - |

Data demo fresh berisi 8 pengajuan setoran contoh (4 `completed`, 2 `pending`, 2 `rejected`, satu di antaranya multi-item; total 9 item) beserta buku besar poin yang sesuai. Saldo demo fresh: siswa1 = 29, siswa2 = 29, siswa3 = 22, warga1 = 12 (total 92). Database lama hasil migrasi mempertahankan saldo aslinya (contoh di DB pengembangan: siswa1 = 13, siswa2 = 9, siswa3 = 15, warga1 = 8). Akun admin memakai `ADMIN_EMAIL` dan `ADMIN_PASSWORD` dari `.env`.

## Route yang tersedia (111 route)

| Area | Method & Path | Akses |
|---|---|---|
| Publik | GET `/`, GET+POST `/login`, GET+POST `/register` | Publik/tamu |
| Umum | POST `/logout`, GET `/dashboard`, GET+POST `/profile`, POST `/profile/password` | Login |
| Edukasi | GET `/materials`, GET `/materials/{slug}`, POST `/materials/{id}/complete` | Login (admin/guru/penerima pratinjau) |
| Kuis | GET+POST `/quiz/join`, GET `/quizzes/{id}`, POST `/quizzes/{id}/attempts`, GET `/attempts/{id}`, POST `/attempts/{id}/submit`, GET `/attempts/{id}/result` | Login (pemilik attempt) |
| Lokasi penerimaan | GET `/waste-banks`, GET `/waste-banks/{id}` | Login (semua role) |
| Pengguna & Guru | GET `/learner/dashboard` (Pengguna), GET `/progress` (Pengguna), GET `/waste-bank`, POST `/withdrawals`, GET `/deposits`, GET `/deposits/create`, POST `/deposits`, GET `/deposits/{id}` | Siswa, masyarakat (Pengguna) & guru |
| Penerima | GET+POST `/penerima/profil`, GET `/penerima/dashboard`, `/penerima/deposits*` (daftar, detail, approve/reject/complete), GET+POST `/penerima/kategori`, GET `/penerima/withdrawals`, POST `/penerima/withdrawals/{id}/approve`, `/manual-paid`, `/reject` | Penerima (profil wajib lengkap) |
| Guru — kuis | GET `/guru/dashboard`, `/guru/quizzes*` (daftar, buat, edit, toggle, soal, edit/hapus soal, hasil) | Guru (hanya kuis milik sendiri) |
| Guru — arsip | `/guru/students`, `/guru/students/{id}`, `/guru/deposits`, `/guru/schools/{school}` | Guru (tidak tampil di menu) |
| Penerbit — data | GET `/admin/dashboard`, `/admin/users*` (kelola akun), `/admin/waste-categories*`, `/admin/waste-banks*`, `/admin/materials*`, `/admin/quizzes*` + `/admin/questions*`, `/admin/analytics`, `/admin/reports`, `/admin/reports/export`, `/admin/audit-logs`, `/admin/schools`, GET `/admin/deposits`, GET `/admin/deposits/{id}`, GET `/admin/penerima`, GET `/admin/penerima/{id}`, GET `/admin/withdrawals` | Penerbit (admin); setoran & penarikan hanya baca |

## Pengujian

```bash
php tests/run.php
```

- Uji unit (6): `ValidatorTest`, `CsrfTest`, `PasswordTest`, `HtmlSanitizerTest`, `QuizScoringTest`, `PointFormulaTest`.
- Uji integrasi (8, butuh database hidup): `SchemaTest`, `AuthFlowTest`, `UserManagementTest`, `PasswordResetTest`, `LearningQuizTest`, `DepositFlowTest`, `AnalyticsTest`, `SecurityAccessTest`.
- Hasil terakhir (27 Des 2026, PHP 8.3.38 + MariaDB 10.11, dengan `--demo`): **523 assertion lulus, 0 gagal, 0 dilewati** (termasuk uji koin per penerima, verifikasi oleh penerima, admin tidak dapat memberi koin, dan route penerima).
- Uji HTTP end-to-end (server lokal, Tahap 4 revisi): **85 pemeriksaan lulus** (bank sampah, kategori & tarif, pengajuan multi-item, validasi berat/kategori, IDOR, guru 403, approve berat aktual, complete + poin sekali, reject tanpa poin, halaman & log bersih).
- Instalasi fresh (`--demo`) diuji terpisah: 19 tabel, 8 pengajuan, 9 item, 4 baris buku besar, saldo 29/29/22/12; instalasi ulang tidak membuat data ganda.

Uji manual yang disarankan (setelah restrukturisasi role):

1. `/register` → pilih **Penanggulangan → Penerima** → daftar → login → dipaksa ke `/penerima/profil` → isi nama, WA, KTP, lokasi, tarif koin, minimum tarik → dashboard penerima tampil.
2. Login `penerima1` → `/penerima/kategori` → atur tarif koin per kategori; `/penerima/deposits` → setujui (isi berat aktual) → selesaikan → koin masuk ke saldo pengaju untuk penerima tersebut.
3. Login `siswa1` → `/deposits/create` → pilih penerima tujuan → kirim; `/waste-bank` → tampil saldo per penerima → ajukan penarikan → login `penerima1` → `/penerima/withdrawals` → setujui → tanpa API key Midtrans, tandai **Sudah Transfer**; atau tolak → koin kembali.
4. Login `guru1` → `/guru/quizzes` → buat kuis → tambah soal (opsional gambar) → kode akses 6 karakter tampil → login pengguna → `/quiz/join` → masukkan kode → kerjakan.
5. Login admin (Penerbit) → `/admin/penerima`, `/admin/withdrawals`, `/admin/deposits` hanya tampilan baca; tidak ada tombol memberi koin. Buka route lama `POST /admin/deposits/{id}/approve` → 404.
6. Akses lintas role (siswa → `/admin/users`, guru → `/penerima/deposits`) → 403; POST tanpa token → 403.

## Keamanan yang diterapkan

- PDO prepared statement di semua query aplikasi; tidak ada nama tabel/kolom dari input.
- `password_hash()` / `password_verify()` (bcrypt), rehash otomatis; reset/ganti kata sandi menaikkan `users.session_version` sehingga semua sesi lama batal.
- Session: ID diganti saat login/logout, cookie `HttpOnly`, `SameSite=Lax`, `Secure` di HTTPS, strict mode, idle timeout, status `is_active` dicek ulang tiap request.
- CSRF: token 32 byte per sesi, diverifikasi `hash_equals()` untuk semua POST.
- Otorisasi server: middleware `auth`, `role`, `guest`, `csrf`, `school`; cek kepemilikan pengajuan setoran & attempt (IDOR); admin tidak bisa menonaktifkan/menurunkan role dirinya sendiri.
- Validasi server lewat `Validator`; upload gambar divalidasi MIME `finfo` (JPG/PNG/WEBP, maks 2 MB), nama acak, folder `uploads` menolak eksekusi skrip.
- Koin hanya diberikan oleh **Penerima tujuan** kepada role `siswa`/`masyarakat`/`pengguna`/`guru`; admin (Penerbit) dan penerima tidak dapat menerima koin. Dihitung dari berat aktual input penerima (bukan browser) × snapshot tarif per item; transisi status divalidasi dalam transaksi (`pending → approved → completed`/`rejected`); verifikasi ganda dicegah `FOR UPDATE` + pengecekan buku besar + unique index `uq_point_tx_reference`; rollback tidak mengubah saldo dan buku besar. Saldo per penerima di `penerima_coin_balances`; penarikan memotong koin saat pengajuan dan mengembalikannya saat ditolak (`withdrawal_refund`).
- Middleware `penerima_profile` memaksa penerima melengkapi profil sebelum memakai menu penerima.
- Header keamanan: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, CSP (`script-src 'self'`, tanpa inline script).
- Audit log untuk login, registrasi, perubahan pengguna, reset kata sandi, verifikasi/penolakan/penyelesaian pengajuan, pengelolaan bank sampah & tarif, dan aksi admin lain.
- Data demo dipisah di `database/seed_demo.sql`; installer default tidak membuat akun demo dan `--demo` ditolak saat `APP_ENV=production`.
- Rahasia hanya di `.env` (masuk `.gitignore`).

## Struktur folder

```
app/
  Controllers/   Auth, Profile, Material, Quiz, Attempt, Progress, Bank, Submission, Wallet, Withdrawal, Home, Dashboard, Error,
                 Admin/ (Dashboard, User, WasteCategory, WasteBank, Module, Quiz, Submission, Analytics, AuditLog, Report, School, Penerima, Withdrawal),
                 Guru/ (Dashboard, Quiz, School, Student), Penerima/ (Dashboard, Profile, Category, Deposit, Withdrawal), Learner/ (Dashboard)
  Core/          Router, Request, Response, View, Database, Session, Auth, Env, Config, HttpException
  Helpers/       functions.php, Validator, Csrf, Upload, HtmlSanitizer
  Middleware/    Auth, Role, Guest, Csrf, School, PenerimaProfile
  Models/        Role, User, School, SchoolClass, WasteCategory, WasteBank, WasteBankCategory, WasteSubmission,
                 WasteSubmissionItem, EcoPointTransaction, LoginAttempt, AuditLog, LearningModule, Quiz, Question,
                 Option, QuizAttempt, QuizAttemptAnswer, LearningProgress, PenerimaProfile, CoinBalance, Withdrawal
  Services/      AuthService, AuditService, PointService, SubmissionService, WithdrawalService, MidtransService, QuizService, ProgressService, AnalyticsService
  Views/         layouts, partials, home, auth, errors, admin, guru, penerima, learner, profile
config/          app.php, database.php, security.php, midtrans.php
database/        schema.sql, seed.sql, seed_demo.sql, education_data.php
public/          index.php, .htaccess, assets/, uploads/
routes/          web.php
scripts/         install.php, backup.php
storage/logs/    storage/backups/ (backup lokal, tidak diunggah)
tests/           run.php, TestCase.php, Unit/, Integration/
```

## Pemecahan masalah

| Gejala | Penyebab umum | Solusi |
|---|---|---|
| Halaman 500 semua | `.env` belum dibuat atau database belum diinstal | Salin `.env`, jalankan `php scripts/install.php` |
| "Koneksi database gagal" | Kredensial atau MySQL mati | Cek `DB_*` di `.env`; pastikan MySQL berjalan |
| Tampilan tanpa CSS | `APP_URL` tidak cocok dengan alamat di browser | Samakan `APP_URL` dengan alamat yang dibuka |
| Link 404 di Apache | `mod_rewrite` mati | Aktifkan `mod_rewrite`, atau pakai `index.php?r=/login` |
| Foto pengajuan gagal diunggah | Folder tidak dapat ditulis / ukuran > 2 MB | Pastikan `public/uploads/deposits` dapat ditulis; kompres foto |
| Tabel tidak lengkap setelah update | Database lama belum menjalankan skema terbaru | Jalankan `php scripts/install.php` (aman diulang, tanpa menghapus data) |
| Setoran lama tidak muncul di menu pengajuan | Database masih memakai tabel lama `waste_deposits` | Jalankan `php scripts/install.php`; data dimigrasikan otomatis ke `waste_submissions` |
| Sesi langsung habis | Zona waktu/sesi hosting | Cek `SESSION_IDLE_MINUTES`, pastikan folder session PHP dapat ditulis |
#   t h i s - e c o c y c l e - u b a y  
 