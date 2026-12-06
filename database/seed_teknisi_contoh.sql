-- ============================================================
-- FIXIT: tambah beberapa teknisi contoh ke database yang sudah ada
-- Jalankan sekali:
--   mysql -u root fixit < database/seed_teknisi_contoh.sql
-- Atau impor lewat phpMyAdmin.
-- File ini aman dijalankan berulang.
--
-- Akun contoh memakai kata sandi demo yang sama dengan teknisi@fixit.test.
-- Empat teknisi contoh memakai CV demo di storage/cv/contoh-*.pdf.
-- Jika berkas demo hilang, buat ulang dengan: php tools/buat_cv_contoh.php
-- ============================================================

USE fixit;

INSERT INTO users (nama, email, password_hash, no_hp, kota, role) VALUES
('Rizky Pratama', 'teknisi.bandung@fixit.test', '$2y$12$zAPnez7C0swa48uKAFayluc5yiLij/tmbkDi4YvjR9YHWu9l23acG', '081211112222', 'Kota Bandung', 'teknisi'),
('Siti Aminah', 'teknisi.surabaya@fixit.test', '$2y$12$zAPnez7C0swa48uKAFayluc5yiLij/tmbkDi4YvjR9YHWu9l23acG', '081233334444', 'Kota Surabaya', 'teknisi'),
('Budi Santoso', 'teknisi.yogyakarta@fixit.test', '$2y$12$zAPnez7C0swa48uKAFayluc5yiLij/tmbkDi4YvjR9YHWu9l23acG', '081255556666', 'Kota Yogyakarta', 'teknisi'),
('Dewi Lestari', 'teknisi.medan@fixit.test', '$2y$12$zAPnez7C0swa48uKAFayluc5yiLij/tmbkDi4YvjR9YHWu9l23acG', '081277778888', 'Kota Medan', 'teknisi')
ON DUPLICATE KEY UPDATE
  nama = VALUES(nama),
  password_hash = VALUES(password_hash),
  no_hp = VALUES(no_hp),
  kota = VALUES(kota),
  role = 'teknisi';

UPDATE technician_profiles tp
JOIN users u ON u.id = tp.user_id
SET tp.nama_toko = 'FIXIT Computer Service'
WHERE u.email = 'teknisi@fixit.test'
  AND (tp.nama_toko IS NULL OR tp.nama_toko = '');

INSERT INTO technician_profiles
  (user_id, nama_toko, alamat, keterampilan, status, diverifikasi_oleh, diverifikasi_pada, cv_path, cv_nama)
SELECT u.id, 'Rizky Computer', 'Jl. Cihampelas No. 88, Bandung',
       'Layanan ganti panel LCD, perbaikan engsel, penggantian baterai, dan cek daya laptop.',
       'terverifikasi', (SELECT id FROM users WHERE role = 'admin' ORDER BY id LIMIT 1), NOW(),
       'storage/cv/contoh-cv-rizky-pratama.pdf', 'CV-Rizky-Pratama.pdf'
FROM users u WHERE u.email = 'teknisi.bandung@fixit.test'
ON DUPLICATE KEY UPDATE
  nama_toko = VALUES(nama_toko), alamat = VALUES(alamat), keterampilan = VALUES(keterampilan),
  status = 'terverifikasi', diverifikasi_oleh = VALUES(diverifikasi_oleh), diverifikasi_pada = VALUES(diverifikasi_pada),
  cv_path = VALUES(cv_path), cv_nama = VALUES(cv_nama);

INSERT INTO technician_profiles
  (user_id, nama_toko, alamat, keterampilan, status, diverifikasi_oleh, diverifikasi_pada, cv_path, cv_nama)
SELECT u.id, 'Siti Laptop Care', 'Jl. Rungkut Industri No. 21, Surabaya',
       'Perawatan performa laptop, upgrade SSD/RAM, instalasi ulang sistem, dan pemulihan data ringan.',
       'terverifikasi', (SELECT id FROM users WHERE role = 'admin' ORDER BY id LIMIT 1), NOW(),
       'storage/cv/contoh-cv-siti-aminah.pdf', 'CV-Siti-Aminah.pdf'
FROM users u WHERE u.email = 'teknisi.surabaya@fixit.test'
ON DUPLICATE KEY UPDATE
  nama_toko = VALUES(nama_toko), alamat = VALUES(alamat), keterampilan = VALUES(keterampilan),
  status = 'terverifikasi', diverifikasi_oleh = VALUES(diverifikasi_oleh), diverifikasi_pada = VALUES(diverifikasi_pada),
  cv_path = VALUES(cv_path), cv_nama = VALUES(cv_nama);

INSERT INTO technician_profiles
  (user_id, nama_toko, alamat, keterampilan, status, diverifikasi_oleh, diverifikasi_pada, cv_path, cv_nama)
SELECT u.id, 'Budi Tech Service', 'Jl. Kaliurang KM 5, Yogyakarta',
       'Servis baterai, masalah panas berlebih, perbaikan konektor charger, dan jaringan Wi-Fi.',
       'terverifikasi', (SELECT id FROM users WHERE role = 'admin' ORDER BY id LIMIT 1), NOW(),
       'storage/cv/contoh-cv-budi-santoso.pdf', 'CV-Budi-Santoso.pdf'
FROM users u WHERE u.email = 'teknisi.yogyakarta@fixit.test'
ON DUPLICATE KEY UPDATE
  nama_toko = VALUES(nama_toko), alamat = VALUES(alamat), keterampilan = VALUES(keterampilan),
  status = 'terverifikasi', diverifikasi_oleh = VALUES(diverifikasi_oleh), diverifikasi_pada = VALUES(diverifikasi_pada),
  cv_path = VALUES(cv_path), cv_nama = VALUES(cv_nama);

INSERT INTO technician_profiles
  (user_id, nama_toko, alamat, keterampilan, status, diverifikasi_oleh, diverifikasi_pada, cv_path, cv_nama)
SELECT u.id, 'Dewi Gadget Repair', 'Jl. Gatot Subroto No. 45, Medan',
       'Perbaikan layar, upgrade penyimpanan, pembersihan sistem, dan penanganan laptop lemot.',
       'terverifikasi', (SELECT id FROM users WHERE role = 'admin' ORDER BY id LIMIT 1), NOW(),
       'storage/cv/contoh-cv-dewi-lestari.pdf', 'CV-Dewi-Lestari.pdf'
FROM users u WHERE u.email = 'teknisi.medan@fixit.test'
ON DUPLICATE KEY UPDATE
  nama_toko = VALUES(nama_toko), alamat = VALUES(alamat), keterampilan = VALUES(keterampilan),
  status = 'terverifikasi', diverifikasi_oleh = VALUES(diverifikasi_oleh), diverifikasi_pada = VALUES(diverifikasi_pada),
  cv_path = VALUES(cv_path), cv_nama = VALUES(cv_nama);

INSERT IGNORE INTO technician_skills (technician_user_id, category_id)
SELECT u.id, c.id
FROM users u
JOIN categories c ON c.id IN (1, 2)
WHERE u.email = 'teknisi.bandung@fixit.test';

INSERT IGNORE INTO technician_skills (technician_user_id, category_id)
SELECT u.id, c.id
FROM users u
JOIN categories c ON c.id IN (3, 4)
WHERE u.email = 'teknisi.surabaya@fixit.test';

INSERT IGNORE INTO technician_skills (technician_user_id, category_id)
SELECT u.id, c.id
FROM users u
JOIN categories c ON c.id IN (2, 3, 5)
WHERE u.email = 'teknisi.yogyakarta@fixit.test';

INSERT IGNORE INTO technician_skills (technician_user_id, category_id)
SELECT u.id, c.id
FROM users u
JOIN categories c ON c.id IN (1, 3, 4)
WHERE u.email = 'teknisi.medan@fixit.test';
