-- ============================================================
-- ECOCYCLE — Seed Data Demo (opsional, khusus lokal/presentasi)
-- Isi   : 2 sekolah demo, 4 kelas demo, 6 akun demo, 8 pengajuan setoran demo
--         (4 completed, 2 pending, 2 rejected) beserta item dan buku besar poin.
-- Catatan:
--   - JANGAN dimuat di produksi. Installer menolak --demo saat APP_ENV=production.
--   - Muat dengan: php scripts/install.php --demo
--     atau impor manual setelah schema.sql dan seed.sql.
--   - Semua data demo ditandai is_demo = 1 dan tidak dihitung di statistik default.
--   - File ini aman dijalankan ulang (guard data demo + ON DUPLICATE KEY UPDATE).
--   - Akun admin TIDAK dibuat di sini (dibuat scripts/install.php).
--   - Kata sandi akun demo (hanya untuk demo/lokal):
--       guru1@demo.ecocycle.test   : GuruDemo123!
--       guru2@demo.ecocycle.test   : GuruDemo123!
--       siswa1@demo.ecocycle.test  : SiswaDemo123!
--       siswa2@demo.ecocycle.test  : SiswaDemo123!
--       siswa3@demo.ecocycle.test  : SiswaDemo123!
--       warga1@demo.ecocycle.test  : WargaDemo123!
-- ============================================================

SET NAMES utf8mb4;

-- Sekolah demo
INSERT INTO `schools` (`id`, `name`, `npsn`, `address`, `phone`, `email`, `is_demo`) VALUES
  (1, 'SMA Demo Nusantara', '99000001', 'Jl. Pendidikan No. 1, Kota Demo', '0210000001', 'sma@demo.ecocycle.test', 1),
  (2, 'SMP Demo Nusantara', '99000002', 'Jl. Lingkungan No. 2, Kota Demo', '0210000002', 'smp@demo.ecocycle.test', 1)
ON DUPLICATE KEY UPDATE
  `name` = VALUES(`name`),
  `address` = VALUES(`address`),
  `is_demo` = VALUES(`is_demo`);

-- Kelas demo
INSERT INTO `classes` (`id`, `school_id`, `name`, `is_demo`) VALUES
  (1, 1, 'X IPA 1', 1),
  (2, 1, 'X IPA 2', 1),
  (3, 2, 'VIII A', 1),
  (4, 2, 'VIII B', 1)
ON DUPLICATE KEY UPDATE
  `name` = VALUES(`name`),
  `school_id` = VALUES(`school_id`),
  `is_demo` = VALUES(`is_demo`);

-- Akun demo (password_hash memakai bcrypt / PASSWORD_DEFAULT)
INSERT INTO `users` (`role_id`, `school_id`, `class_id`, `name`, `email`, `password_hash`, `phone`, `eco_points_balance`, `is_active`, `is_demo`) VALUES
  (2, 1, NULL, 'Guru Demo Satu', 'guru1@demo.ecocycle.test', '$2y$10$9eq1jPxW3Z2bPKlyWCbJhOgr0uCLgI29.F7g2YVAlCto1hk5MW76e', '081200000001', 0, 1, 1),
  (2, 2, NULL, 'Guru Demo Dua', 'guru2@demo.ecocycle.test', '$2y$10$9eq1jPxW3Z2bPKlyWCbJhOgr0uCLgI29.F7g2YVAlCto1hk5MW76e', '081200000002', 0, 1, 1),
  (3, 1, 1, 'Siswa Demo Satu', 'siswa1@demo.ecocycle.test', '$2y$10$BcxsPi/l1J6MT3bLqIGlTuPcOu2OqmBv5ESdGGRLtWL44xoIo1aVi', '081200000003', 0, 1, 1),
  (3, 1, 2, 'Siswa Demo Dua', 'siswa2@demo.ecocycle.test', '$2y$10$BcxsPi/l1J6MT3bLqIGlTuPcOu2OqmBv5ESdGGRLtWL44xoIo1aVi', '081200000004', 0, 1, 1),
  (3, 2, 3, 'Siswa Demo Tiga', 'siswa3@demo.ecocycle.test', '$2y$10$BcxsPi/l1J6MT3bLqIGlTuPcOu2OqmBv5ESdGGRLtWL44xoIo1aVi', '081200000005', 0, 1, 1),
  (4, NULL, NULL, 'Warga Demo', 'warga1@demo.ecocycle.test', '$2y$10$0bo1.ACcnfrUJWRFQK79cubnuPpNNwlNUNuvm9H0FctJ0PBeuMj2y', '081200000006', 0, 1, 1)
ON DUPLICATE KEY UPDATE
  `name` = VALUES(`name`),
  `role_id` = VALUES(`role_id`),
  `school_id` = VALUES(`school_id`),
  `class_id` = VALUES(`class_id`),
  `is_demo` = VALUES(`is_demo`);

-- Pengajuan setoran demo: 4 selesai (completed), 2 menunggu (pending), 2 ditolak (rejected).
-- Memakai bank dan kategori dasar dari seed.sql. Hanya dimuat jika belum ada pengajuan demo.
INSERT INTO `waste_submissions`
  (`user_id`, `bank_id`, `status`, `estimated_points`, `points_awarded`, `note`, `photo_path`,
   `rejection_reason`, `verified_by`, `verified_at`, `completed_by`, `completed_at`, `is_demo`, `created_at`)
SELECT u.id, b.id, t.status, 0, 0, t.note, NULL, t.reason, NULL,
       CASE WHEN t.status IN ('completed', 'rejected')
            THEN DATE_ADD(DATE_SUB(NOW(), INTERVAL t.days_ago DAY), INTERVAL 1 DAY) END,
       NULL,
       CASE WHEN t.status = 'completed'
            THEN DATE_ADD(DATE_SUB(NOW(), INTERVAL t.days_ago DAY), INTERVAL 1 DAY) END,
       1, DATE_SUB(NOW(), INTERVAL t.days_ago DAY)
FROM (
  SELECT 'siswa1@demo.ecocycle.test' AS email, 'bank-sampah-sekolah' AS bank_slug,
         'Setoran demo: botol plastik bersih' AS note, 'completed' AS status, NULL AS reason, 1 AS days_ago
  UNION ALL SELECT 'siswa2@demo.ecocycle.test', 'bank-sampah-sekolah', 'Setoran demo: kardus dan botol plastik', 'completed', NULL, 2
  UNION ALL SELECT 'siswa3@demo.ecocycle.test', 'bank-sampah-induk', 'Setoran demo: kaleng minuman', 'completed', NULL, 3
  UNION ALL SELECT 'warga1@demo.ecocycle.test', 'bank-sampah-komunitas', 'Setoran demo: sisa sayur dan daun kering', 'completed', NULL, 4
  UNION ALL SELECT 'siswa1@demo.ecocycle.test', 'bank-sampah-induk', 'Setoran demo: buku bekas menunggu verifikasi', 'pending', NULL, 0
  UNION ALL SELECT 'siswa2@demo.ecocycle.test', 'bank-sampah-komunitas', 'Setoran demo: gelas plastik menunggu verifikasi', 'pending', NULL, 0
  UNION ALL SELECT 'siswa3@demo.ecocycle.test', 'bank-sampah-induk', 'Setoran demo: botol kaca pecah', 'rejected', 'Botol kaca pecah tidak aman ditangani. Bungkus rapat terlebih dahulu.', 5
  UNION ALL SELECT 'warga1@demo.ecocycle.test', 'bank-sampah-komunitas', 'Setoran demo: sampah residu tercampur', 'rejected', 'Sampah tercampur plastik dan organik. Pilah terlebih dahulu sebelum menyetor.', 6
) AS t
JOIN `users` u ON u.email = t.email
JOIN `waste_banks` b ON b.slug = t.bank_slug
CROSS JOIN (SELECT COUNT(*) AS demo_count FROM `waste_submissions` WHERE `is_demo` = 1) AS guard
WHERE guard.demo_count = 0;

-- Item pengajuan demo (snapshot satuan & tarif dari waste_bank_categories).
-- completed memakai berat aktual hasil timbangan; pending/rejected belum punya berat aktual.
INSERT INTO `waste_submission_items`
  (`submission_id`, `category_id`, `unit`, `estimated_weight`, `actual_weight`, `points_per_unit`, `points_awarded`, `created_at`)
SELECT s.id, c.id, c.unit, t.est, t.actual, bc.eco_points_per_unit,
       CASE WHEN s.status = 'completed' THEN ROUND(t.actual * bc.eco_points_per_unit) ELSE 0 END,
       s.created_at
FROM (
  SELECT 'Setoran demo: botol plastik bersih' AS note, 'plastik' AS category_slug, 2.50 AS est, 2.40 AS actual
  UNION ALL SELECT 'Setoran demo: kardus dan botol plastik', 'kertas', 3.00, 3.10
  UNION ALL SELECT 'Setoran demo: kardus dan botol plastik', 'plastik', 0.50, 0.60
  UNION ALL SELECT 'Setoran demo: kaleng minuman', 'logam', 1.50, 1.45
  UNION ALL SELECT 'Setoran demo: sisa sayur dan daun kering', 'organik', 4.00, 4.00
  UNION ALL SELECT 'Setoran demo: buku bekas menunggu verifikasi', 'kertas', 1.00, NULL
  UNION ALL SELECT 'Setoran demo: gelas plastik menunggu verifikasi', 'plastik', 1.50, NULL
  UNION ALL SELECT 'Setoran demo: botol kaca pecah', 'kaca', 0.50, NULL
  UNION ALL SELECT 'Setoran demo: sampah residu tercampur', 'residu', 1.00, NULL
) AS t
JOIN `waste_submissions` s ON s.note = t.note AND s.is_demo = 1
JOIN `waste_banks` b ON b.id = s.bank_id
JOIN `waste_categories` c ON c.slug = t.category_slug
JOIN `waste_bank_categories` bc ON bc.bank_id = b.id AND bc.category_id = c.id
CROSS JOIN (SELECT COUNT(*) AS fresh_count FROM `waste_submissions` WHERE `is_demo` = 1 AND `legacy_deposit_id` IS NULL) AS seeded
WHERE seeded.fresh_count > 0
  AND NOT EXISTS (
    SELECT 1 FROM `waste_submission_items` i WHERE i.submission_id = s.id AND i.category_id = c.id
  );

-- Hitung poin pengajuan demo dari item: estimasi dan poin yang sudah diberikan (completed).
UPDATE `waste_submissions` s
SET s.estimated_points = (
      SELECT COALESCE(SUM(ROUND(i.estimated_weight * i.points_per_unit)), 0)
      FROM `waste_submission_items` i WHERE i.submission_id = s.id
    ),
    s.points_awarded = CASE WHEN s.status = 'completed' THEN (
      SELECT COALESCE(SUM(i.points_awarded), 0)
      FROM `waste_submission_items` i WHERE i.submission_id = s.id
    ) ELSE 0 END
WHERE s.is_demo = 1 AND s.legacy_deposit_id IS NULL;

-- Buku besar poin untuk pengajuan demo yang selesai (satu baris per pengajuan, idempoten).
INSERT INTO `eco_point_transactions`
  (`user_id`, `amount`, `balance_after`, `type`, `reference_type`, `reference_id`, `description`, `created_by`, `created_at`)
SELECT s.user_id, s.points_awarded, s.points_awarded, 'deposit_reward', 'waste_submission', s.id,
       CONCAT('Poin setoran sampah #', s.id), NULL, s.completed_at
FROM `waste_submissions` s
WHERE s.is_demo = 1 AND s.legacy_deposit_id IS NULL AND s.status = 'completed' AND s.points_awarded > 0
  AND NOT EXISTS (
    SELECT 1 FROM `eco_point_transactions` t
    WHERE t.reference_type = 'waste_submission' AND t.reference_id = s.id AND t.user_id = s.user_id
  );

-- Samakan saldo poin akun demo dengan total poin pengajuan demo yang selesai.
UPDATE `users` u
SET u.eco_points_balance = (
  SELECT COALESCE(SUM(s.points_awarded), 0)
  FROM `waste_submissions` s
  WHERE s.user_id = u.id AND s.is_demo = 1 AND s.status = 'completed'
)
WHERE u.is_demo = 1
  AND EXISTS (SELECT 1 FROM `waste_submissions` s WHERE s.user_id = u.id AND s.is_demo = 1);
