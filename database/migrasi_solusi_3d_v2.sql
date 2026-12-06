-- Migrasi tag komponen software untuk viewer 3D.
-- Jalankan setelah migrasi_solusi_3d.sql pada database lama.
-- Hanya baris yang masih memakai tag default lama yang diubah,
-- sehingga perubahan manual admin tetap dipertahankan.

UPDATE solutions SET komponen = 'sistem'
    WHERE cause_id = 9 AND komponen = 'penyimpanan';

UPDATE solutions SET komponen = 'aplikasi'
    WHERE cause_id = 10 AND urutan IN (1, 2) AND komponen = 'umum';

UPDATE solutions SET komponen = 'jaringan'
    WHERE cause_id = 11 AND urutan IN (1, 2) AND komponen = 'umum';

UPDATE solutions SET komponen = 'driver'
    WHERE cause_id = 11 AND urutan = 3 AND komponen = 'motherboard';

UPDATE solutions SET komponen = 'driver'
    WHERE cause_id = 13 AND urutan = 3 AND komponen = 'port';

UPDATE solutions SET komponen = 'keamanan'
    WHERE cause_id = 14 AND urutan IN (1, 2, 3) AND komponen = 'penyimpanan';

UPDATE solutions SET komponen = 'sistem'
    WHERE cause_id = 14 AND urutan = 4 AND komponen = 'penyimpanan';

UPDATE solutions SET komponen = 'berkas'
    WHERE cause_id = 15 AND komponen = 'penyimpanan';
