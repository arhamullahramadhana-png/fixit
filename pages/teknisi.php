<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$kategoriId = isset($_GET['kategori']) ? (int) $_GET['kategori'] : 0;
$kota = trim((string) ($_GET['kota'] ?? ''));

$kategori = $repo->categories();
$daftarKota = $repo->technicianCities();
$teknisi = $repo->verifiedTechnicians($kategoriId ?: null, $kota, '', 60);
$kategoriAktif = null;
foreach ($kategori as $item) {
    if ((int) $item['id'] === $kategoriId) {
        $kategoriAktif = $item;
        break;
    }
}

$pageTitle = 'Direktori teknisi';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <nav class="breadcrumb" aria-label="Remah roti">
            <a href="<?= url('/index.php') ?>">Beranda</a>
            <span>/</span>
            <span>Teknisi</span>
        </nav>
        <h1>Teknisi terverifikasi</h1>
        <p>Temukan teknisi berdasarkan keahlian dan kota. Rating berasal dari pengguna yang konsultasinya sudah selesai.</p>
    </div>
</div>

<div class="container" style="padding-top:2rem;padding-bottom:4rem">
    <div class="filter-panel">
        <form method="get" class="filter-form filter-form-2">
            <div class="field">
                <label for="kategori">Kategori keahlian</label>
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
                <label for="kota">Kota</label>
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
                    <a class="btn btn-ghost" href="<?= url('/pages/teknisi.php') ?>">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="listing-head">
        <h2><?= count($teknisi) ?> teknisi ditemukan</h2>
        <?php if ($kategoriAktif): ?>
            <span class="badge badge-neutral"><?= e($kategoriAktif['nama_kategori']) ?></span>
        <?php endif; ?>
    </div>

    <?php if (!$teknisi): ?>
        <div class="empty-state">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
            </svg>
            <h2>Belum ada teknisi yang cocok</h2>
            <p>Coba ubah kategori atau kota. Teknisi baru akan muncul setelah diverifikasi admin.</p>
            <a class="btn btn-outline" href="<?= url('/pages/teknisi.php') ?>">Lihat semua teknisi</a>
        </div>
    <?php else: ?>
        <div class="tech-grid">
            <?php foreach ($teknisi as $item): ?>
                <article class="tech-card">
                    <div class="tech-card-head">
                        <span class="user-avatar user-avatar-lg" aria-hidden="true"><?= e(inisial((string) $item['nama'])) ?></span>
                        <div class="tech-card-title">
                            <h3><?= e($item['nama_toko'] ?: $item['nama']) ?></h3>
                            <?php if (!empty($item['nama_toko'])): ?>
                                <span class="muted small"><?= e($item['nama']) ?></span>
                            <?php endif; ?>
                            <span class="tech-location">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0z"/><circle cx="12" cy="10" r="2.5"/>
                                </svg>
                                <?= e($item['kota'] ?: 'Kota belum diisi') ?>
                            </span>
                        </div>
                        <span class="badge badge-green">Terverifikasi</span>
                    </div>

                    <div class="tech-rating">
                        <span class="rating-stars" aria-hidden="true"><?= rating_bintang((float) $item['rating_rata']) ?></span>
                        <strong><?= number_format((float) $item['rating_rata'], 1, ',', '.') ?></strong>
                        <span class="muted small">(<?= (int) $item['rating_jumlah'] ?> ulasan)</span>
                    </div>

                    <?php if (!empty($item['keahlian'])): ?>
                        <div class="tech-skills">
                            <?php foreach (explode(', ', $item['keahlian']) as $skill): ?>
                                <span class="badge badge-neutral"><?= e($skill) ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <p class="tech-excerpt"><?= e(excerpt((string) $item['keterampilan'], 140)) ?></p>

                    <div class="tech-card-actions">
                        <a class="btn btn-outline btn-sm" href="<?= url('/pages/teknisi_detail.php?id=' . (int) $item['user_id']) ?>">Lihat profil</a>
                        <?php if (is_logged_in() && !is_teknisi()): ?>
                            <a class="btn btn-ghost btn-sm" href="<?= url('/pages/riwayat.php') ?>">Pilih dari hasil diagnosis</a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (!is_logged_in()): ?>
        <div class="callout">
            <div>
                <strong>Ingin dihubungi teknisi?</strong>
                <p class="small muted mb-0">Lakukan diagnosis saat masuk. Teknisi terverifikasi dapat melihat diagnosis Anda dan mengajukan diri.</p>
            </div>
            <a class="btn btn-primary" href="<?= url('/pages/login.php') ?>">Masuk untuk mulai</a>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
