<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_login();
$pengguna = current_user();
$userId = (int) $pengguna['id'];

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$userId]);
$akun = $stmt->fetch();
if (!$akun) {
    flash('error', 'Akun tidak ditemukan.');
    redirect('/pages/logout.php');
}

$lengkapi = isset($_GET['lengkapi']);
$error = '';
$nama = (string) $akun['nama'];
$noHp = (string) ($akun['no_hp'] ?? '');
$kota = (string) ($akun['kota'] ?? '');
$kotaTersimpan = trim($kota);

if (is_post()) {
    csrf_verify();
    $nama = post_str('nama');
    $noHp = post_str('no_hp');
    $kota = post_str('kota');
    $noHpBersih = normalize_phone($noHp);

    if ($nama === '' || $noHp === '' || $kota === '') {
        $error = 'Nama, nomor HP, dan kota wajib diisi.';
    } elseif (mb_strlen($nama) < 2) {
        $error = 'Nama minimal 2 karakter.';
    } elseif (mb_strlen($nama) > 100) {
        $error = 'Nama maksimal 100 karakter.';
    } elseif (!kota_indonesia_valid($kota) && $kota !== $kotaTersimpan) {
        $error = 'Pilih kabupaten/kota dari daftar.';
    } elseif ($noHpBersih === null) {
        $error = 'Nomor HP tidak valid. Gunakan format 08xxxxxxxxxx.';
    } else {
        $update = $pdo->prepare('UPDATE users SET nama = ?, no_hp = ?, kota = ? WHERE id = ?');
        $update->execute([$nama, $noHpBersih, $kota, $userId]);

        $_SESSION['user']['nama'] = $nama;
        flash('success', 'Profil berhasil diperbarui.');

        if ($lengkapi && !empty($_SESSION['setelah_profil'])) {
            $target = (string) $_SESSION['setelah_profil'];
            unset($_SESSION['setelah_profil']);
            header('Location: ' . $target);
            exit;
        }

        redirect('/pages/profil.php');
    }
}

$tombolKembaliInline = true;
$pageTitle = 'Profil';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <div class="page-crumb">
            <?php require __DIR__ . '/../includes/back_link.php'; ?>
            <nav class="breadcrumb" aria-label="Remah roti">
                <a href="<?= url('/index.php') ?>">Beranda</a>
                <span>/</span>
                <span>Profil</span>
            </nav>
        </div>
        <h1>Profil akun</h1>
        <p>Nomor HP dan kota dipakai teknisi untuk menghubungi Anda setelah pengajuan diterima.</p>
    </div>
</div>

<div class="container profile-wrap">
    <?php if ($lengkapi): ?>
        <div class="notice notice-warning">
            <strong>Lengkapi profil dulu.</strong>
            Nomor HP dan kota diperlukan agar teknisi dapat menghubungi Anda. Data ini tidak ditampilkan sebelum Anda menerima pengajuan.
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="flash flash-error" style="margin-bottom:1.2rem"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="profile-grid">
        <section class="panel">
            <div class="panel-head">
                <h2>Data diri</h2>
            </div>
            <div class="panel-body">
                <form method="post" novalidate>
                    <?= csrf_field() ?>

                    <div class="field">
                        <label for="nama">Nama lengkap</label>
                        <input type="text" id="nama" name="nama" value="<?= e($nama) ?>" autocomplete="name" required>
                    </div>

                    <div class="field">
                        <label>Email</label>
                        <input type="email" value="<?= e($akun['email']) ?>" disabled>
                        <span class="hint">Email dipakai untuk masuk dan tidak dapat diubah di halaman ini.</span>
                    </div>

                    <div class="field">
                        <label for="no_hp">Nomor HP / WhatsApp</label>
                        <input type="tel" id="no_hp" name="no_hp" value="<?= e($noHp) ?>" placeholder="08xxxxxxxxxx" autocomplete="tel" required>
                    </div>

                    <div class="field">
                        <label for="kota">Kabupaten/Kota</label>
                        <input
                            type="text"
                            id="kota"
                            name="kota"
                            value="<?= e($kota) ?>"
                            list="kota-indonesia"
                            autocomplete="address-level2"
                            placeholder="Ketik nama kota/kabupaten, misalnya Bandung"
                            data-kota-input
                            data-kota-hint="kota-hint"
                            aria-describedby="kota-hint"
                            required
                        >
                        <?= render_kota_datalist('kota-indonesia', $kotaTersimpan) ?>
                        <span class="hint" id="kota-hint">Ketik nama kota/kabupaten, lalu pilih dari saran yang muncul.</span>
                    </div>

                    <button type="submit" class="btn btn-primary">Simpan profil</button>
                </form>
            </div>
        </section>

        <aside class="profile-side">
            <div class="panel">
                <div class="panel-head">
                    <h2>Akun</h2>
                </div>
                <div class="panel-body">
                    <div class="profile-identity">
                        <span class="user-avatar user-avatar-lg" aria-hidden="true"><?= e(inisial($nama)) ?></span>
                        <div>
                            <strong><?= e($nama) ?></strong>
                            <span class="muted small"><?= e(ucfirst((string) $akun['role'])) ?></span>
                        </div>
                    </div>

                    <ul class="profile-links">
                        <?php if (is_teknisi()): ?>
                            <li><a href="<?= url('/pages/profil_teknisi.php') ?>">Profil teknisi &amp; keahlian</a></li>
                            <li><a href="<?= url('/pages/teknisi_dashboard.php') ?>">Dashboard teknisi</a></li>
                        <?php endif; ?>
                        <li><a href="<?= url('/pages/riwayat.php') ?>">Riwayat diagnosis</a></li>
                        <li><a href="<?= url('/pages/pesan.php') ?>">Pesan &amp; konsultasi</a></li>
                    </ul>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <h2>Privasi</h2>
                </div>
                <div class="panel-body">
                    <p class="small muted mb-0">
                        Sebelum Anda menerima pengajuan, teknisi hanya melihat nama yang disamarkan dan kota.
                        Nama lengkap, nomor HP, dan riwayat chat baru terbuka setelah pengajuan diterima.
                    </p>
                </div>
            </div>
        </aside>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
