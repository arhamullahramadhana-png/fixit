<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_login();
$pengguna = current_user();

$detail = null;

if (isset($_GET['id'])) {
    $detail = $repo->diagnosis((int) $_GET['id']);
    if (!$detail || (int) $detail['user_id'] !== (int) $pengguna['id']) {
        flash('error', 'Riwayat diagnosis tidak ditemukan.');
        redirect('/pages/riwayat.php');
    }
}

$tombolKembaliInline = true;
$pageTitle = $detail ? 'Detail riwayat' : 'Riwayat diagnosis';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <div class="page-crumb">
            <?php require __DIR__ . '/../includes/back_link.php'; ?>
            <nav class="breadcrumb" aria-label="Remah roti">
                <a href="<?= url('/index.php') ?>">Beranda</a>
                <span>/</span>
                <?php if ($detail): ?>
                    <a href="<?= url('/pages/riwayat.php') ?>">Riwayat</a>
                    <span>/</span>
                    <span>Detail</span>
                <?php else: ?>
                    <span>Riwayat</span>
                <?php endif; ?>
            </nav>
        </div>
        <h1><?= $detail ? 'Detail diagnosis' : 'Riwayat diagnosis' ?></h1>
        <p><?= $detail
            ? 'Diagnosis pada ' . e(format_tanggal($detail['waktu'], true)) . '.'
            : 'Semua hasil diagnosis yang pernah Anda simpan, terbaru di atas.' ?></p>
    </div>
</div>

<?php if ($detail): ?>
    <div class="container" style="padding-top:2rem;padding-bottom:4rem">
        <?php
        $hasil = $repo->diagnosisResults((int) $detail['id']);
        $gejala = $repo->diagnosisSymptoms((int) $detail['id']);
        $diagnosisId = (int) $detail['id'];
        $feedback = $repo->feedbackForDiagnosis($diagnosisId);
        $kembali = '/pages/riwayat.php?id=' . $diagnosisId;

        $itemsRingkasan = [];
        foreach ($hasil as $item) {
            $item['solusi'] = $repo->solutionsFor((int) $item['cause_id']);
            $itemsRingkasan[] = $item;
        }
        $ringkasanTeks = diagnosis_summary_text($itemsRingkasan, $gejala, $detail['waktu']);
        $pemilikDiagnosis = (int) $pengguna['id'];
        $adaRekomendasiPenyebab = false;
        ?>

        <div class="result-summary">
            <div>
                <h2><?= e($detail['hasil_teratas'] ?: 'Belum ada hasil') ?></h2>
                <p>
                    <?= e($detail['ringkasan'] ?: 'Diagnosis tersimpan.') ?>
                    <?php if ($hasil): ?>
                        Skor teratas <?= score_persen($hasil[0]['skor']) ?>%.
                    <?php endif; ?>
                </p>
                <div class="symptom-tags">
                    <?php foreach ($gejala as $item): ?>
                        <span class="symptom-tag"><?= e($item['pertanyaan']) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="result-list">
            <?php foreach ($itemsRingkasan as $index => $item): ?>
                <?php
                $risiko = risk_meta($item['tingkat_risiko']);
                $solusi = $item['solusi'];
                $butuhTeknisi = false;
                foreach ($solusi as $langkah) {
                    if ((int) $langkah['butuh_teknisi'] === 1) {
                        $butuhTeknisi = true;
                        break;
                    }
                }
                ?>
                <article class="result-card<?= $index === 0 ? ' is-top' : '' ?>">
                    <div class="result-head">
                        <span class="rank-badge" aria-hidden="true"><?= (int) $item['urutan'] ?></span>
                        <div class="result-title">
                            <h3><?= e($item['nama_penyebab']) ?></h3>
                            <p><?= e($item['deskripsi']) ?></p>
                            <div class="badges">
                                <span class="badge <?= e($risiko['class']) ?>"><?= e($risiko['label']) ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="score-block">
                        <div class="score-line">
                            <span>Skor kepastian saat diagnosis</span>
                            <strong><?= score_persen($item['skor']) ?>%</strong>
                        </div>
                        <div class="score-track">
                            <div class="score-fill" style="width:<?= score_persen($item['skor']) ?>%"></div>
                        </div>
                    </div>
                    <div class="solution-block">
                        <h4>Solusi awal</h4>
                        <ol class="solution-list">
                            <?php foreach ($solusi as $langkah): ?>
                                <li class="<?= (int) $langkah['butuh_teknisi'] === 1 ? 'is-teknisi' : '' ?>">
                                    <?= e($langkah['langkah']) ?>
                                </li>
                            <?php endforeach; ?>
                        </ol>

                        <?php if ($butuhTeknisi): ?>
                            <div class="solution-warning">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/>
                                </svg>
                                <span>Penyebab ini memiliki langkah yang sebaiknya ditangani teknisi.</span>
                            </div>
                            <?php
                            $causeId = (int) $item['cause_id'];
                            require __DIR__ . '/../includes/teknisi_rekomendasi_penyebab.php';
                            ?>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if (empty($adaRekomendasiPenyebab)): ?>
            <?php
            $pemilikDiagnosis = (int) $pengguna['id'];
            require __DIR__ . '/../includes/teknisi_rekomendasi.php';
            ?>
        <?php endif; ?>

        <?php require __DIR__ . '/../includes/feedback_form.php'; ?>

        <div class="result-actions">
            <a class="btn btn-outline" href="<?= url('/pages/riwayat.php') ?>">Kembali ke riwayat</a>
            <a class="btn btn-primary" href="<?= url('/pages/diagnosis.php?dari=' . (int) $detail['id']) ?>">Diagnosis lagi</a>
            <button type="button" class="btn btn-ghost" onclick="window.print()">Cetak hasil</button>
            <button type="button" class="btn btn-ghost" data-copy-summary data-copy-target="summary-riwayat">Salin ringkasan</button>
            <span class="copy-status" data-copy-status role="status" aria-live="polite"></span>
        </div>

        <textarea id="summary-riwayat" hidden readonly><?= e($ringkasanTeks) ?></textarea>
    </div>
<?php else: ?>
    <?php $daftar = $repo->diagnosesForUser((int) $pengguna['id']); ?>

    <div class="container history-list">
        <?php if (!$daftar): ?>
            <div class="empty-state">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="M12 8v5l3 2"/><circle cx="12" cy="12" r="9"/>
                </svg>
                <h2>Belum ada riwayat</h2>
                <p>Hasil diagnosis akan tersimpan di sini setelah Anda melakukan pemeriksaan.</p>
                <a class="btn btn-primary" href="<?= url('/pages/diagnosis.php') ?>">Mulai diagnosis</a>
            </div>
        <?php else: ?>
            <?php foreach ($daftar as $item): ?>
                <a class="history-item" href="<?= url('/pages/riwayat.php?id=' . (int) $item['id']) ?>">
                    <span class="history-date"><?= e(format_tanggal($item['waktu'], true)) ?></span>
                    <span class="history-main">
                        <strong><?= e($item['hasil_teratas'] ?: 'Diagnosis') ?></strong>
                        <span><?= (int) $item['jumlah_gejala'] ?> gejala diperiksa</span>
                    </span>
                    <span class="history-score">
                        <strong><?= $item['skor_teratas'] !== null ? score_persen($item['skor_teratas']) . '%' : '-' ?></strong>
                        <span>skor</span>
                    </span>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
