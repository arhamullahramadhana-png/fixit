<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_teknisi_verified();
$pengguna = current_user();
$userId = (int) $pengguna['id'];

$diagnosisId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$diagnosis = $repo->diagnosisForTechnician($diagnosisId, $userId);

if (!$diagnosis) {
    $pageTitle = 'Diagnosis tidak tersedia';
    require __DIR__ . '/../includes/header.php';
    ?>
    <div class="container" style="padding-top:3rem;padding-bottom:4rem">
        <div class="empty-state">
            <h2>Diagnosis tidak tersedia</h2>
            <p>Diagnosis mungkin sudah ditangani teknisi lain, lebih dari 30 hari, atau bukan diagnosis pengguna terdaftar.</p>
            <a class="btn btn-primary" href="<?= url('/pages/teknisi_cari.php') ?>">Kembali ke daftar</a>
        </div>
    </div>
    <?php
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$symptoms = $repo->diagnosisSymptoms($diagnosisId);
$results = $repo->diagnosisResults($diagnosisId);
$items = [];
foreach ($results as $item) {
    $item['solusi'] = $repo->solutionsFor((int) $item['cause_id']);
    $items[] = $item;
}

$offerSaya = $repo->offerForDiagnosisAndTechnician($diagnosisId, $userId);
$aktif = $repo->activeOfferForDiagnosis($diagnosisId);
$offerLengkap = $offerSaya ? $repo->offer((int) $offerSaya['id']) : null;
$bisaAjukan = !$offerSaya && !$aktif;

$tombolKembaliInline = true;
$pageTitle = 'Detail diagnosis';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <div class="page-crumb">
            <?php require __DIR__ . '/../includes/back_link.php'; ?>
            <nav class="breadcrumb" aria-label="Remah roti">
                <a href="<?= url('/index.php') ?>">Beranda</a>
                <span>/</span>
                <a href="<?= url('/pages/teknisi_dashboard.php') ?>">Dashboard teknisi</a>
                <span>/</span>
                <a href="<?= url('/pages/teknisi_cari.php') ?>">Diagnosis terbuka</a>
                <span>/</span>
                <span>Detail</span>
            </nav>
        </div>
        <h1>Detail diagnosis</h1>
        <p>Identitas pengguna disamarkan sampai pengajuan Anda diterima.</p>
    </div>
</div>

<div class="container profile-wrap">
    <div class="profile-grid">
        <div class="profile-main">
            <div class="result-summary">
                <div>
                    <div class="offer-title">
                        <span class="user-avatar" aria-hidden="true"><?= e(inisial(nama_samar((string) $diagnosis['nama_user']))) ?></span>
                        <strong><?= e(nama_samar((string) $diagnosis['nama_user'])) ?></strong>
                        <span class="badge badge-neutral"><?= e($diagnosis['kota'] ?: 'Kota belum diisi') ?></span>
                        <span class="muted small"><?= e(format_tanggal($diagnosis['waktu'], true)) ?></span>
                    </div>
                    <h2><?= e($diagnosis['hasil_teratas'] ?: 'Diagnosis') ?></h2>
                    <p><?= e($diagnosis['ringkasan'] ?: 'Pengguna tidak menulis ringkasan tambahan.') ?></p>
                    <div class="symptom-tags">
                        <?php foreach ($symptoms as $item): ?>
                            <span class="symptom-tag"><?= e($item['pertanyaan']) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="result-list">
                <?php foreach ($items as $index => $item): ?>
                    <?php $risiko = risk_meta((string) $item['tingkat_risiko']); ?>
                    <article class="result-card<?= $index === 0 ? ' is-top' : '' ?>">
                        <div class="result-head">
                            <span class="rank-badge" aria-hidden="true"><?= (int) $item['urutan'] ?></span>
                            <div class="result-title">
                                <h3><?= e($item['nama_penyebab']) ?></h3>
                                <p><?= e($item['deskripsi']) ?></p>
                                <div class="badges">
                                    <span class="badge <?= e($risiko['class']) ?>"><?= e($risiko['label']) ?></span>
                                    <span class="badge badge-neutral"><?= score_persen($item['skor']) ?>%</span>
                                </div>
                            </div>
                        </div>

                        <div class="solution-block">
                            <h4>Solusi awal</h4>
                            <ol class="solution-list">
                                <?php foreach ($item['solusi'] as $langkah): ?>
                                    <li class="<?= (int) $langkah['butuh_teknisi'] === 1 ? 'is-teknisi' : '' ?>">
                                        <?= e($langkah['langkah']) ?>
                                    </li>
                                <?php endforeach; ?>
                            </ol>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>

        <aside class="profile-side">
            <div class="panel">
                <div class="panel-head">
                    <h2>Ajukan diri</h2>
                </div>
                <div class="panel-body">
                    <?php if ($offerSaya): ?>
                        <?php $meta = offer_status_meta((string) $offerSaya['status']); ?>
                        <p class="small muted">Status pengajuan Anda:</p>
                        <p><span class="badge <?= e($meta['class']) ?>"><?= e($meta['label']) ?></span></p>

                        <?php if (in_array($offerSaya['status'], ['diterima', 'selesai'], true)): ?>
                            <a class="btn btn-primary btn-block" href="<?= url('/pages/percakapan.php?id=' . (int) $offerSaya['id']) ?>">
                                <?= $offerSaya['status'] === 'selesai' ? 'Lihat percakapan' : 'Buka chat' ?>
                            </a>

                            <?php if ($offerLengkap): ?>
                                <div class="contact-box">
                                    <h3>Kontak pengguna</h3>
                                    <p class="mb-0">
                                        <strong><?= e($offerLengkap['nama_user']) ?></strong><br>
                                        <?= e($offerLengkap['kota_user'] ?: 'Kota belum diisi') ?><br>
                                        <a href="<?= e(phone_wa_url((string) $offerLengkap['hp_user'])) ?>" target="_blank" rel="noopener">
                                            <?= e($offerLengkap['hp_user']) ?>
                                        </a>
                                    </p>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <p class="small muted mb-0">Pengguna akan melihat pengajuan Anda dan memilih satu teknisi. Anda tidak dapat mengajukan ulang untuk diagnosis ini.</p>
                        <?php endif; ?>
                    <?php elseif ($aktif): ?>
                        <p class="small muted mb-0">Diagnosis ini sudah ditangani teknisi lain.</p>
                    <?php else: ?>
                        <p class="small muted">Kirim pesan singkat tentang pendekatan Anda. Pengguna akan menerima atau menolak pengajuan.</p>
                        <form method="post" action="<?= url('/pages/ajukan_diri.php') ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="diagnosis_id" value="<?= (int) $diagnosisId ?>">
                            <div class="field">
                                <label for="pesan">Pesan pengajuan</label>
                                <textarea id="pesan" name="pesan" rows="5" maxlength="500" required placeholder="Contoh: Saya berpengalaman menangani kerusakan layar dan bisa datang ke lokasi."></textarea>
                                <span class="hint">Maksimal 500 karakter. Nomor HP pengguna baru terbuka setelah diterima.</span>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">Kirim pengajuan</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <h2>Privasi</h2>
                </div>
                <div class="panel-body">
                    <p class="small muted mb-0">
                        Nama lengkap, nomor HP, dan riwayat chat pengguna hanya terbuka setelah pengajuan diterima.
                        Jangan meminta data pribadi melalui pesan pengajuan.
                    </p>
                </div>
            </div>
        </aside>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
