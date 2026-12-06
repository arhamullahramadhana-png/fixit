<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_login();

$userId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($userId <= 0) {
    http_response_code(404);
    exit('CV tidak ditemukan.');
}

$pengguna = current_user();
if (!is_admin() && (int) $pengguna['id'] !== $userId) {
    http_response_code(403);
    exit('Anda tidak berhak mengakses CV ini.');
}

$profil = $repo->technicianProfile($userId);
$path = str_replace('\\', '/', (string) ($profil['cv_path'] ?? ''));
if (!$profil || !str_starts_with($path, 'storage/cv/')) {
    http_response_code(404);
    exit('CV tidak ditemukan.');
}

$berkas = APP_ROOT . '/' . $path;
if (!is_file($berkas)) {
    http_response_code(404);
    exit('Berkas CV tidak ditemukan.');
}

$nama = trim((string) ($profil['cv_nama'] ?? 'CV.pdf'));
$nama = preg_replace('/[^\pL\pN ._\-()]+/u', '', $nama) ?? '';
if ($nama === '') {
    $nama = 'CV.pdf';
}
if (!str_ends_with(strtolower($nama), '.pdf')) {
    $nama .= '.pdf';
}

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="CV-teknisi.pdf"; filename*=UTF-8\'\'' . rawurlencode($nama));
header('Content-Length: ' . (string) filesize($berkas));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');

readfile($berkas);
exit;
