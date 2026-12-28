-- ============================================================
-- ECOCYCLE — Skema Database (Tahap 1, Tahap 2, Tahap 3, dan Tahap 4)
-- Engine  : InnoDB
-- Charset : utf8mb4 / utf8mb4_unicode_ci
-- Catatan : File ini aman dijalankan ulang (CREATE TABLE IF NOT EXISTS).
--           Tidak ada perintah DROP atau DELETE.
-- ============================================================

SET NAMES utf8mb4;

-- 1. Role pengguna
CREATE TABLE IF NOT EXISTS `roles` (
  `id` TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(20) NOT NULL,
  `label` VARCHAR(50) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Sekolah (digunakan untuk data guru dan siswa)
CREATE TABLE IF NOT EXISTS `schools` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `npsn` VARCHAR(20) DEFAULT NULL,
  `address` VARCHAR(255) DEFAULT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `email` VARCHAR(150) DEFAULT NULL,
  `is_demo` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_schools_npsn` (`npsn`),
  KEY `idx_schools_is_demo` (`is_demo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Kelas (setiap kelas milik satu sekolah)
CREATE TABLE IF NOT EXISTS `classes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(50) NOT NULL,
  `is_demo` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_classes_school_name` (`school_id`, `name`),
  KEY `idx_classes_school_id` (`school_id`),
  KEY `idx_classes_is_demo` (`is_demo`),
  CONSTRAINT `fk_classes_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Pengguna
--    school_id dan class_id hanya diisi untuk guru/siswa yang terdaftar di sekolah.
--    class_id wajib berada di sekolah yang sama dengan school_id (dicek di aplikasi).
CREATE TABLE IF NOT EXISTS `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id` TINYINT UNSIGNED NOT NULL,
  `school_id` BIGINT UNSIGNED DEFAULT NULL,
  `class_id` BIGINT UNSIGNED DEFAULT NULL,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `eco_points_balance` INT UNSIGNED NOT NULL DEFAULT 0,
  `session_version` INT UNSIGNED NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `is_demo` TINYINT(1) NOT NULL DEFAULT 0,
  `last_login_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role_active` (`role_id`, `is_active`),
  KEY `idx_users_school` (`school_id`),
  KEY `idx_users_class` (`class_id`),
  KEY `idx_users_is_demo` (`is_demo`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_users_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_users_class` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Catatan percobaan login (pembatasan brute force)
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(150) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `success` TINYINT(1) NOT NULL DEFAULT 0,
  `attempted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_login_attempts_email_time` (`email`, `attempted_at`),
  KEY `idx_login_attempts_ip_time` (`ip_address`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Audit log aksi penting
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED DEFAULT NULL,
  `action` VARCHAR(80) NOT NULL,
  `entity_type` VARCHAR(50) DEFAULT NULL,
  `entity_id` BIGINT UNSIGNED DEFAULT NULL,
  `metadata` JSON DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_user_time` (`user_id`, `created_at`),
  KEY `idx_audit_action_time` (`action`, `created_at`),
  CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Kategori sampah (Tahap 2)
CREATE TABLE IF NOT EXISTS `waste_categories` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `slug` VARCHAR(100) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `unit` ENUM('kg','item','liter') NOT NULL DEFAULT 'kg',
  `eco_points_per_unit` DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_waste_categories_name` (`name`),
  UNIQUE KEY `uq_waste_categories_slug` (`slug`),
  KEY `idx_waste_categories_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Modul pembelajaran lingkungan (Tahap 3)
CREATE TABLE IF NOT EXISTS `learning_modules` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(180) NOT NULL,
  `category` VARCHAR(60) NOT NULL,
  `summary` VARCHAR(255) NOT NULL,
  `content` LONGTEXT NOT NULL,
  `estimated_minutes` SMALLINT UNSIGNED DEFAULT NULL,
  `cover_image` VARCHAR(255) DEFAULT NULL,
  `order_position` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `is_published` TINYINT(1) NOT NULL DEFAULT 0,
  `is_demo` TINYINT(1) NOT NULL DEFAULT 0,
  `published_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_learning_modules_slug` (`slug`),
  KEY `idx_learning_modules_published_order` (`is_published`, `order_position`),
  KEY `idx_learning_modules_category` (`category`),
  KEY `idx_learning_modules_created_by` (`created_by`),
  CONSTRAINT `fk_modules_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Kuis pembelajaran (Tahap 3)
--    Sesuai keputusan pemilik proyek Tahap 3, kuis tidak memberikan poin Eco.
--    Kolom reward_points dipertahankan bernilai default 0 agar tetap selaras skema blueprint.
CREATE TABLE IF NOT EXISTS `quizzes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `module_id` BIGINT UNSIGNED NOT NULL,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `access_code` VARCHAR(12) DEFAULT NULL,
  `passing_score` TINYINT UNSIGNED NOT NULL DEFAULT 70,
  `time_limit_minutes` SMALLINT UNSIGNED DEFAULT NULL,
  `reward_points` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `is_published` TINYINT(1) NOT NULL DEFAULT 0,
  `is_demo` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_quizzes_access_code` (`access_code`),
  KEY `idx_quizzes_module` (`module_id`),
  KEY `idx_quizzes_published` (`is_published`),
  KEY `idx_quizzes_created_by` (`created_by`),
  CONSTRAINT `fk_quizzes_module` FOREIGN KEY (`module_id`) REFERENCES `learning_modules` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_quizzes_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Soal kuis (Tahap 3)
CREATE TABLE IF NOT EXISTS `quiz_questions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `quiz_id` BIGINT UNSIGNED NOT NULL,
  `question_text` TEXT NOT NULL,
  `explanation` TEXT DEFAULT NULL,
  `image_path` VARCHAR(255) DEFAULT NULL,
  `order_position` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_questions_quiz_order` (`quiz_id`, `order_position`),
  CONSTRAINT `fk_questions_quiz` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Opsi jawaban soal kuis (Tahap 3)
CREATE TABLE IF NOT EXISTS `quiz_options` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `question_id` BIGINT UNSIGNED NOT NULL,
  `option_text` VARCHAR(255) NOT NULL,
  `is_correct` TINYINT(1) NOT NULL DEFAULT 0,
  `order_position` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_options_question_order` (`question_id`, `order_position`),
  CONSTRAINT `fk_options_question` FOREIGN KEY (`question_id`) REFERENCES `quiz_questions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Percobaan pengerjaan kuis (Tahap 3)
CREATE TABLE IF NOT EXISTS `quiz_attempts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `quiz_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `score` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `correct_count` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `total_questions` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `passed` TINYINT(1) NOT NULL DEFAULT 0,
  `status` ENUM('in_progress','submitted') NOT NULL DEFAULT 'in_progress',
  `started_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `submitted_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_attempts_user_quiz` (`user_id`, `quiz_id`),
  KEY `idx_attempts_quiz_status` (`quiz_id`, `status`),
  CONSTRAINT `fk_attempts_quiz` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_attempts_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Jawaban per soal pada satu attempt (Tahap 3)
CREATE TABLE IF NOT EXISTS `quiz_attempt_answers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `attempt_id` BIGINT UNSIGNED NOT NULL,
  `question_id` BIGINT UNSIGNED NOT NULL,
  `option_id` BIGINT UNSIGNED NOT NULL,
  `is_correct` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_attempt_answers_unique` (`attempt_id`, `question_id`),
  KEY `idx_attempt_answers_question` (`question_id`),
  KEY `idx_attempt_answers_option` (`option_id`),
  CONSTRAINT `fk_attempt_answers_attempt` FOREIGN KEY (`attempt_id`) REFERENCES `quiz_attempts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_attempt_answers_question` FOREIGN KEY (`question_id`) REFERENCES `quiz_questions` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_attempt_answers_option` FOREIGN KEY (`option_id`) REFERENCES `quiz_options` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Progres pembelajaran per pengguna dan modul (Tahap 3)
CREATE TABLE IF NOT EXISTS `learning_progress` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `module_id` BIGINT UNSIGNED NOT NULL,
  `status` ENUM('in_progress','completed') NOT NULL DEFAULT 'in_progress',
  `last_viewed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `completed_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_learning_progress_user_module` (`user_id`, `module_id`),
  KEY `idx_learning_progress_module_status` (`module_id`, `status`),
  CONSTRAINT `fk_progress_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_progress_module` FOREIGN KEY (`module_id`) REFERENCES `learning_modules` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. Bank sampah (Tahap 4 — Smart Waste Management)
CREATE TABLE IF NOT EXISTS `waste_banks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(140) NOT NULL,
  `owner_user_id` BIGINT UNSIGNED DEFAULT NULL,
  `address` VARCHAR(255) NOT NULL,
  `city` VARCHAR(100) DEFAULT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `operating_hours` VARCHAR(120) DEFAULT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `is_demo` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_waste_banks_slug` (`slug`),
  UNIQUE KEY `uq_waste_banks_name` (`name`),
  UNIQUE KEY `uq_waste_banks_owner` (`owner_user_id`),
  KEY `idx_waste_banks_active` (`is_active`),
  KEY `idx_waste_banks_is_demo` (`is_demo`),
  CONSTRAINT `fk_waste_banks_owner` FOREIGN KEY (`owner_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. Kategori yang diterima tiap bank sampah + tarif poin per satuan (Tahap 4)
--     Tarif di sini adalah tarif yang berlaku untuk pengajuan baru di bank tersebut.
CREATE TABLE IF NOT EXISTS `waste_bank_categories` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `bank_id` BIGINT UNSIGNED NOT NULL,
  `category_id` BIGINT UNSIGNED NOT NULL,
  `eco_points_per_unit` DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bank_category` (`bank_id`, `category_id`),
  KEY `idx_bank_categories_category` (`category_id`),
  KEY `idx_bank_categories_active` (`bank_id`, `is_active`),
  CONSTRAINT `fk_bank_categories_bank` FOREIGN KEY (`bank_id`) REFERENCES `waste_banks` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bank_categories_category` FOREIGN KEY (`category_id`) REFERENCES `waste_categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_bank_categories_rate` CHECK (`eco_points_per_unit` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. Pengajuan setoran sampah (Tahap 4)
--     Status: pending -> approved -> completed, atau pending -> rejected.
--     legacy_deposit_id hanya dipakai migrasi data dari tabel lama waste_deposits.
CREATE TABLE IF NOT EXISTS `waste_submissions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `bank_id` BIGINT UNSIGNED NOT NULL,
  `receiver_id` BIGINT UNSIGNED DEFAULT NULL,
  `status` ENUM('pending','approved','completed','rejected') NOT NULL DEFAULT 'pending',
  `estimated_points` INT UNSIGNED NOT NULL DEFAULT 0,
  `points_awarded` INT UNSIGNED NOT NULL DEFAULT 0,
  `note` VARCHAR(255) DEFAULT NULL,
  `photo_path` VARCHAR(255) DEFAULT NULL,
  `rejection_reason` VARCHAR(255) DEFAULT NULL,
  `verified_by` BIGINT UNSIGNED DEFAULT NULL,
  `verified_at` DATETIME DEFAULT NULL,
  `completed_by` BIGINT UNSIGNED DEFAULT NULL,
  `completed_at` DATETIME DEFAULT NULL,
  `legacy_deposit_id` BIGINT UNSIGNED DEFAULT NULL,
  `is_demo` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_submissions_legacy` (`legacy_deposit_id`),
  KEY `idx_submissions_user_time` (`user_id`, `created_at`),
  KEY `idx_submissions_bank_status` (`bank_id`, `status`),
  KEY `idx_submissions_receiver_status` (`receiver_id`, `status`),
  KEY `idx_submissions_status_time` (`status`, `created_at`),
  KEY `idx_submissions_verified_by` (`verified_by`),
  KEY `idx_submissions_completed_by` (`completed_by`),
  KEY `idx_submissions_is_demo` (`is_demo`),
  CONSTRAINT `fk_submissions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_submissions_bank` FOREIGN KEY (`bank_id`) REFERENCES `waste_banks` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_submissions_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_submissions_verified_by` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_submissions_completed_by` FOREIGN KEY (`completed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 18. Item pengajuan setoran (Tahap 4)
--     estimated_weight = perkiraan dari pengguna; actual_weight = hasil timbangan Admin.
--     unit dan points_per_unit adalah snapshot saat pengajuan dibuat.
CREATE TABLE IF NOT EXISTS `waste_submission_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `submission_id` BIGINT UNSIGNED NOT NULL,
  `category_id` BIGINT UNSIGNED NOT NULL,
  `unit` ENUM('kg','item','liter') NOT NULL DEFAULT 'kg',
  `estimated_weight` DECIMAL(10,2) NOT NULL,
  `actual_weight` DECIMAL(10,2) DEFAULT NULL,
  `points_per_unit` DECIMAL(8,2) NOT NULL,
  `points_awarded` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_submission_category` (`submission_id`, `category_id`),
  KEY `idx_submission_items_category` (`category_id`),
  CONSTRAINT `fk_submission_items_submission` FOREIGN KEY (`submission_id`) REFERENCES `waste_submissions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_submission_items_category` FOREIGN KEY (`category_id`) REFERENCES `waste_categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_submission_items_estimated` CHECK (`estimated_weight` > 0),
  CONSTRAINT `chk_submission_items_actual` CHECK (`actual_weight` IS NULL OR `actual_weight` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 19. Buku besar poin Eco (Bank Sampah Digital, Tahap 4)
--     Satu referensi hanya boleh menghasilkan satu hadiah per pengguna.
CREATE TABLE IF NOT EXISTS `eco_point_transactions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `penerima_id` BIGINT UNSIGNED DEFAULT NULL,
  `amount` INT NOT NULL,
  `balance_after` INT UNSIGNED NOT NULL,
  `type` ENUM('deposit_reward','quiz_reward','adjustment','withdrawal','withdrawal_refund') NOT NULL,
  `reference_type` VARCHAR(30) DEFAULT NULL,
  `reference_id` BIGINT UNSIGNED DEFAULT NULL,
  `description` VARCHAR(255) NOT NULL,
  `created_by` BIGINT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_point_tx_reference` (`reference_type`, `reference_id`, `user_id`),
  KEY `idx_point_tx_user_time` (`user_id`, `created_at`),
  KEY `idx_point_tx_penerima` (`user_id`, `penerima_id`, `created_at`),
  KEY `idx_point_tx_created_by` (`created_by`),
  CONSTRAINT `fk_point_tx_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_point_tx_penerima` FOREIGN KEY (`penerima_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_point_tx_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 20. Profil penerima setoran (penanggulangan jenis penerima)
CREATE TABLE IF NOT EXISTS `penerima_profiles` (
  `user_id` BIGINT UNSIGNED NOT NULL,
  `ktp_number` VARCHAR(32) NOT NULL,
  `wa_number` VARCHAR(20) NOT NULL,
  `location_name` VARCHAR(120) NOT NULL,
  `address` VARCHAR(255) NOT NULL,
  `city` VARCHAR(100) DEFAULT NULL,
  `waste_bank_id` BIGINT UNSIGNED DEFAULT NULL,
  `coin_rate` DECIMAL(12,2) NOT NULL DEFAULT 1.00,
  `min_withdraw` INT UNSIGNED NOT NULL DEFAULT 0,
  `is_complete` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_penerima_bank` (`waste_bank_id`),
  KEY `idx_penerima_complete` (`is_complete`),
  CONSTRAINT `fk_penerima_profile_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_penerima_profile_bank` FOREIGN KEY (`waste_bank_id`) REFERENCES `waste_banks` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 21. Saldo koin per pengguna per penerima (koin hanya dapat ditukar ke penerima asal)
CREATE TABLE IF NOT EXISTS `penerima_coin_balances` (
  `user_id` BIGINT UNSIGNED NOT NULL,
  `penerima_id` BIGINT UNSIGNED NOT NULL,
  `balance` INT UNSIGNED NOT NULL DEFAULT 0,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`, `penerima_id`),
  KEY `idx_coin_balances_penerima` (`penerima_id`),
  CONSTRAINT `fk_coin_balance_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_coin_balance_penerima` FOREIGN KEY (`penerima_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 22. Pengajuan penukaran koin menjadi uang (payout Midtrans Iris oleh penerima)
CREATE TABLE IF NOT EXISTS `withdrawals` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `penerima_id` BIGINT UNSIGNED NOT NULL,
  `coins` INT UNSIGNED NOT NULL,
  `rate` DECIMAL(12,2) NOT NULL,
  `amount_rupiah` DECIMAL(14,2) NOT NULL,
  `bank_code` VARCHAR(20) NOT NULL,
  `account_number` VARCHAR(40) NOT NULL,
  `account_name` VARCHAR(120) NOT NULL,
  `status` ENUM('pending','processing','paid','rejected') NOT NULL DEFAULT 'pending',
  `rejection_reason` VARCHAR(255) DEFAULT NULL,
  `reference_id` VARCHAR(100) DEFAULT NULL,
  `paid_manually` TINYINT(1) NOT NULL DEFAULT 0,
  `reviewed_by` BIGINT UNSIGNED DEFAULT NULL,
  `reviewed_at` DATETIME DEFAULT NULL,
  `paid_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_withdrawals_user_time` (`user_id`, `created_at`),
  KEY `idx_withdrawals_penerima_status` (`penerima_id`, `status`),
  KEY `idx_withdrawals_reviewed_by` (`reviewed_by`),
  CONSTRAINT `fk_withdrawals_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_withdrawals_penerima` FOREIGN KEY (`penerima_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_withdrawals_reviewed_by` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
