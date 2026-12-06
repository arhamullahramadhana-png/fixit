<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_teknisi_verified();
$pengguna = current_user();
$userId = (int) $pengguna['id'];

$kategoriId = isset($_GET['kategori']) ? (int) $_GET['kategori'] : 0;
$kota = trim((string) ($_GET['kota'] ?? ''));

$kategori = $repo->categories();
$daftarKota = $repo->openDiagnosisCities($userId);
$daftar = $repo->openDiagnosesForTechnician($userId, $kategoriId ?: null, $kota, '', 50);

$tombolKembaliInline = true;
$pageTitle = 'Diagnosis terbuka';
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
                <span>Diagnosis terbuka</span>
            </nav>
        </div>
        <h1>Diagnosis terbuka</h1>
        <p>Diagnosis pengguna terdaftar dari 30 hari terakhir yang belum ditangani teknisi lain.</p>
    </div>
</div>

<div class="container" style="padding-top:2rem;padding-bottom:4rem">
    <div class="filter-panel">
        <form method="get" class="filter-form filter-form-2">
            <div class="field">
                <label for="kategori">Kategori</label>
                <select id="kategori" name="kategori">
                    <option value="">Semua kategori</option>
                    <?php foreach ($kategori as $item): ?>
                        <option value="<?= (int) $item['id'] ?>"<?= $kategoriId === (int) $item['id'] ? ' selected' : '' ?>>
                            <?= e($item['nama_kategori']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="kota">Kota pengguna</label>
                <select id="kota" name="kota">
                    <option value="">Semua kota</option>
                    <?php if ($kota !== '' && !in_array($kota, $daftarKota, true)): ?>
                        <option value="<?= e($kota) ?>" selected><?= e($kota) ?></option>
                    <?php endif; ?>
                    <?php foreach ($daftarKota as $namaKota): ?>
                        <option value="<?= e($namaKota) ?>"<?= $kota === $namaKota ? ' selected' : '' ?>>
                            <?= e($namaKota) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">Terapkan</button>
                <?php if ($kota !== '' || $kategoriId): ?>
                    <a class="btn btn-ghost" href="<?= url('/pages/teknisi_cari.php') ?>">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="listing-head">
        <h2><?= count($daftar) ?> diagnosis terbuka</h2>
    </div>

    <?php if (!$daftar): ?>
        <div class="empty-state">
            <h2>Belum ada diagnosis yang cocok</h2>
            <p>Coba ubah filter, atau periksa kembali nanti. Diagnosis baru akan muncul di sini.</p>
            <a class="btn btn-outline" href="<?= url('/pages/teknisi_cari.php') ?>">Lihat semua</a>
        </div>
    <?php else: ?>
        <div class="diagnosis-list">
            <?php foreach ($daftar as $item): ?>
                <article class="diagnosis-card">
                    <div class="diagnosis-card-main">
                        <div class="offer-title">
                            <span class="user-avatar" aria-hidden="true"><?= e(inisial(nama_samar((string) $item['nama_user']))) ?></span>
                            <strong><?= e(nama_samar((string) $item['nama_user'])) ?></strong>
                            <span class="badge badge-neutral"><?= e($item['kota'] ?: 'Kota belum diisi') ?></span>
                            <span class="muted small"><?= e(format_tanggal($item['waktu'], true)) ?></span>
                        </div>

                        <h3><?= e($item['hasil_teratas'] ?: 'Diagnosis') ?></h3>
                        <?php if (!empty($item['skor_teratas'])): ?>
                            <p class="small muted">Skor kepastian <?= score_persen($item['skor_teratas']) ?>% &middot; <?= (int) $item['jumlah_gejala'] ?> gejala dipilih</p>
                        <?php endif; ?>

                        <?php if (!empty($item['gejala'])): ?>
                            <p class="small symptom-line"><?= e(excerpt((string) $item['gejala'], 180)) ?></p>
                        <?php endif; ?>

                        <?php if (!empty($item['kategori'])): ?>
                            <div class="tech-skills">
                                <?php foreach (explode(', ', $item['kategori']) as $kat): ?>
                                    <span class="badge badge-neutral"><?= e($kat) ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="diagnosis-card-actions">
                        <a class="btn btn-primary btn-sm" href="<?= url('/pages/teknisi_diagnosis.php?id=' . (int) $item['id']) ?>">Lihat &amp; ajukan diri</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
