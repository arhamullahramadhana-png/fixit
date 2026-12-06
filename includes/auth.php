<?php

declare(strict_types=1);

/** Wajib masuk sebelum mengakses halaman. */
function require_login(): void
{
    if (!is_logged_in()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? url('/pages/riwayat.php');
        flash('error', 'Silakan masuk terlebih dahulu untuk membuka halaman ini.');
        redirect('/pages/login.php');
    }
}

/** Wajib memiliki peran admin. */
function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        flash('error', 'Halaman tersebut hanya dapat diakses oleh admin.');
        redirect('/index.php');
    }
}

function is_teknisi(): bool
{
    return is_logged_in() && ($_SESSION['user']['role'] ?? '') === 'teknisi';
}

/** Wajib memiliki peran teknisi. */
function require_teknisi(): void
{
    require_login();
    if (!is_teknisi()) {
        flash('error', 'Halaman tersebut hanya dapat diakses oleh teknisi.');
        redirect('/index.php');
    }
}

/** Wajib teknisi yang sudah diverifikasi admin. */
function require_teknisi_verified(): array
{
    require_teknisi();
    global $repo;

    $userId = (int) current_user()['id'];
    $profil = $repo->technicianProfile($userId);
    if (!$profil || $profil['status'] !== 'terverifikasi') {
        flash('error', 'Profil teknisi Anda belum terverifikasi. Lengkapi profil atau tunggu peninjauan admin.');
        redirect('/pages/teknisi_dashboard.php');
    }

    return $profil;
}

/** Ambil pengajuan bila pengguna adalah salah satu pihak di dalamnya. */
function require_offer_participant(int $offerId): array
{
    require_login();
    global $repo;

    $userId = (int) current_user()['id'];
    $offer = $repo->offer($offerId);
    if (!$offer || ((int) $offer['user_id'] !== $userId && (int) $offer['teknisi_id'] !== $userId)) {
        flash('error', 'Percakapan tidak ditemukan.');
        redirect('/pages/pesan.php');
    }

    return $offer;
}

/** Ambil diagnosis bila pengguna adalah pemiliknya. */
function require_diagnosis_owner(int $diagnosisId): array
{
    require_login();
    global $repo;

    $userId = (int) current_user()['id'];
    $diagnosis = $repo->diagnosis($diagnosisId);
    if (!$diagnosis || (int) $diagnosis['user_id'] !== $userId) {
        flash('error', 'Diagnosis tidak ditemukan.');
        redirect('/pages/riwayat.php');
    }

    return $diagnosis;
}

/**
 * Cari token reset yang masih valid, beserta data penggunanya.
 * Token disimpan sebagai hash SHA-256 di database.
 */
function password_reset_find(PDO $pdo, string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT pr.id, pr.user_id, pr.expires_at, pr.used_at, u.nama, u.email
         FROM password_resets pr
         JOIN users u ON u.id = pr.user_id
         WHERE pr.token_hash = ?
         LIMIT 1'
    );
    $stmt->execute([hash('sha256', $token)]);
    $row = $stmt->fetch();

    if (!$row || $row['used_at'] !== null) {
        return null;
    }

    $expires = strtotime((string) $row['expires_at']);
    if ($expires === false || $expires < time()) {
        return null;
    }

    return $row;
}

/**
 * Buat token reset baru untuk satu pengguna.
 * Mengembalikan token mentah (untuk dikirim lewat email) atau null bila
 * permintaan masih dalam masa tenggang.
 */
function password_reset_create(
    PDO $pdo,
    int $userId,
    ?string $ip = null,
    int $cooldown = 60,
    int $ttl = 3600
): ?string {
    $last = $pdo->prepare('SELECT created_at FROM password_resets WHERE user_id = ? ORDER BY id DESC LIMIT 1');
    $last->execute([$userId]);
    $recent = $last->fetch();

    if ($recent) {
        $lastTs = strtotime((string) $recent['created_at']);
        if ($lastTs !== false && (time() - $lastTs) < $cooldown) {
            return null;
        }
    }

    $pdo->prepare('DELETE FROM password_resets WHERE user_id = ?')->execute([$userId]);

    $token = bin2hex(random_bytes(32));
    $stmt = $pdo->prepare(
        'INSERT INTO password_resets (user_id, token_hash, expires_at, requested_ip)
         VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([
        $userId,
        hash('sha256', $token),
        date('Y-m-d H:i:s', time() + $ttl),
        $ip,
    ]);

    return $token;
}
