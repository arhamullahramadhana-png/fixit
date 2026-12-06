<?php

declare(strict_types=1);

/**
 * Bagian rekomendasi teknisi pada halaman hasil diagnosis dan detail riwayat.
 * Variabel yang harus tersedia: $repo, $diagnosisId, dan $pemilikDiagnosis.
 */
if (!isset($repo, $diagnosisId) || (int) $diagnosisId <= 0) {
    return;
}

$pemilikDiagnosis = $pemilikDiagnosis ?? null;
$aktif = $repo->activeOfferForDiagnosis((int) $diagnosisId);
$bolehUndang = is_logged_in()
    && $pemilikDiagnosis !== null
    && (int) $pemilikDiagnosis === (int) current_user()['id'];
$rekomendasi = [];

if (!$aktif) {
    $userIdRekomendasi = $bolehUndang ? (int) current_user()['id'] : 0;
    $rekomendasi = $repo->recommendedTechniciansForDiagnosis(
        (int) $diagnosisId,
        $userIdRekomendasi,
        3
    );
}
?>
<section class="recommend-section">
    <div class="section-head">
        <div>
            <h2>Teknisi yang cocok</h2>
            <p>Dipilih dari teknisi terverifikasi berdasarkan kategori gejala, rating, dan kota.</p>
        </div>
        <a class="btn btn-ghost btn-sm" href="<?= url('/pages/teknisi.php') ?>">Lihat semua teknisi</a>
    </div>

    <?php if ($aktif): ?>
        <div class="active-consultation">
            <div>
                <span class="badge badge-green"><?= $aktif['status'] === 'selesai' ? 'Konsultasi selesai' : 'Sedang ditangani' ?></span>
                <h3><?= e(trim((string) ($aktif['toko_teknisi'] ?? '')) ?: $aktif['nama_teknisi']) ?></h3>
                <p class="small muted mb-0">
                    <?php if (!empty($aktif['toko_teknisi'])): ?>
                        Teknisi: <?= e($aktif['nama_teknisi']) ?> &middot;
                    <?php endif; ?>
                    Teknisi ini sudah menerima pengajuan untuk diagnosis Anda.
                </p>
            </div>
            <a class="btn btn-primary" href="<?= url('/pages/percakapan.php?id=' . (int) $aktif['id']) ?>">
                <?= $aktif['status'] === 'selesai' ? 'Lihat percakapan' : 'Buka chat' ?>
            </a>
        </div>
    <?php else: ?>
        <?php if (!$rekomendasi): ?>
            <div class="callout">
                <div>
                    <strong>Belum ada teknisi yang cocok</strong>
                    <p class="small muted mb-0">Anda tetap dapat menjelajahi direktori teknisi terverifikasi.</p>
                </div>
                <a class="btn btn-outline" href="<?= url('/pages/teknisi.php') ?>">Cari teknisi</a>
            </div>
        <?php else: ?>
            <div class="tech-grid tech-grid-compact">
                <?php foreach ($rekomendasi as $item): ?>
                    <?php
                    $idPrefix = 'utama-' . (int) $item['user_id'];
                    require __DIR__ . '/teknisi_rekomendasi_card.php';
                    ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (!is_logged_in()): ?>
            <div class="callout">
                <div>
                    <strong>Masuk untuk mengundang teknisi</strong>
                    <p class="small muted mb-0">Rekomendasi tetap bisa dilihat tanpa akun. Untuk mengirim undangan dan membuka chat, masuk atau daftar terlebih dahulu.</p>
                </div>
                <div class="filter-actions">
                    <a class="btn btn-primary" href="<?= url('/pages/login.php') ?>">Masuk</a>
                    <a class="btn btn-outline" href="<?= url('/pages/daftar.php') ?>">Daftar</a>
                </div>
            </div>
        <?php elseif (!$bolehUndang): ?>
            <div class="callout">
                <div>
                    <strong>Hasil ini belum terhubung ke akun Anda</strong>
                    <p class="small muted mb-0">Lakukan diagnosis ulang setelah masuk agar hasil tersimpan dan teknisi dapat diundang.</p>
                </div>
                <a class="btn btn-primary" href="<?= url('/pages/diagnosis.php') ?>">Diagnosis ulang</a>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>
