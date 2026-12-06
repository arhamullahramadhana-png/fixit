-- ============================================================
-- Migrasi FIXIT: nama toko/perusahaan teknisi
-- Jalankan sekali pada database yang sudah terpasang:
--   mysql -u root fixit < database/migrasi_nama_toko.sql
-- Atau impor file ini melalui phpMyAdmin.
-- Migrasi ini aman dijalankan ulang.
-- ============================================================

USE fixit;

SET @punya_nama_toko = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'technician_profiles'
    AND COLUMN_NAME = 'nama_toko'
);
SET @sql = IF(@punya_nama_toko = 0,
  'ALTER TABLE technician_profiles ADD COLUMN nama_toko VARCHAR(150) NULL AFTER user_id',
  'DO 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
