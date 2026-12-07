<?php

declare(strict_types=1);

/**
 * Viewer 3D untuk satu daftar langkah solusi.
 *
 * Variabel yang diharapkan: $langkahList (array baris tabel solutions).
 */

if (!isset($langkahList) || !is_array($langkahList) || $langkahList === []) {
    return;
}

$komponenMeta = solusi_komponen_meta();

$defaultIndex = 0;
foreach ($langkahList as $indeksLangkah => $barisLangkah) {
    $kunciLangkah = (string) ($barisLangkah['komponen'] ?? 'umum');
    if ($kunciLangkah !== 'umum' && isset($komponenMeta[$kunciLangkah])) {
        $defaultIndex = (int) $indeksLangkah;
        break;
    }
}

$defaultKey = (string) ($langkahList[$defaultIndex]['komponen'] ?? 'umum');
if (!isset($komponenMeta[$defaultKey])) {
    $defaultKey = 'umum';
}

$aksiMeta = solusi_aksi_meta();
$defaultAksi = (string) ($langkahList[$defaultIndex]['aksi'] ?? 'auto');
if (!isset($aksiMeta[$defaultAksi])) {
    $defaultAksi = 'auto';
}

$kategoriSoftware = [];
foreach ($langkahList as $barisLangkah) {
    $kunciLangkah = (string) ($barisLangkah['komponen'] ?? 'umum');
    if (
        isset($komponenMeta[$kunciLangkah])
        && ($komponenMeta[$kunciLangkah]['mode'] ?? 'hardware') === 'software'
        && !in_array($kunciLangkah, $kategoriSoftware, true)
    ) {
        $kategoriSoftware[] = $kunciLangkah;
    }
}

$modeAwal = $komponenMeta[$defaultKey]['mode'] ?? 'hardware';
$labelModeAwal = $defaultKey === 'umum'
    ? 'Perangkat'
    : ($modeAwal === 'software' ? 'Software' : 'Hardware');

if (empty($GLOBALS['fixit_solusi3d_meta'])) {
    $GLOBALS['fixit_solusi3d_meta'] = true;
    $jsonMeta = json_encode(
        $komponenMeta,
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
    echo '<script type="application/json" id="solusi3d-meta">' . $jsonMeta . '</script>';
}
if (empty($GLOBALS['fixit_solusi3d_aksi_meta'])) {
    $GLOBALS['fixit_solusi3d_aksi_meta'] = true;
    $jsonAksiMeta = json_encode(
        $aksiMeta,
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
    echo '<script type="application/json" id="solusi3d-aksi-meta">' . $jsonAksiMeta . '</script>';
}
?>
<div class="solusi-3d" data-solusi3d data-komponen-awal="<?= e($defaultKey) ?>" data-kategori-software="<?= e(implode(',', $kategoriSoftware)) ?>" data-aksi-awal="<?= e($defaultAksi) ?>" data-aksi-aktif="<?= e($defaultAksi) ?>" data-aksi-state="idle">
    <div class="solusi-3d-stage" data-solusi3d-stage>
        <div class="solusi-3d-fallback" aria-hidden="true">
            <svg viewBox="0 0 64 48" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="10" y="7" width="44" height="26" rx="2"/>
                <path d="M4 39h56l-4-4H8z"/>
                <path d="M26 20h12M26 26h8"/>
            </svg>
            <span>Pratinjau 3D tidak tersedia. Daftar langkah tetap dapat dipakai.</span>
        </div>

        <div class="solusi-3d-canvas" data-solusi3d-canvas aria-hidden="true"></div>

        <div class="solusi-3d-toolbar">
            <div class="solusi-3d-badges">
                <span class="solusi-3d-chip" data-solusi3d-chip><?= e($komponenMeta[$defaultKey]['label']) ?></span>
                <span class="solusi-3d-mode" data-solusi3d-mode data-mode="<?= e($modeAwal) ?>"><?= e($labelModeAwal) ?></span>
            </div>
            <div class="solusi-3d-tools">
                <button
                    type="button"
                    class="solusi-3d-ctl"
                    data-solusi3d-fullscreen
                    aria-pressed="false"
                    aria-label="Layar penuh"
                    title="Layar penuh"
                    hidden
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M8 3H3v5M16 3h5v5M8 21H3v-5M16 21h5v-5"/>
                    </svg>
                </button>
                <button
                    type="button"
                    class="solusi-3d-ctl"
                    data-solusi3d-replay
                    aria-label="Putar ulang aksi"
                    title="Putar ulang aksi"
                    <?= $defaultAksi === 'auto' ? 'hidden' : '' ?>
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M8 5v14l11-7z" fill="currentColor" stroke="none"/>
                    </svg>
                </button>
                <button
                    type="button"
                    class="solusi-3d-ctl"
                    data-solusi3d-rotate
                    aria-pressed="false"
                    aria-label="Putar otomatis"
                    title="Putar otomatis"
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 12a9 9 0 1 1-2.6-6.4"/>
                        <path d="M21 3v6h-6"/>
                    </svg>
                </button>
                <button
                    type="button"
                    class="solusi-3d-ctl"
                    data-solusi3d-reset
                    aria-label="Atur ulang tampilan"
                    title="Atur ulang tampilan"
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 12a9 9 0 1 0 2.6-6.4"/>
                        <path d="M3 3v6h6"/>
                    </svg>
                </button>
            </div>
        </div>

        <div class="solusi-3d-callout" data-solusi3d-callout hidden>
            <span class="solusi-3d-callout-dot" aria-hidden="true"></span>
            <span class="solusi-3d-callout-text">
                <strong data-solusi3d-callout-label></strong>
                <span data-solusi3d-callout-mode></span>
                <span class="solusi-3d-callout-aksi" data-solusi3d-callout-aksi hidden></span>
            </span>
        </div>

        <p class="solusi-3d-hint">Tarik untuk memutar &middot; gulir untuk memperbesar &middot; klik komponen</p>
    </div>

    <div class="solusi-3d-panel">
        <ol class="solution-list solution-list--interactive" data-solusi3d-steps>
            <?php foreach ($langkahList as $indeksLangkah => $barisLangkah): ?>
                <?php
                $kunciLangkah = (string) ($barisLangkah['komponen'] ?? 'umum');
                if (!isset($komponenMeta[$kunciLangkah])) {
                    $kunciLangkah = 'umum';
                }
                $butuhTeknisiLangkah = (int) ($barisLangkah['butuh_teknisi'] ?? 0) === 1;
                $aktifLangkah = (int) $indeksLangkah === $defaultIndex;
                $aksiLangkah = (string) ($barisLangkah['aksi'] ?? 'auto');
                if (!isset($aksiMeta[$aksiLangkah])) {
                    $aksiLangkah = 'auto';
                }
                ?>
                <li class="<?= $butuhTeknisiLangkah ? 'is-teknisi' : '' ?>">
                    <button
                        type="button"
                        class="solution-step"
                        data-solusi3d-step
                        data-komponen="<?= e($kunciLangkah) ?>"
                        data-aksi="<?= e($aksiLangkah) ?>"
                        data-butuh-teknisi="<?= $butuhTeknisiLangkah ? '1' : '0' ?>"
                        aria-pressed="<?= $aktifLangkah ? 'true' : 'false' ?>"
                    >
                        <span class="solution-step-text"><?= e($barisLangkah['langkah']) ?></span>
                    </button>
                </li>
            <?php endforeach; ?>
        </ol>

        <div class="solusi-3d-detail" role="status" aria-live="polite" aria-atomic="true">
            <div class="solusi-3d-detail-head">
                <strong data-solusi3d-label><?= e($komponenMeta[$defaultKey]['label']) ?></strong>
                <span
                    class="solusi-3d-badge"
                    data-solusi3d-badge
                    <?= (int) ($langkahList[$defaultIndex]['butuh_teknisi'] ?? 0) === 1 ? '' : 'hidden' ?>
                >Perlu teknisi</span>
            </div>
            <p class="solusi-3d-detail-text" data-solusi3d-detail><?= e($komponenMeta[$defaultKey]['detail']) ?></p>
            <div class="solusi-3d-action" data-solusi3d-action <?= $defaultAksi === 'auto' ? 'hidden' : '' ?>>
                <span class="solusi-3d-action-label">Aksi: <strong data-solusi3d-action-label><?= e($aksiMeta[$defaultAksi]['label']) ?></strong></span>
                <span class="solusi-3d-action-detail" data-solusi3d-action-detail><?= e($aksiMeta[$defaultAksi]['detail']) ?></span>
            </div>
            <p class="solusi-3d-safety" data-solusi3d-safety><?= e($komponenMeta[$defaultKey]['safety']) ?></p>
        </div>
    </div>
</div>
