-- Migrasi aksi viewer 3D per langkah solusi.
-- Jalankan setelah migrasi_solusi_3d_v2.sql pada database lama.
-- Aman dijalankan berulang: kolom hanya ditambah bila belum ada dan
-- hanya baris yang masih memakai aksi default 'auto' yang diisi.

SET @ada_kolom_aksi := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'solutions'
      AND COLUMN_NAME = 'aksi'
);

SET @sql_aksi := IF(
    @ada_kolom_aksi = 0,
    'ALTER TABLE solutions ADD COLUMN aksi VARCHAR(48) NOT NULL DEFAULT ''auto'' AFTER komponen',
    'SELECT 1'
);
PREPARE stmt_aksi FROM @sql_aksi;
EXECUTE stmt_aksi;
DEALLOCATE PREPARE stmt_aksi;

UPDATE solutions SET aksi = CASE urutan
    WHEN 1 THEN 'simpan_kerja' WHEN 2 THEN 'layar_eksternal' WHEN 3 THEN 'peringatan' ELSE 'serah_teknisi' END
    WHERE cause_id = 1 AND aksi = 'auto';

UPDATE solutions SET aksi = CASE urutan
    WHEN 1 THEN 'lepas_charger_baterai' WHEN 2 THEN 'pasang_ram' WHEN 3 THEN 'uji_ram' ELSE 'serah_teknisi' END
    WHERE cause_id = 2 AND aksi = 'auto';

UPDATE solutions SET aksi = CASE urutan
    WHEN 1 THEN 'lepas_charger' WHEN 2 THEN 'pasang_ram' WHEN 3 THEN 'pola_beep' ELSE 'serah_teknisi' END
    WHERE cause_id = 3 AND aksi = 'auto';

UPDATE solutions SET aksi = CASE urutan
    WHEN 1 THEN 'cek_charger' WHEN 2 THEN 'power_drain' WHEN 3 THEN 'peringatan' ELSE 'serah_teknisi' END
    WHERE cause_id = 4 AND aksi = 'auto';

UPDATE solutions SET aksi = CASE urutan
    WHEN 1 THEN 'charger_resmi' WHEN 2 THEN 'baterai_kembung' WHEN 3 THEN 'ganti_baterai' ELSE 'kalibrasi_baterai' END
    WHERE cause_id = 5 AND aksi = 'auto';

UPDATE solutions SET aksi = CASE urutan
    WHEN 1 THEN 'ganti_charger' WHEN 2 THEN 'cek_charger' WHEN 3 THEN 'ganti_charger' ELSE 'cek_port_daya' END
    WHERE cause_id = 6 AND aksi = 'auto';

UPDATE solutions SET aksi = CASE urutan
    WHEN 1 THEN 'ventilasi' WHEN 2 THEN 'bersihkan_debu' WHEN 3 THEN 'cooling_pad' ELSE 'thermal_paste' END
    WHERE cause_id = 7 AND aksi = 'auto';

UPDATE solutions SET aksi = CASE urutan
    WHEN 1 THEN 'backup_data' WHEN 2 THEN 'hentikan_pemakaian' WHEN 3 THEN 'jangan_jatuhkan' ELSE 'ganti_drive' END
    WHERE cause_id = 8 AND aksi = 'auto';

UPDATE solutions SET aksi = CASE urutan
    WHEN 1 THEN 'safe_mode' WHEN 2 THEN 'pulihkan_sistem' WHEN 3 THEN 'media_instalasi' ELSE 'instal_ulang' END
    WHERE cause_id = 9 AND aksi = 'auto';

UPDATE solutions SET aksi = CASE urutan
    WHEN 1 THEN 'tutup_tab' WHEN 2 THEN 'startup' ELSE 'tambah_ram' END
    WHERE cause_id = 10 AND aksi = 'auto';

UPDATE solutions SET aksi = CASE urutan
    WHEN 1 THEN 'mode_pesawat' WHEN 2 THEN 'restart_router' WHEN 3 THEN 'driver_wifi' ELSE 'cek_modul_wifi' END
    WHERE cause_id = 11 AND aksi = 'auto';

UPDATE solutions SET aksi = CASE urutan
    WHEN 1 THEN 'bersihkan_keyboard' WHEN 2 THEN 'keyboard_eksternal' WHEN 3 THEN 'cek_konektor_keyboard' ELSE 'ganti_keyboard' END
    WHERE cause_id = 12 AND aksi = 'auto';

UPDATE solutions SET aksi = CASE urutan
    WHEN 1 THEN 'usb_port_lain' WHEN 2 THEN 'uji_perangkat_lain' WHEN 3 THEN 'driver_usb' ELSE 'serah_teknisi' END
    WHERE cause_id = 13 AND aksi = 'auto';

UPDATE solutions SET aksi = CASE urutan
    WHEN 1 THEN 'scan_antivirus' WHEN 2 THEN 'hapus_ekstensi' WHEN 3 THEN 'update_sistem' ELSE 'backup_instal_ulang' END
    WHERE cause_id = 14 AND aksi = 'auto';

UPDATE solutions SET aksi = CASE urutan
    WHEN 1 THEN 'kosongkan_recycle_bin' WHEN 2 THEN 'hapus_file_besar' WHEN 3 THEN 'pindah_data' ELSE 'ruang_kosong' END
    WHERE cause_id = 15 AND aksi = 'auto';
