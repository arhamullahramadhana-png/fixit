<?php

declare(strict_types=1);

/**
 * Rekomendasi teknisi untuk satu penyebab diagnosis.
 * Variabel yang harus tersedia: $repo, $diagnosisId, $causeId, $pemilikDiagnosis.
 */
if (!isset($repo, $diagnosisId, $causeId, $pemilikDiagnosis)) {
    return;
}
if (!is_logged_in() || (int) $pemilikDiagnosis !== (int) current_user()['id']) {
    return;
}
if ($repo->activeOfferForDiagnosis((int) $diagnosisId) !== null) {
    return;
}

$bolehUndang = true;
$rekomendasiPenyebab = $repo->recommendedTechniciansForCause(
    (int) $diagnosisId,
    (int) $causeId,
    (int) current_user()['id'],
    2
);
if (!$rekomendasiPenyebab) {
    return;
}

$adaRekomendasiPenyebab = true;
?>
<div class="cause-tech">
    <div class="cause-tech-copy">
        <strong>Butuh teknisi untuk penyebab ini?</strong>
        <span class="muted small">Teknisi terverifikasi berikut memiliki keahlian yang relevan.</span>
    </div>
    <details class="cause-tech-details">
        <summary class="btn btn-outline btn-sm">Lihat <?= count($rekomendasiPenyebab) ?> teknisi</summary>
        <div class="tech-grid tech-grid-compact">
            <?php foreach ($rekomendasiPenyebab as $item): ?>
                <?php
                $idPrefix = 'sebab-' . (int) $causeId . '-' . (int) $item['user_id'];
                require __DIR__ . '/teknisi_rekomendasi_card.php';
                ?>
            <?php endforeach; ?>
        </div>
    </details>
</div>
