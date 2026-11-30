-- ============================================================
-- Migrasi: penanda sumber balasan chatbot
-- Menambah kolom `sumber` pada tabel chat_logs agar admin dapat
-- membedakan balasan dari basis aturan dan dari fallback AI.
--
-- Jalankan sekali pada database lama:
--   mysql -u root fixit < database/migrasi_ai_fallback.sql
-- Atau impor file ini melalui phpMyAdmin.
-- ============================================================

USE fixit;

ALTER TABLE chat_logs
  ADD COLUMN sumber VARCHAR(10) NOT NULL DEFAULT 'aturan' AFTER dikenali;
