# ECOCYCLE — Panduan Rilis (Tahap 7)

Status per 25 Desember 2026: **persiapan rilis lokal selesai, deploy ke hosting belum dilakukan** (menunggu akses hosting/kredensial).

## 1. Yang sudah diuji lokal

- Mode produksi lokal (`APP_ENV=production`, `APP_DEBUG=false`): landing 200, login 200, halaman tidak ada → 404 tanpa stack trace, `/admin/dashboard` tanpa sesi → 302 ke login, header keamanan (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Content-Security-Policy`) lengkap, `storage/logs/app.log` kosong.
- `php scripts/install.php --demo` dengan `APP_ENV=production` ditolak (`GAGAL: Data demo ditolak saat APP_ENV=production.`) dan tidak membuat database.
- Backup: `php scripts/backup.php` menghasilkan `storage/backups/ecocycle-YYYYmmdd-His.sql`; file diimpor ke database kosong berhasil (20 tabel termasuk arsip `waste_deposits`, 8 pengajuan, 4 buku besar, 7 pengguna).
- Uji HTTP halaman utama admin, guru, siswa (28 pemeriksaan) lulus; analitik dengan data demo menampilkan total poin 45 dan banner "Termasuk data demo".

## 2. Checklist sebelum deploy

1. Kata sandi admin produksi kuat (ganti `ADMIN_EMAIL` / `ADMIN_PASSWORD` di `.env` hosting; jangan pakai nilai lokal).
2. `.env` produksi:
   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://domain-anda
   ```
   Isi `DB_*` sesuai hosting. File `.env` tidak boleh ikut diarsipkan/commit.
3. Folder dapat ditulis web server: `public/uploads/deposits`, `public/uploads/modules`, `storage/logs`.
4. `mod_rewrite` aktif dan document root mengarah ke `public/`; alternatif fallback `index.php?r=/login`.
5. Jangan memuat `seed_demo.sql` di produksi; hanya `schema.sql` + `seed.sql` (+ `php scripts/install.php --admin-only` untuk akun admin dan materi/kuis awal).
6. Backup database lokal sudah disimpan dan disalin ke tempat lain (`storage/backups/` tidak perlu diunggah).

## 3. Langkah deploy (hosting dengan Apache + PHP >= 8.1 + MySQL/MariaDB)

1. Unggah isi proyek ke hosting; arahkan document root ke `public/`.
2. Buat database `utf8mb4_unicode_ci`, impor `database/schema.sql` dan `database/seed.sql`.
3. Jalankan `php scripts/install.php --admin-only` (membuat akun admin dari `.env` dan materi/kuis awal). Jika CLI tidak tersedia, minta hosting menyediakan CLI; impor manual saja tidak membuat materi/kuis awal.
4. Isi `.env` produksi seperti bagian 2. Pastikan `APP_DEBUG=false`.
5. Hapus/cek: `storage/backups`, `storage/logs/app.log`, file `.tmp*` tidak ikut terunggah.

## 4. Backup dan restore

```bash
php scripts/backup.php                     # ke storage/backups/ecocycle-YYYYmmdd-His.sql
php scripts/backup.php --out=nama-file.sql # lokasi lain
```

Restore ke database kosong:

```bash
mysql -u USER -p -e "CREATE DATABASE nama_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u USER -p nama_db < storage/backups/ecocycle-YYYYmmdd-His.sql
```

## 5. Uji asap di URL produksi

1. Buka landing, login admin, jalankan satu siklus: buat akun → login siswa → ajukan setoran di bank sampah → admin setujui (berat aktual) → selesaikan → cek saldo & buku besar → cek analitik dan audit log.
2. Login guru → `/guru/students`, `/guru/deposits` (hanya sekolah sendiri, hanya baca).
3. Login siswa → buka materi, kerjakan kuis, lihat progres.
4. Cek upload foto tampil di hosting.
5. Buka URL acak (404), akses `/admin/dashboard` sebagai siswa (403); pastikan tidak ada stack trace.
6. Cek `storage/logs/app.log` tidak berisi error.
7. Impor file backup ke database kosong dan pastikan jumlah data sama.

## 6. Bahan lomba

**Akun demo (hanya jika `--demo` dimuat di lokal/presentasi):**

| Email | Kata sandi | Role |
|---|---|---|
| `admin@ecocycle.test` (dari `.env`) | `AdminEco123!` (dari `.env`) | Admin |
| `guru1@demo.ecocycle.test` | `GuruDemo123!` | Guru |
| `siswa1@demo.ecocycle.test` | `SiswaDemo123!` | Siswa |
| `warga1@demo.ecocycle.test` | `WargaDemo123!` | Masyarakat |

**Ringkasan fitur:** bank sampah digital (pengajuan setoran multi-item, tarif poin per bank-kategori, verifikasi berat aktual, poin Eco otomatis dan buku besar), edukasi lingkungan (materi, kuis, progres), dashboard & analitik nyata per role, monitoring guru, manajemen pengguna/kategori/konten, audit log.

**Teknologi:** PHP 8.3 native (tanpa framework backend), MySQL/MariaDB via PDO prepared statement, Bootstrap 5 lokal, JavaScript lokal, Chart/grafik CSS, arsitektur MVC modular dengan router dan middleware.

**Keamanan:** CSRF token semua POST, RBAC + cek kepemilikan (IDOR), hash kata sandi bcrypt + `session_version`, rate limit login, session aman + idle timeout, validasi upload gambar, header CSP & keamanan, transaksi database untuk poin (cegah poin ganda dengan unique index `uq_point_tx_reference`), audit log aksi admin, pemisahan data demo (`is_demo`) dari statistik default.
