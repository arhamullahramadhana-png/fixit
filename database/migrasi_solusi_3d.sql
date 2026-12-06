-- Migrasi fitur detail 3D pada langkah solusi.
-- Jalankan sekali pada database lama. Pada instalasi baru, kolom ini
-- sudah dibuat oleh database/fixit.sql.

ALTER TABLE solutions
    ADD COLUMN komponen VARCHAR(32) NOT NULL DEFAULT 'umum' AFTER butuh_teknisi;

-- Tag komponen awal untuk 15 penyebab bawaan.
UPDATE solutions SET komponen = 'layar' WHERE cause_id = 1;
UPDATE solutions SET komponen = CASE urutan
    WHEN 1 THEN 'daya' WHEN 2 THEN 'ram' WHEN 3 THEN 'ram' ELSE 'motherboard' END
    WHERE cause_id = 2;
UPDATE solutions SET komponen = CASE urutan
    WHEN 1 THEN 'daya' WHEN 2 THEN 'ram' ELSE 'motherboard' END
    WHERE cause_id = 3;
UPDATE solutions SET komponen = CASE urutan
    WHEN 1 THEN 'daya' WHEN 2 THEN 'daya' ELSE 'motherboard' END
    WHERE cause_id = 4;
UPDATE solutions SET komponen = 'baterai' WHERE cause_id = 5;
UPDATE solutions SET komponen = 'daya' WHERE cause_id = 6;
UPDATE solutions SET komponen = 'kipas' WHERE cause_id = 7;
UPDATE solutions SET komponen = 'penyimpanan' WHERE cause_id = 8;
UPDATE solutions SET komponen = 'penyimpanan' WHERE cause_id = 9;
UPDATE solutions SET komponen = CASE urutan
    WHEN 3 THEN 'ram' ELSE 'umum' END
    WHERE cause_id = 10;
UPDATE solutions SET komponen = CASE urutan
    WHEN 1 THEN 'umum' WHEN 2 THEN 'umum' ELSE 'motherboard' END
    WHERE cause_id = 11;
UPDATE solutions SET komponen = 'keyboard' WHERE cause_id = 12;
UPDATE solutions SET komponen = 'port' WHERE cause_id = 13;
UPDATE solutions SET komponen = 'penyimpanan' WHERE cause_id = 14;
UPDATE solutions SET komponen = 'penyimpanan' WHERE cause_id = 15;
