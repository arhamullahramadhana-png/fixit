<?php

declare(strict_types=1);

/**
 * Kartu teknisi untuk bagian rekomendasi.
 * Variabel yang harus tersedia: $item, $diagnosisId, dan $idPrefix.
 *
 * @var array<string, mixed> $item
 * @var int $diagnosisId
 * @var string $idPrefix
 */
if (!isset($item) || !is_array($item) || !isset($diagnosisId)) {
    return;
}

$idPrefix = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) ($idPrefix ?? 'teknisi'));
$idPesan = 'pesan-' . trim($idPrefix, '-');
$namaToko = trim((string) ($item['nama_toko'] ?? ''));
$bolehUndang = isset($bolehUndang) ? (bool) $bolehUndang : false;
?>
<article class="tech-card">
    <div class="tech-card-head">
        <span class="user-avatar" aria-hidden="true"><?= e(inisial((string) $item['nama'])) ?></span>
        <div class="tech-card-title">
            <h3><?= e($namaToko !== '' ? $namaToko : $item['nama']) ?></h3>
            <?php if ($namaToko !== ''): ?>
                <span class="muted small"><?= e($item['nama']) ?></span>
            <?php endif; ?>
            <span class="tech-location"><?= e($item['kota'] ?: 'Kota belum diisi') ?></span>
        </div>
        <?php if ((int) $item['sekota'] === 1): ?>
            <span class="badge badge-ai">Sekota</span>
        <?php endif; ?>
    </div>

    <div class="tech-rating">
        <span class="rating-stars" aria-hidden="true"><?= rating_bintang((float) $item['rating_rata']) ?></span>
        <strong><?= number_format((float) $item['rating_rata'], 1, ',', '.') ?></strong>
        <span class="muted small">(<?= (int) $item['rating_jumlah'] ?>)</span>
    </div>

    <?php if (!empty($item['keahlian'])): ?>
        <div class="tech-skills">
            <?php foreach (array_slice(explode(', ', (string) $item['keahlian']), 0, 3) as $skill): ?>
                <span class="badge badge-neutral"><?= e($skill) ?></span>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="tech-card-actions">
        <a class="btn btn-outline btn-sm" href="<?= url('/pages/teknisi_detail.php?id=' . (int) $item['user_id'] . '&diagnosis=' . (int) $diagnosisId) ?>">Profil</a>
        <?php if ($bolehUndang): ?>
            <details class="invite-box">
                <summary class="btn btn-primary btn-sm">Undang</summary>
                <form method="post" action="<?= url('/pages/undang_teknisi.php') ?>" class="invite-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="diagnosis_id" value="<?= (int) $diagnosisId ?>">
                    <input type="hidden" name="teknisi_id" value="<?= (int) $item['user_id'] ?>">
                    <label for="<?= e($idPesan) ?>">Pesan untuk teknisi</label>
                    <textarea id="<?= e($idPesan) ?>" name="pesan" rows="3" maxlength="500" required placeholder="Contoh: Laptop saya layar hitam, apakah bisa dibantu?"></textarea>
                    <button type="submit" class="btn btn-primary btn-sm btn-block">Kirim undangan</button>
                </form>
            </details>
        <?php endif; ?>
    </div>
</article>
