<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$teknisiId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$teknisi = $repo->technicianPublicProfile($teknisiId);

if (!$teknisi) {
    $pageTitle = 'Teknisi tidak ditemukan';
    require __DIR__ . '/../includes/header.php';
    ?>
    <div class="container" style="padding-top:3rem;padding-bottom:4rem">
        <div class="empty-state">
            <h2>Teknisi tidak ditemukan</h2>
            <p>Profil mungkin belum terverifikasi atau sudah tidak tersedia.</p>
            <a class="btn btn-primary" href="<?= url('/pages/teknisi.php') ?>">Kembali ke direktori</a>
        </div>
    </div>
    <?php
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$skills = $repo->technicianSkills($teknisiId);
$reviews = $repo->technicianReviews($teknisiId, 20);
$ringkasan = $repo->technicianRatingSummary($teknisiId);
$namaTampil = trim((string) ($teknisi['nama_toko'] ?? '')) ?: (string) $teknisi['nama'];

$diagnosisId = isset($_GET['diagnosis']) ? (int) $_GET['diagnosis'] : 0;
$diagnosisTersedia = [];
if (is_logged_in() && !is_teknisi()) {
    $userId = (int) current_user()['id'];
    foreach ($repo->diagnosesForUser($userId) as $item) {
        if ($repo->activeOfferForDiagnosis((int) $item['id']) === null) {
            $diagnosisTersedia[] = $item;
        }
    }
}

$tombolKembaliInline = true;
$pageTitle = 'Profil ' . $namaTampil;
require __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <div class="page-crumb">
            <?php require __DIR__ . '/../includes/back_link.php'; ?>
            <nav class="breadcrumb" aria-label="Remah roti">
                <a href="<?= url('/index.php') ?>">Beranda</a>
                <span>/</span>
                <a href="<?= url('/pages/teknisi.php') ?>">Teknisi</a>
                <span>/</span>
                <span><?= e($namaTampil) ?></span>
            </nav>
        </div>
        <h1><?= e($namaTampil) ?></h1>
        <p>
            <?= !empty($teknisi['nama_toko']) ? 'Teknisi ' . e($teknisi['nama']) . '. ' : '' ?>
            Teknisi terverifikasi FIXIT. Hubungi lewat chat setelah pengajuan diterima.
        </p>
    </div>
</div>

<div class="container profile-wrap">
    <div class="profile-grid">
        <div class="profile-main">
            <section class="panel">
                <div class="panel-body">
                    <div class="tech-profile-head">
                        <span class="user-avatar user-avatar-xl" aria-hidden="true"><?= e(inisial((string) $teknisi['nama'])) ?></span>
                        <div>
                            <div class="badges">
                                <span class="badge badge-green">Terverifikasi</span>
                                <span class="badge badge-neutral"><?= e($teknisi['kota'] ?: 'Kota belum diisi') ?></span>
                            </div>
                            <h2 class="mb-0"><?= e($namaTampil) ?></h2>
                            <?php if (!empty($teknisi['nama_toko'])): ?>
                                <p class="muted small mb-0">Teknisi: <?= e($teknisi['nama']) ?></p>
                            <?php endif; ?>
                            <div class="tech-rating">
                                <span class="rating-stars" aria-hidden="true"><?= rating_bintang((float) $ringkasan['rata']) ?></span>
                                <strong><?= number_format($ringkasan['rata'], 1, ',', '.') ?></strong>
                                <span class="muted small">(<?= $ringkasan['total'] ?> ulasan)</span>
                            </div>
                        </div>
                    </div>

                    <div class="profile-section">
                        <h3>Keahlian</h3>
                        <div class="tech-skills">
                            <?php foreach ($skills as $skill): ?>
                                <span class="badge badge-neutral"><?= e($skill['nama_kategori']) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="profile-section">
                        <h3>Tentang teknisi</h3>
                        <p><?= nl2br(e($teknisi['keterampilan'])) ?></p>
                    </div>

                    <div class="profile-section">
                        <h3>Alamat toko / perusahaan</h3>
                        <p class="mb-0"><?= nl2br(e($teknisi['alamat'])) ?></p>
                        <?php $mapsUrl = google_maps_url((string) $teknisi['alamat'], (string) $teknisi['kota'], $teknisi['link_maps'] ?? null); ?>
                        <?php if ($mapsUrl): ?>
                            <a class="btn btn-outline btn-sm map-link" href="<?= e($mapsUrl) ?>" target="_blank" rel="noopener">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0z"/><circle cx="12" cy="10" r="2.5"/>
                                </svg>
                                Lihat lokasi di Google Maps
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <section class="panel" id="ulasan">
                <div class="panel-head">
                    <h2>Ulasan pengguna</h2>
                </div>
                <div class="panel-body">
                    <?php if (!$reviews): ?>
                        <p class="muted mb-0">Belum ada ulasan. Ulasan hanya bisa ditulis setelah konsultasi selesai.</p>
                    <?php else: ?>
                        <div class="review-list">
                            <?php foreach ($reviews as $review): ?>
                                <article class="review-item">
                                    <div class="review-head">
                                        <strong><?= e(nama_samar((string) $review['nama_user'])) ?></strong>
                                        <span class="rating-stars" aria-hidden="true"><?= rating_bintang((float) $review['bintang']) ?></span>
                                        <span class="muted small"><?= e(format_tanggal($review['dibuat_pada'])) ?></span>
                                    </div>
                                    <?php if (!empty($review['ulasan'])): ?>
                                        <p><?= nl2br(e($review['ulasan'])) ?></p>
                                    <?php endif; ?>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>

        <aside class="profile-side">
            <div class="panel">
                <div class="panel-head">
                    <h2>Ajukan konsultasi</h2>
                </div>
                <div class="panel-body">
                    <?php if (!is_logged_in()): ?>
                        <p class="small muted">Masuk dan lakukan diagnosis terlebih dahulu. Teknisi akan melihat diagnosis Anda dan dapat mengajukan diri.</p>
                        <a class="btn btn-primary btn-block" href="<?= url('/pages/login.php') ?>">Masuk</a>
                    <?php elseif (is_teknisi()): ?>
                        <p class="small muted mb-0">Anda masuk sebagai teknisi. Pengguna yang akan mengundang Anda dari halaman hasil diagnosis.</p>
                    <?php elseif (!$diagnosisTersedia): ?>
                        <p class="small muted">Belum ada diagnosis aktif. Lakukan diagnosis baru agar teknisi dapat melihat masalah Anda.</p>
                        <a class="btn btn-primary btn-block" href="<?= url('/pages/diagnosis.php') ?>">Mulai diagnosis</a>
                    <?php else: ?>
                        <form method="post" action="<?= url('/pages/undang_teknisi.php') ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="teknisi_id" value="<?= (int) $teknisiId ?>">

                            <div class="field">
                                <label for="diagnosis_id">Diagnosis</label>
                                <select id="diagnosis_id" name="diagnosis_id" required>
                                    <?php foreach ($diagnosisTersedia as $item): ?>
                                        <option value="<?= (int) $item['id'] ?>"<?= $diagnosisId === (int) $item['id'] ? ' selected' : '' ?>>
                                            <?= e(format_tanggal($item['waktu'])) ?> - <?= e($item['hasil_teratas'] ?: 'Diagnosis') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="field">
                                <label for="pesan">Pesan singkat</label>
                                <textarea id="pesan" name="pesan" rows="4" maxlength="500" required placeholder="Ceritakan masalah singkat dan minta bantuan teknisi ini."></textarea>
                            </div>

                            <button type="submit" class="btn btn-primary btn-block">Kirim undangan</button>
                        </form>
                        <p class="small muted" style="margin-top:.8rem;margin-bottom:0">Nomor HP Anda baru terbuka setelah teknisi menerima undangan.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <h2>Ringkasan rating</h2>
                </div>
                <div class="panel-body">
                    <div class="rating-summary">
                        <div class="rating-score">
                            <strong><?= number_format($ringkasan['rata'], 1, ',', '.') ?></strong>
                            <span class="rating-stars" aria-hidden="true"><?= rating_bintang((float) $ringkasan['rata']) ?></span>
                            <small class="muted"><?= $ringkasan['total'] ?> ulasan</small>
                        </div>
                        <div class="rating-bars">
                            <?php for ($bintang = 5; $bintang >= 1; $bintang--): ?>
                                <?php
                                $jumlah = $ringkasan['b' . $bintang];
                                $persen = $ringkasan['total'] > 0 ? (int) round($jumlah / $ringkasan['total'] * 100) : 0;
                                ?>
                                <div class="rating-bar-row">
                                    <span><?= $bintang ?>&#9733;</span>
                                    <span class="rating-bar-track"><span style="width:<?= $persen ?>%"></span></span>
                                    <span class="muted small"><?= $jumlah ?></span>
                                </div>
                            <?php endfor; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <h2>Kontak</h2>
                </div>
                <div class="panel-body">
                    <p class="small muted mb-0">
                        Nomor telepon teknisi hanya ditampilkan setelah pengajuan diterima. Sebelum itu, gunakan chat di dalam FIXIT.
                    </p>
                </div>
            </div>
        </aside>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
