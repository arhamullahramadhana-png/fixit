<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_login();
if (!is_post()) {
    redirect('/pages/pesan.php');
}

csrf_verify();

$pengguna = current_user();
$userId = (int) $pengguna['id'];
$offerId = post_int('offer_id');
$aksi = post_str('aksi');
$redirect = post_str('redirect', '/pages/pesan.php');

if (!preg_match('#^/[A-Za-z0-9_\-/\.\?=&]*$#', $redirect) || str_starts_with($redirect, '//')) {
    $redirect = '/pages/pesan.php';
}

$offer = $repo->offer($offerId);
if (!$offer || ((int) $offer['user_id'] !== $userId && (int) $offer['teknisi_id'] !== $userId)) {
    flash('error', 'Pengajuan tidak ditemukan.');
    redirect($redirect);
}

try {
    if ($aksi === 'selesai') {
        if ((int) $offer['user_id'] !== $userId) {
            throw new InvalidArgumentException('Hanya pengguna pemilik diagnosis yang dapat menandai konsultasi selesai.');
        }
        $repo->completeOffer($offerId, $userId);
        flash('success', 'Konsultasi ditandai selesai. Silakan beri rating untuk teknisi.');
        redirect('/pages/percakapan.php?id=' . $offerId);
    }

    if (!in_array($aksi, ['terima', 'tolak', 'batal'], true)) {
        throw new InvalidArgumentException('Aksi tidak dikenal.');
    }

    $repo->respondToOffer($offerId, $userId, $aksi);
    flash('success', match ($aksi) {
        'terima' => 'Pengajuan diterima. Chat dan nomor kontak sudah terbuka.',
        'tolak'  => 'Pengajuan ditolak.',
        default  => 'Pengajuan dibatalkan.',
    });
} catch (InvalidArgumentException $e) {
    flash('error', $e->getMessage());
} catch (Throwable $e) {
    error_log('Aksi pengajuan gagal: ' . $e->getMessage());
    flash('error', 'Pengajuan gagal diproses. Coba lagi.');
}

redirect($redirect);
