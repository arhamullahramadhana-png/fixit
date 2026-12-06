-- ============================================================
-- Migrasi FIXIT: akun teknisi, pengajuan, chat, dan rating
-- Jalankan sekali pada database yang sudah terpasang:
--   mysql -u root fixit < database/migrasi_teknisi.sql
-- Atau impor file ini melalui phpMyAdmin.
-- Migrasi ini aman dijalankan ulang.
-- ============================================================

USE fixit;

-- ------------------------------------------------------------
-- Kolom baru pada users
-- ------------------------------------------------------------
SET @punya_no_hp = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'no_hp'
);
SET @sql = IF(@punya_no_hp = 0,
  'ALTER TABLE users ADD COLUMN no_hp VARCHAR(20) NULL AFTER password_hash',
  'DO 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @punya_kota = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'kota'
);
SET @sql = IF(@punya_kota = 0,
  'ALTER TABLE users ADD COLUMN kota VARCHAR(100) NULL AFTER no_hp',
  'DO 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @tipe_role = (
  SELECT COLUMN_TYPE FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'role'
);
SET @sql = IF(@tipe_role NOT LIKE '%teknisi%',
  "ALTER TABLE users MODIFY role ENUM('user', 'admin', 'teknisi') NOT NULL DEFAULT 'user'",
  'DO 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ------------------------------------------------------------
-- Profil teknisi
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS technician_profiles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  nama_toko VARCHAR(150) NULL,
  alamat TEXT NOT NULL,
  keterampilan TEXT NOT NULL,
  link_maps VARCHAR(500) NULL,
  cv_path VARCHAR(255) NULL,
  cv_nama VARCHAR(255) NULL,
  status ENUM('menunggu', 'terverifikasi', 'ditolak') NOT NULL DEFAULT 'menunggu',
  catatan_admin VARCHAR(500) NULL,
  diverifikasi_oleh INT UNSIGNED NULL,
  diverifikasi_pada DATETIME NULL,
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diperbarui_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_tp_user (user_id),
  KEY idx_tp_status (status),
  CONSTRAINT fk_tp_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_tp_admin FOREIGN KEY (diverifikasi_oleh)
    REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Kolom tambahan untuk database yang sudah pernah memakai fitur teknisi.
SET @punya_nama_toko = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'technician_profiles' AND COLUMN_NAME = 'nama_toko'
);
SET @sql = IF(@punya_nama_toko = 0,
  'ALTER TABLE technician_profiles ADD COLUMN nama_toko VARCHAR(150) NULL AFTER user_id',
  'DO 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @punya_link_maps = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'technician_profiles' AND COLUMN_NAME = 'link_maps'
);
SET @sql = IF(@punya_link_maps = 0,
  'ALTER TABLE technician_profiles ADD COLUMN link_maps VARCHAR(500) NULL AFTER keterampilan',
  'DO 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @punya_cv_path = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'technician_profiles' AND COLUMN_NAME = 'cv_path'
);
SET @sql = IF(@punya_cv_path = 0,
  'ALTER TABLE technician_profiles ADD COLUMN cv_path VARCHAR(255) NULL AFTER link_maps',
  'DO 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @punya_cv_nama = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'technician_profiles' AND COLUMN_NAME = 'cv_nama'
);
SET @sql = IF(@punya_cv_nama = 0,
  'ALTER TABLE technician_profiles ADD COLUMN cv_nama VARCHAR(255) NULL AFTER cv_path',
  'DO 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ------------------------------------------------------------
-- Kategori keahlian teknisi
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS technician_skills (
  technician_user_id INT UNSIGNED NOT NULL,
  category_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (technician_user_id, category_id),
  KEY idx_ts_category (category_id),
  CONSTRAINT fk_ts_user FOREIGN KEY (technician_user_id)
    REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_ts_category FOREIGN KEY (category_id)
    REFERENCES categories (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Pengajuan dan ruang konsultasi
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS technician_offers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  diagnosis_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  teknisi_id INT UNSIGNED NOT NULL,
  initiated_by ENUM('user', 'teknisi') NOT NULL,
  pesan VARCHAR(500) NULL,
  status ENUM('menunggu', 'diterima', 'ditolak', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'menunggu',
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  direspons_pada DATETIME NULL,
  selesai_pada DATETIME NULL,
  UNIQUE KEY uq_offer_diagnosis_teknisi (diagnosis_id, teknisi_id),
  KEY idx_offer_user (user_id, status),
  KEY idx_offer_teknisi (teknisi_id, status),
  KEY idx_offer_diagnosis (diagnosis_id, status),
  CONSTRAINT fk_offer_diagnosis FOREIGN KEY (diagnosis_id)
    REFERENCES diagnoses (id) ON DELETE CASCADE,
  CONSTRAINT fk_offer_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_offer_teknisi FOREIGN KEY (teknisi_id)
    REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Pesan chat
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS messages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  offer_id BIGINT UNSIGNED NOT NULL,
  sender_id INT UNSIGNED NOT NULL,
  isi TEXT NOT NULL,
  dibaca_pada DATETIME NULL,
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_msg_offer (offer_id, id),
  KEY idx_msg_unread (offer_id, dibaca_pada),
  CONSTRAINT fk_msg_offer FOREIGN KEY (offer_id)
    REFERENCES technician_offers (id) ON DELETE CASCADE,
  CONSTRAINT fk_msg_sender FOREIGN KEY (sender_id)
    REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Rating teknisi
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS technician_ratings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  offer_id BIGINT UNSIGNED NOT NULL,
  teknisi_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  bintang TINYINT UNSIGNED NOT NULL,
  ulasan VARCHAR(1000) NULL,
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diperbarui_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_rating_offer (offer_id),
  KEY idx_rating_teknisi (teknisi_id),
  CONSTRAINT fk_rating_offer FOREIGN KEY (offer_id)
    REFERENCES technician_offers (id) ON DELETE CASCADE,
  CONSTRAINT fk_rating_teknisi FOREIGN KEY (teknisi_id)
    REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_rating_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT ck_rating_bintang CHECK (bintang BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Selesai
-- ============================================================
