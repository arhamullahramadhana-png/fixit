<?php
/** Layout header bersama. Set $pageTitle sebelum menyertakan file ini. */
$judulHalaman = $pageTitle ?? 'FIXIT';
$pengguna = current_user();
$pesanBelumDibaca = ($pengguna && isset($repo))
    ? $repo->unreadMessageCount((int) $pengguna['id'])
    : 0;
$undanganMasuk = ($pengguna && isset($repo))
    ? $repo->incomingOfferCount((int) $pengguna['id'])
    : 0;
$totalNotifikasiPesan = $pesanBelumDibaca + $undanganMasuk;
?><!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judulHalaman) ?> - FIXIT</title>
    <meta name="description" content="FIXIT membantu mengenali kemungkinan penyebab kerusakan laptop dari gejala yang Anda alami.">
    <link rel="stylesheet" href="<?= asset('/assets/css/style.css') ?>">
</head>
<body>
<a class="skip-link" href="#konten">Lewati ke konten</a>

<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= url('/index.php') ?>" aria-label="FIXIT, beranda">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L4 17v3h3l5.3-5.3a4 4 0 0 0 5.4-5.4l-2.3 2.3-2.7-.7-.7-2.7 2.7-2.7z"/>
                </svg>
            </span>
            <span class="brand-text">FIXIT<small>Asisten perangkat</small></span>
        </a>

        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" data-nav-toggle>
            <span class="sr-only">Buka menu</span>
            <span></span><span></span><span></span>
        </button>

        <nav class="site-nav" id="site-nav" aria-label="Navigasi utama">
            <a class="nav-link<?= nav_active('index.php') ?>" href="<?= url('/index.php') ?>">Beranda</a>
            <a class="nav-link<?= nav_active('diagnosis.php') ?>" href="<?= url('/pages/diagnosis.php') ?>">Diagnosis</a>
            <a class="nav-link<?= nav_active('chat.php') ?>" href="<?= url('/pages/chat.php') ?>">Chatbot</a>
            <a class="nav-link<?= nav_active('artikel.php', 'artikel_detail.php') ?>" href="<?= url('/pages/artikel.php') ?>">Artikel</a>
            <a class="nav-link<?= nav_active('teknisi.php', 'teknisi_detail.php') ?>" href="<?= url('/pages/teknisi.php') ?>">Teknisi</a>
            <?php if (is_teknisi()): ?>
                <a class="nav-link<?= nav_active('teknisi_dashboard.php', 'profil_teknisi.php') ?>" href="<?= url('/pages/teknisi_dashboard.php') ?>">Dashboard</a>
            <?php endif; ?>
            <?php if ($pengguna): ?>
                <a class="nav-link<?= nav_active('riwayat.php') ?>" href="<?= url('/pages/riwayat.php') ?>">Riwayat</a>
                <a
                    class="nav-link nav-link-badge<?= nav_active('pesan.php', 'percakapan.php') ?>"
                    href="<?= url('/pages/pesan.php') ?>"
                    <?php if ($totalNotifikasiPesan > 0): ?>
                        aria-label="Pesan, <?= (int) $totalNotifikasiPesan ?> notifikasi baru"
                        title="<?= (int) $undanganMasuk ?> undangan dan <?= (int) $pesanBelumDibaca ?> pesan belum dibaca"
                    <?php endif; ?>
                >
                    Pesan
                    <?php if ($totalNotifikasiPesan > 0): ?>
                        <span class="nav-badge"><?= $totalNotifikasiPesan > 9 ? '9+' : (int) $totalNotifikasiPesan ?></span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>
            <?php if (is_admin()): ?>
                <a class="nav-link nav-link-admin" href="<?= url('/admin/index.php') ?>">Admin</a>
            <?php endif; ?>
        </nav>

        <div class="header-actions">
            <?php if ($pengguna): ?>
                <a class="user-chip" href="<?= url('/pages/profil.php') ?>" title="Buka profil <?= e($pengguna['nama']) ?>">
                    <span class="user-avatar" aria-hidden="true"><?= e(inisial($pengguna['nama'])) ?></span>
                    <span class="user-name"><?= e($pengguna['nama']) ?></span>
                </a>
                <form method="post" action="<?= url('/pages/logout.php') ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-ghost btn-sm">Keluar</button>
                </form>
            <?php else: ?>
                <a class="btn btn-ghost btn-sm" href="<?= url('/pages/login.php') ?>">Masuk</a>
                <a class="btn btn-primary btn-sm" href="<?= url('/pages/daftar.php') ?>">Daftar</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<?php if ($undanganMasuk > 0 && basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'pesan.php'): ?>
    <div class="container notif-wrap">
        <div class="notif-banner" role="status" data-notif>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                <path d="M13.7 21a2 2 0 0 1-3.4 0"/>
            </svg>
            <div class="notif-copy">
                <strong><?= (int) $undanganMasuk ?> undangan chat baru</strong>
                <span>Menunggu respons Anda di halaman pesan.</span>
            </div>
            <a class="btn btn-primary btn-sm" href="<?= url('/pages/pesan.php#undangan-masuk') ?>">Lihat pesan</a>
            <button type="button" class="notif-close" data-notif-close aria-label="Tutup notifikasi">&times;</button>
        </div>
    </div>
<?php endif; ?>

<?php $flash = flash_get(); ?>
<?php if ($flash): ?>
    <div class="container flash-wrap">
        <div class="flash flash-<?= e($flash['type']) ?>" role="status" data-flash>
            <?= e($flash['message']) ?>
            <button type="button" class="flash-close" data-flash-close aria-label="Tutup">&times;</button>
        </div>
    </div>
<?php endif; ?>

<main id="konten" class="site-main">
<?php
// Halaman submenu dapat menaruh tombol kembali langsung di baris breadcrumb.
$tautanKembali = empty($tombolKembaliInline) ? submenu_back_url() : null;
?>
<?php if ($tautanKembali): ?>
    <div class="container back-bar">
        <a class="back-link" href="<?= e($tautanKembali) ?>" aria-label="Kembali">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="m15 18-6-6 6-6"/>
            </svg>
            Kembali
        </a>
    </div>
<?php endif; ?>
