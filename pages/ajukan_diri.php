<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_teknisi_verified();
if (!is_post()) {
    redirect('/pages/teknisi_cari.php');
}

csrf_verify();

$pengguna = current_user();
$userId = (int) $pengguna['id'];
$diagnosisId = post_int('diagnosis_id');
$pesan = post_str('pesan');

if ($diagnosisId <= 0) {
    flash('error', 'Diagnosis tidak valid.');
    redirect('/pages/teknisi_cari.php');
}

if ($pesan === '' || mb_strlen($pesan) < 10) {
    flash('error', 'Tulis pesan pengajuan minimal 10 karakter.');
    redirect('/pages/teknisi_diagnosis.php?id=' . $diagnosisId);
}

$diagnosis = $repo->diagnosisForTechnician($diagnosisId, $userId);
if (!$diagnosis) {
    flash('error', 'Diagnosis tidak tersedia untuk diajukan.');
    redirect('/pages/teknisi_cari.php');
}

try {
    $repo->createOffer($diagnosisId, (int) $diagnosis['user_id'], $userId, 'teknisi', mb_substr($pesan, 0, 500));
    flash('success', 'Pengajuan terkirim. Tunggu pengguna menerima pengajuan Anda.');
    redirect('/pages/teknisi_dashboard.php');
} catch (InvalidArgumentException $e) {
    flash('error', $e->getMessage());
    redirect('/pages/teknisi_diagnosis.php?id=' . $diagnosisId);
} catch (Throwable $e) {
    error_log('Ajukan diri gagal: ' . $e->getMessage());
    flash('error', 'Pengajuan gagal dikirim. Coba lagi.');
    redirect('/pages/teknisi_diagnosis.php?id=' . $diagnosisId);
}
