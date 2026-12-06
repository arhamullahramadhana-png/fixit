<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_login();
if (!is_post()) {
    redirect('/pages/teknisi.php');
}

csrf_verify();

$pengguna = current_user();
$userId = (int) $pengguna['id'];
$diagnosisId = post_int('diagnosis_id');
$teknisiId = post_int('teknisi_id');
$pesan = post_str('pesan');

if (!is_teknisi()) {
    if ($diagnosisId <= 0 || $teknisiId <= 0) {
        flash('error', 'Data undangan tidak lengkap.');
        redirect('/pages/teknisi.php');
    }

    if ($pesan === '' || mb_strlen($pesan) < 5) {
        flash('error', 'Tulis pesan singkat minimal 5 karakter.');
        redirect('/pages/teknisi_detail.php?id=' . $teknisiId . '&diagnosis=' . $diagnosisId);
    }

    $diagnosis = $repo->diagnosis($diagnosisId);
    if (!$diagnosis || (int) $diagnosis['user_id'] !== $userId) {
        flash('error', 'Diagnosis tidak ditemukan.');
        redirect('/pages/riwayat.php');
    }

    try {
        $repo->createOffer($diagnosisId, $userId, $teknisiId, 'user', mb_substr($pesan, 0, 500));
        flash('success', 'Undangan terkirim. Tunggu teknisi menerima, lalu chat akan terbuka.');
        redirect('/pages/pesan.php');
    } catch (InvalidArgumentException $e) {
        flash('error', $e->getMessage());
        redirect('/pages/teknisi_detail.php?id=' . $teknisiId . '&diagnosis=' . $diagnosisId);
    } catch (Throwable $e) {
        error_log('Undang teknisi gagal: ' . $e->getMessage());
        flash('error', 'Undangan gagal dikirim. Coba lagi.');
        redirect('/pages/teknisi_detail.php?id=' . $teknisiId);
    }
}

flash('error', 'Teknisi tidak dapat mengundang teknisi lain.');
redirect('/pages/teknisi_dashboard.php');
