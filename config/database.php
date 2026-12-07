<?php

/**
 * Konfigurasi koneksi database FIXIT.
 * Mendukung variabel environment (Railway, Docker, Cloud) dengan fallback ke XAMPP lokal.
 */

$host = 'localhost';
$port = '3306';
$user = 'root';
$pass = '';
$db   = 'fixit';

$dbUrl = getenv('DATABASE_URL') ?: (getenv('MYSQL_URL') ?: (getenv('MYSQL_PRIVATE_URL') ?: null));

if ($dbUrl) {
    $parts = parse_url($dbUrl);
    if (!empty($parts['host'])) {
        $host = $parts['host'];
        $port = (string) ($parts['port'] ?? '3306');
        $user = $parts['user'] ?? 'root';
        $pass = $parts['pass'] ?? '';
        $db   = ltrim($parts['path'] ?? 'fixit', '/');
    }
} else {
    $host = getenv('MYSQLHOST') ?: (getenv('MYSQL_HOST') ?: (getenv('DB_HOST') ?: 'localhost'));
    $port = (string) (getenv('MYSQLPORT') ?: (getenv('MYSQL_PORT') ?: (getenv('DB_PORT') ?: '3306')));
    $user = getenv('MYSQLUSER') ?: (getenv('MYSQL_USER') ?: (getenv('DB_USER') ?: 'root'));
    $pass = getenv('MYSQLPASSWORD') !== false ? (string) getenv('MYSQLPASSWORD') : (getenv('MYSQL_PASSWORD') !== false ? (string) getenv('MYSQL_PASSWORD') : (getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : ''));
    $db   = getenv('MYSQLDATABASE') ?: (getenv('MYSQL_DATABASE') ?: (getenv('DB_NAME') ?: 'fixit'));
}

try {
    $dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    if (defined('PDO::MYSQL_ATTR_MULTI_STATEMENTS')) {
        $options[PDO::MYSQL_ATTR_MULTI_STATEMENTS] = true;
    }

    $pdo = new PDO($dsn, $user, $pass, $options);

    // Otomatis inisialisasi tabel jika database baru/kosong (misal saat deploy awal di cloud/Railway)
    try {
        $tableCheck = $pdo->query("SHOW TABLES LIKE 'rules'")->fetch();
        if (!$tableCheck) {
            $sqlFile = dirname(__DIR__) . '/database/fixit.sql';
            if (file_exists($sqlFile)) {
                $sql = file_get_contents($sqlFile);
                if ($sql) {
                    $sql = preg_replace('/\bCREATE\s+DATABASE\b[^;]+;/is', '', $sql);
                    $sql = preg_replace('/\bUSE\b\s+[^;]+;/is', '', $sql);

                    $lines = explode("\n", $sql);
                    $clean = '';
                    foreach ($lines as $line) {
                        $trimmed = trim($line);
                        if (str_starts_with($trimmed, '--') || str_starts_with($trimmed, '#')) {
                            continue;
                        }
                        $clean .= $line . "\n";
                    }

                    $queries = array_filter(array_map('trim', explode(';', $clean)));
                    foreach ($queries as $query) {
                        if ($query !== '') {
                            $pdo->exec($query);
                        }
                    }
                }
            }
        }
    } catch (Throwable $migrationError) {
        error_log('Database auto-init error: ' . $migrationError->getMessage());
        throw new RuntimeException('Inisialisasi database otomatis gagal: ' . $migrationError->getMessage(), 0, $migrationError);
    }

    // Pastikan tabel token lupa kata sandi tersedia pada database lama.
    try {
        $resetTableCheck = $pdo->query("SHOW TABLES LIKE 'password_resets'")->fetch();
        if (!$resetTableCheck) {
            $pdo->exec(
                'CREATE TABLE IF NOT EXISTS password_resets (
                    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    user_id INT UNSIGNED NOT NULL,
                    token_hash CHAR(64) NOT NULL,
                    expires_at DATETIME NOT NULL,
                    used_at DATETIME NULL DEFAULT NULL,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    requested_ip VARCHAR(45) NULL DEFAULT NULL,
                    UNIQUE KEY uq_password_resets_token (token_hash),
                    KEY idx_password_resets_user (user_id),
                    KEY idx_password_resets_expires (expires_at),
                    CONSTRAINT fk_password_resets_user FOREIGN KEY (user_id)
                        REFERENCES users (id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
        }
    } catch (Throwable $resetMigrationError) {
        error_log('Database auto-init password_resets error: ' . $resetMigrationError->getMessage());
    }

    // Pastikan kolom komponen untuk viewer 3D solusi tersedia pada database lama.
    try {
        $solutionsTableCheck = $pdo->query("SHOW TABLES LIKE 'solutions'")->fetch();
        if ($solutionsTableCheck) {
            $solutionColumns = [];
            foreach ($pdo->query('SHOW COLUMNS FROM solutions')->fetchAll() as $column) {
                $solutionColumns[$column['Field']] = $column;
            }

            if (!isset($solutionColumns['komponen'])) {
                $pdo->exec("ALTER TABLE solutions ADD COLUMN komponen VARCHAR(32) NOT NULL DEFAULT 'umum' AFTER butuh_teknisi");

                $backfillKomponen = [
                    "UPDATE solutions SET komponen = 'layar' WHERE cause_id = 1",
                    "UPDATE solutions SET komponen = CASE urutan WHEN 1 THEN 'daya' WHEN 2 THEN 'ram' WHEN 3 THEN 'ram' ELSE 'motherboard' END WHERE cause_id = 2",
                    "UPDATE solutions SET komponen = CASE urutan WHEN 1 THEN 'daya' WHEN 2 THEN 'ram' ELSE 'motherboard' END WHERE cause_id = 3",
                    "UPDATE solutions SET komponen = CASE urutan WHEN 1 THEN 'daya' WHEN 2 THEN 'daya' ELSE 'motherboard' END WHERE cause_id = 4",
                    "UPDATE solutions SET komponen = 'baterai' WHERE cause_id = 5",
                    "UPDATE solutions SET komponen = 'daya' WHERE cause_id = 6",
                    "UPDATE solutions SET komponen = 'kipas' WHERE cause_id = 7",
                    "UPDATE solutions SET komponen = 'penyimpanan' WHERE cause_id = 8",
                    "UPDATE solutions SET komponen = 'sistem' WHERE cause_id = 9",
                    "UPDATE solutions SET komponen = CASE urutan WHEN 1 THEN 'aplikasi' WHEN 2 THEN 'aplikasi' ELSE 'ram' END WHERE cause_id = 10",
                    "UPDATE solutions SET komponen = CASE urutan WHEN 1 THEN 'jaringan' WHEN 2 THEN 'jaringan' WHEN 3 THEN 'driver' ELSE 'motherboard' END WHERE cause_id = 11",
                    "UPDATE solutions SET komponen = 'keyboard' WHERE cause_id = 12",
                    "UPDATE solutions SET komponen = CASE urutan WHEN 3 THEN 'driver' ELSE 'port' END WHERE cause_id = 13",
                    "UPDATE solutions SET komponen = CASE urutan WHEN 4 THEN 'sistem' ELSE 'keamanan' END WHERE cause_id = 14",
                    "UPDATE solutions SET komponen = 'berkas' WHERE cause_id = 15",
                ];
                foreach ($backfillKomponen as $queryKomponen) {
                    $pdo->exec($queryKomponen);
                }
            }
        }
    } catch (Throwable $solusi3dMigrationError) {
        error_log('Database auto-init solusi 3d error: ' . $solusi3dMigrationError->getMessage());
    }

    // Migrasi tag komponen software (v2) untuk database yang sudah punya kolom komponen.
    try {
        $solutionsTableCheckV2 = $pdo->query("SHOW TABLES LIKE 'solutions'")->fetch();
        if ($solutionsTableCheckV2) {
            $perluMigrasiKomponenV2 = (int) $pdo->query(
                "SELECT COUNT(*) FROM solutions WHERE
                    (cause_id = 9 AND komponen = 'penyimpanan')
                    OR (cause_id = 10 AND urutan IN (1, 2) AND komponen = 'umum')
                    OR (cause_id = 11 AND urutan IN (1, 2) AND komponen = 'umum')
                    OR (cause_id = 11 AND urutan = 3 AND komponen = 'motherboard')
                    OR (cause_id = 13 AND urutan = 3 AND komponen = 'port')
                    OR (cause_id = 14 AND komponen = 'penyimpanan')
                    OR (cause_id = 15 AND komponen = 'penyimpanan')"
            )->fetchColumn();

            if ($perluMigrasiKomponenV2 > 0) {
                $migrasiKomponenV2 = [
                    "UPDATE solutions SET komponen = 'sistem' WHERE cause_id = 9 AND komponen = 'penyimpanan'",
                    "UPDATE solutions SET komponen = 'aplikasi' WHERE cause_id = 10 AND urutan IN (1, 2) AND komponen = 'umum'",
                    "UPDATE solutions SET komponen = 'jaringan' WHERE cause_id = 11 AND urutan IN (1, 2) AND komponen = 'umum'",
                    "UPDATE solutions SET komponen = 'driver' WHERE cause_id = 11 AND urutan = 3 AND komponen = 'motherboard'",
                    "UPDATE solutions SET komponen = 'driver' WHERE cause_id = 13 AND urutan = 3 AND komponen = 'port'",
                    "UPDATE solutions SET komponen = 'keamanan' WHERE cause_id = 14 AND urutan IN (1, 2, 3) AND komponen = 'penyimpanan'",
                    "UPDATE solutions SET komponen = 'sistem' WHERE cause_id = 14 AND urutan = 4 AND komponen = 'penyimpanan'",
                    "UPDATE solutions SET komponen = 'berkas' WHERE cause_id = 15 AND komponen = 'penyimpanan'",
                ];
                foreach ($migrasiKomponenV2 as $queryKomponenV2) {
                    $pdo->exec($queryKomponenV2);
                }
            }
        }
    } catch (Throwable $solusi3dV2MigrationError) {
        error_log('Database auto-init solusi 3d v2 error: ' . $solusi3dV2MigrationError->getMessage());
    }

    // Migrasi aksi viewer 3D (v3). Hanya berjalan saat kolom baru dibuat atau
    // saat seluruh langkah masih memakai aksi default, agar pilihan admin aman.
    try {
        $solutionsTableCheckV3 = $pdo->query("SHOW TABLES LIKE 'solutions'")->fetch();
        if ($solutionsTableCheckV3) {
            $solutionColumnsV3 = [];
            foreach ($pdo->query('SHOW COLUMNS FROM solutions')->fetchAll() as $column) {
                $solutionColumnsV3[$column['Field']] = $column;
            }

            $kolomAksiBaru = !isset($solutionColumnsV3['aksi']);
            if ($kolomAksiBaru) {
                $pdo->exec("ALTER TABLE solutions ADD COLUMN aksi VARCHAR(48) NOT NULL DEFAULT 'auto' AFTER komponen");
            }

            $perluMigrasiAksiV3 = $kolomAksiBaru;
            if (!$perluMigrasiAksiV3) {
                $jumlahAksiTerisi = (int) $pdo->query("SELECT COUNT(*) FROM solutions WHERE aksi <> 'auto'")->fetchColumn();
                $perluMigrasiAksiV3 = $jumlahAksiTerisi === 0;
            }

            if ($perluMigrasiAksiV3) {
                $migrasiAksiV3 = [
                    "UPDATE solutions SET aksi = CASE urutan WHEN 1 THEN 'simpan_kerja' WHEN 2 THEN 'layar_eksternal' WHEN 3 THEN 'peringatan' ELSE 'serah_teknisi' END WHERE cause_id = 1 AND aksi = 'auto'",
                    "UPDATE solutions SET aksi = CASE urutan WHEN 1 THEN 'lepas_charger_baterai' WHEN 2 THEN 'pasang_ram' WHEN 3 THEN 'uji_ram' ELSE 'serah_teknisi' END WHERE cause_id = 2 AND aksi = 'auto'",
                    "UPDATE solutions SET aksi = CASE urutan WHEN 1 THEN 'lepas_charger' WHEN 2 THEN 'pasang_ram' WHEN 3 THEN 'pola_beep' ELSE 'serah_teknisi' END WHERE cause_id = 3 AND aksi = 'auto'",
                    "UPDATE solutions SET aksi = CASE urutan WHEN 1 THEN 'cek_charger' WHEN 2 THEN 'power_drain' WHEN 3 THEN 'peringatan' ELSE 'serah_teknisi' END WHERE cause_id = 4 AND aksi = 'auto'",
                    "UPDATE solutions SET aksi = CASE urutan WHEN 1 THEN 'charger_resmi' WHEN 2 THEN 'baterai_kembung' WHEN 3 THEN 'ganti_baterai' ELSE 'kalibrasi_baterai' END WHERE cause_id = 5 AND aksi = 'auto'",
                    "UPDATE solutions SET aksi = CASE urutan WHEN 1 THEN 'ganti_charger' WHEN 2 THEN 'cek_charger' WHEN 3 THEN 'ganti_charger' ELSE 'cek_port_daya' END WHERE cause_id = 6 AND aksi = 'auto'",
                    "UPDATE solutions SET aksi = CASE urutan WHEN 1 THEN 'ventilasi' WHEN 2 THEN 'bersihkan_debu' WHEN 3 THEN 'cooling_pad' ELSE 'thermal_paste' END WHERE cause_id = 7 AND aksi = 'auto'",
                    "UPDATE solutions SET aksi = CASE urutan WHEN 1 THEN 'backup_data' WHEN 2 THEN 'hentikan_pemakaian' WHEN 3 THEN 'jangan_jatuhkan' ELSE 'ganti_drive' END WHERE cause_id = 8 AND aksi = 'auto'",
                    "UPDATE solutions SET aksi = CASE urutan WHEN 1 THEN 'safe_mode' WHEN 2 THEN 'pulihkan_sistem' WHEN 3 THEN 'media_instalasi' ELSE 'instal_ulang' END WHERE cause_id = 9 AND aksi = 'auto'",
                    "UPDATE solutions SET aksi = CASE urutan WHEN 1 THEN 'tutup_tab' WHEN 2 THEN 'startup' ELSE 'tambah_ram' END WHERE cause_id = 10 AND aksi = 'auto'",
                    "UPDATE solutions SET aksi = CASE urutan WHEN 1 THEN 'mode_pesawat' WHEN 2 THEN 'restart_router' WHEN 3 THEN 'driver_wifi' ELSE 'cek_modul_wifi' END WHERE cause_id = 11 AND aksi = 'auto'",
                    "UPDATE solutions SET aksi = CASE urutan WHEN 1 THEN 'bersihkan_keyboard' WHEN 2 THEN 'keyboard_eksternal' WHEN 3 THEN 'cek_konektor_keyboard' ELSE 'ganti_keyboard' END WHERE cause_id = 12 AND aksi = 'auto'",
                    "UPDATE solutions SET aksi = CASE urutan WHEN 1 THEN 'usb_port_lain' WHEN 2 THEN 'uji_perangkat_lain' WHEN 3 THEN 'driver_usb' ELSE 'serah_teknisi' END WHERE cause_id = 13 AND aksi = 'auto'",
                    "UPDATE solutions SET aksi = CASE urutan WHEN 1 THEN 'scan_antivirus' WHEN 2 THEN 'hapus_ekstensi' WHEN 3 THEN 'update_sistem' ELSE 'backup_instal_ulang' END WHERE cause_id = 14 AND aksi = 'auto'",
                    "UPDATE solutions SET aksi = CASE urutan WHEN 1 THEN 'kosongkan_recycle_bin' WHEN 2 THEN 'hapus_file_besar' WHEN 3 THEN 'pindah_data' ELSE 'ruang_kosong' END WHERE cause_id = 15 AND aksi = 'auto'",
                ];
                foreach ($migrasiAksiV3 as $queryAksiV3) {
                    $pdo->exec($queryAksiV3);
                }
            }
        }
    } catch (Throwable $solusi3dV3MigrationError) {
        error_log('Database auto-init solusi 3d v3 error: ' . $solusi3dV3MigrationError->getMessage());
    }

    // Pastikan kolom dan tabel fitur teknisi tersedia pada database lama.
    try {
        $userColumns = [];
        foreach ($pdo->query('SHOW COLUMNS FROM users')->fetchAll() as $column) {
            $userColumns[$column['Field']] = $column;
        }

        if (!isset($userColumns['no_hp'])) {
            $pdo->exec('ALTER TABLE users ADD COLUMN no_hp VARCHAR(20) NULL AFTER password_hash');
        }
        if (!isset($userColumns['kota'])) {
            $pdo->exec('ALTER TABLE users ADD COLUMN kota VARCHAR(100) NULL AFTER no_hp');
        }
        if (isset($userColumns['role']) && !str_contains((string) $userColumns['role']['Type'], 'teknisi')) {
            $pdo->exec("ALTER TABLE users MODIFY role ENUM('user', 'admin', 'teknisi') NOT NULL DEFAULT 'user'");
        }

        $tabelTeknisi = [
            'technician_profiles' => "CREATE TABLE IF NOT EXISTS technician_profiles (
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
                CONSTRAINT fk_tp_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
                CONSTRAINT fk_tp_admin FOREIGN KEY (diverifikasi_oleh) REFERENCES users (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            'technician_skills' => "CREATE TABLE IF NOT EXISTS technician_skills (
                technician_user_id INT UNSIGNED NOT NULL,
                category_id INT UNSIGNED NOT NULL,
                PRIMARY KEY (technician_user_id, category_id),
                KEY idx_ts_category (category_id),
                CONSTRAINT fk_ts_user FOREIGN KEY (technician_user_id) REFERENCES users (id) ON DELETE CASCADE,
                CONSTRAINT fk_ts_category FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            'technician_offers' => "CREATE TABLE IF NOT EXISTS technician_offers (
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
                CONSTRAINT fk_offer_diagnosis FOREIGN KEY (diagnosis_id) REFERENCES diagnoses (id) ON DELETE CASCADE,
                CONSTRAINT fk_offer_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
                CONSTRAINT fk_offer_teknisi FOREIGN KEY (teknisi_id) REFERENCES users (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            'messages' => "CREATE TABLE IF NOT EXISTS messages (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                offer_id BIGINT UNSIGNED NOT NULL,
                sender_id INT UNSIGNED NOT NULL,
                isi TEXT NOT NULL,
                dibaca_pada DATETIME NULL,
                dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY idx_msg_offer (offer_id, id),
                KEY idx_msg_unread (offer_id, dibaca_pada),
                CONSTRAINT fk_msg_offer FOREIGN KEY (offer_id) REFERENCES technician_offers (id) ON DELETE CASCADE,
                CONSTRAINT fk_msg_sender FOREIGN KEY (sender_id) REFERENCES users (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            'technician_ratings' => "CREATE TABLE IF NOT EXISTS technician_ratings (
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
                CONSTRAINT fk_rating_offer FOREIGN KEY (offer_id) REFERENCES technician_offers (id) ON DELETE CASCADE,
                CONSTRAINT fk_rating_teknisi FOREIGN KEY (teknisi_id) REFERENCES users (id) ON DELETE CASCADE,
                CONSTRAINT fk_rating_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
                CONSTRAINT ck_rating_bintang CHECK (bintang BETWEEN 1 AND 5)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ];

        foreach ($tabelTeknisi as $namaTabel => $sqlTabel) {
            $cek = $pdo->query("SHOW TABLES LIKE " . $pdo->quote($namaTabel))->fetch();
            if (!$cek) {
                $pdo->exec($sqlTabel);
            }
        }

        $profilTeknisiColumns = [];
        foreach ($pdo->query('SHOW COLUMNS FROM technician_profiles')->fetchAll() as $column) {
            $profilTeknisiColumns[$column['Field']] = $column;
        }
        if (!isset($profilTeknisiColumns['nama_toko'])) {
            $pdo->exec('ALTER TABLE technician_profiles ADD COLUMN nama_toko VARCHAR(150) NULL AFTER user_id');
        }
        if (!isset($profilTeknisiColumns['link_maps'])) {
            $pdo->exec('ALTER TABLE technician_profiles ADD COLUMN link_maps VARCHAR(500) NULL AFTER keterampilan');
        }
        if (!isset($profilTeknisiColumns['cv_path'])) {
            $pdo->exec('ALTER TABLE technician_profiles ADD COLUMN cv_path VARCHAR(255) NULL AFTER link_maps');
        }
        if (!isset($profilTeknisiColumns['cv_nama'])) {
            $pdo->exec('ALTER TABLE technician_profiles ADD COLUMN cv_nama VARCHAR(255) NULL AFTER cv_path');
        }
    } catch (Throwable $teknisiMigrationError) {
        error_log('Database auto-init teknisi error: ' . $teknisiMigrationError->getMessage());
    }
} catch (Throwable $e) {
    http_response_code(500);
    $isCloud = (bool) (getenv('PORT') || getenv('RAILWAY_ENVIRONMENT') || file_exists('/.dockerenv'));
    $hint = '';
    if ($isCloud && $host === 'localhost') {
        $hint = '<br><br><strong>Penyebab:</strong> Aplikasi berjalan di Railway tetapi variabel database belum dihubungkan ke service ini. '
              . 'Buka service <strong>fixit</strong> di Railway &rarr; tab <strong>Variables</strong> &rarr; tambahkan variabel <strong>DATABASE_URL</strong> '
              . 'yang mereferensikan service MySQL Anda.';
    }
    exit(
        'Koneksi database gagal. Pastikan MySQL berjalan dan database <strong>' . htmlspecialchars($db) . '</strong> sudah diimpor. '
        . 'Detail: ' . htmlspecialchars($e->getMessage())
        . $hint
    );
}
