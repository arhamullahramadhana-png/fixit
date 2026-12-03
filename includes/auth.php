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
