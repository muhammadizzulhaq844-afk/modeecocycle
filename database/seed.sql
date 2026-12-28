-- ============================================================
-- ECOCYCLE — Seed Data Dasar (Tahap 1 & Tahap 2)
-- Isi   : role (admin, guru, siswa, masyarakat) dan kategori sampah awal.
-- Catatan:
--   - Data demo (sekolah, kelas, akun demo) ada di database/seed_demo.sql
--     dan hanya dimuat dengan: php scripts/install.php --demo
--   - Akun admin TIDAK dibuat di sini. Akun admin dibuat oleh
--     scripts/install.php dari ADMIN_EMAIL dan ADMIN_PASSWORD di .env.
--   - File ini aman dijalankan ulang.
-- ============================================================

SET NAMES utf8mb4;

-- Role
INSERT INTO `roles` (`id`, `name`, `label`) VALUES
  (1, 'admin', 'Penerbit'),
  (2, 'guru', 'Guru'),
  (3, 'siswa', 'Pengguna'),
  (4, 'masyarakat', 'Pengguna'),
  (5, 'penerima', 'Penerima')
ON DUPLICATE KEY UPDATE `label` = VALUES(`label`);

-- Kategori sampah awal (konfigurasi dasar, bukan data demo/statistik).
-- Menggunakan slug sebagai kunci agar perubahan admin pada nama/poin/status tidak tertimpa saat dijalankan ulang.
INSERT INTO `waste_categories` (`name`, `slug`, `description`, `unit`, `eco_points_per_unit`, `is_active`) VALUES
  ('Organik', 'organik', 'Sisa makanan, daun kering, sayur, kulit buah, dan sampah yang mudah terurai.', 'kg', 2.00, 1),
  ('Plastik', 'plastik', 'Botol plastik PET, kemasan HDPE, gelas plastik bersih, dan kantong plastik daur ulang.', 'kg', 5.00, 1),
  ('Kertas', 'kertas', 'Koran, kardus, buku bekas, kertas HVS, dan karton kering.', 'kg', 3.00, 1),
  ('Logam', 'logam', 'Kaleng minuman, aluminium, besi, seng, dan potongan logam bersih.', 'kg', 10.00, 1),
  ('Kaca', 'kaca', 'Botol kaca, toples, dan wadah kaca bersih yang aman ditangani.', 'kg', 4.00, 1),
  ('B3', 'b3', 'Bahan berbahaya dan beracun seperti baterai, lampu neon, obat kedaluwarsa, dan kemasan aerosol.', 'item', 0.00, 1),
  ('Residu', 'residu', 'Sampah yang sulit didaur ulang seperti popok, tisu kotor, styrofoam, dan puntung rokok.', 'kg', 0.00, 1)
ON DUPLICATE KEY UPDATE `slug` = `slug`;

-- Bank sampah awal (konfigurasi dasar, bukan data demo/transaksi).
-- Kunci slug: perubahan admin pada nama/alamat/status tidak tertimpa saat seed dijalankan ulang.
INSERT INTO `waste_banks` (`name`, `slug`, `address`, `city`, `phone`, `operating_hours`, `description`, `is_active`, `is_demo`) VALUES
  ('Bank Sampah Induk ECOCYCLE', 'bank-sampah-induk', 'Jl. Lingkungan Hijau No. 1', 'Kota Hijau', '0220000001', 'Senin-Sabtu, 08.00-16.00', 'Pusat pengumpulan sampah pilah untuk siswa dan masyarakat umum.', 1, 0),
  ('Bank Sampah Sekolah', 'bank-sampah-sekolah', 'Kompleks Sekolah ECOCYCLE', 'Kota Hijau', '0220000002', 'Senin-Jumat, 07.00-14.00', 'Bank sampah di lingkungan sekolah untuk setoran siswa.', 1, 0),
  ('Bank Sampah Komunitas Peduli', 'bank-sampah-komunitas', 'Balai Warga RW 05', 'Kota Hijau', '0220000003', 'Sabtu-Minggu, 08.00-12.00', 'Bank sampah warga untuk sampah rumah tangga.', 1, 0)
ON DUPLICATE KEY UPDATE `slug` = `slug`;

-- Kategori yang diterima tiap bank sampah beserta tarif poin per satuan (per kg untuk kategori kg).
-- Tarif di sini yang dipakai untuk pengajuan setoran baru; admin dapat mengubahnya di menu Bank Sampah.
-- Tidak menimpa tarif/status yang sudah diubah admin saat seed dijalankan ulang.
INSERT INTO `waste_bank_categories` (`bank_id`, `category_id`, `eco_points_per_unit`, `is_active`)
SELECT b.id, c.id, t.rate, 1
FROM (
  SELECT 'bank-sampah-induk' AS bank_slug, 'organik' AS category_slug, 3.00 AS rate
  UNION ALL SELECT 'bank-sampah-induk', 'plastik', 10.00
  UNION ALL SELECT 'bank-sampah-induk', 'kertas', 6.00
  UNION ALL SELECT 'bank-sampah-induk', 'logam', 15.00
  UNION ALL SELECT 'bank-sampah-induk', 'kaca', 5.00
  UNION ALL SELECT 'bank-sampah-induk', 'residu', 0.00
  UNION ALL SELECT 'bank-sampah-sekolah', 'organik', 4.00
  UNION ALL SELECT 'bank-sampah-sekolah', 'plastik', 12.00
  UNION ALL SELECT 'bank-sampah-sekolah', 'kertas', 7.00
  UNION ALL SELECT 'bank-sampah-sekolah', 'residu', 0.00
  UNION ALL SELECT 'bank-sampah-komunitas', 'organik', 3.00
  UNION ALL SELECT 'bank-sampah-komunitas', 'plastik', 9.00
  UNION ALL SELECT 'bank-sampah-komunitas', 'kertas', 5.00
  UNION ALL SELECT 'bank-sampah-komunitas', 'logam', 14.00
  UNION ALL SELECT 'bank-sampah-komunitas', 'kaca', 6.00
  UNION ALL SELECT 'bank-sampah-komunitas', 'residu', 0.00
) AS t
JOIN `waste_banks` b ON b.slug = t.bank_slug
JOIN `waste_categories` c ON c.slug = t.category_slug
ON DUPLICATE KEY UPDATE `bank_id` = VALUES(`bank_id`);
