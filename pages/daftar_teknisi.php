<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

if (is_logged_in()) {
    redirect(is_teknisi() ? '/pages/teknisi_dashboard.php' : '/pages/riwayat.php');
}

$error = '';
$nama = '';
$email = '';
$noHp = '';
$kota = '';

if (is_post()) {
    csrf_verify();
    $nama = post_str('nama');
    $email = strtolower(post_str('email'));
    $noHp = post_str('no_hp');
    $kota = post_str('kota');
    $password = post_str('password');
    $konfirmasi = post_str('password_confirm');
    $noHpBersih = normalize_phone($noHp);

    if ($nama === '' || $email === '' || $noHp === '' || $kota === '' || $password === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (mb_strlen($email) > 150) {
        $error = 'Email terlalu panjang.';
    } elseif (mb_strlen($nama) < 2) {
        $error = 'Nama minimal 2 karakter.';
    } elseif (mb_strlen($nama) > 100) {
        $error = 'Nama maksimal 100 karakter.';
    } elseif (!kota_indonesia_valid($kota)) {
        $error = 'Pilih kabupaten/kota dari daftar.';
    } elseif ($noHpBersih === null) {
        $error = 'Nomor HP tidak valid. Gunakan format 08xxxxxxxxxx.';
    } elseif (strlen($password) < 8) {
        $error = 'Kata sandi minimal 8 karakter.';
    } elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi kata sandi tidak cocok.';
    } else {
        $cek = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $cek->execute([$email]);

        if ($cek->fetch()) {
            $error = 'Email tersebut sudah terdaftar. Silakan masuk.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO users (nama, email, password_hash, no_hp, kota, role) VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $nama,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                $noHpBersih,
                $kota,
                'teknisi',
            ]);
            $userId = (int) $pdo->lastInsertId();

            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'    => $userId,
                'nama'  => $nama,
                'email' => $email,
                'role'  => 'teknisi',
            ];

            flash('success', 'Akun teknisi dibuat. Lengkapi profil, keahlian, dan CV Anda untuk ditinjau admin.');
            redirect('/pages/profil_teknisi.php?wajib=1');
        }
    }
}

$authKicker = 'Mitra teknisi';
$authTitle = 'Jangkau lebih banyak pelanggan di sekitar Anda.';
$authText = 'Daftar sebagai teknisi FIXIT, lengkapi profil dan CV, lalu tunggu verifikasi admin.';
$authPoints = [
    ['title' => 'Pelanggan sesuai keahlian', 'text' => 'Rekomendasi memakai kategori, rating, dan kota.'],
    ['title' => 'Profil yang jelas', 'text' => 'Alamat toko dan lokasi Google Maps tampil ke pengguna.'],
    ['title' => 'CV ditinjau admin', 'text' => 'CV hanya bisa dibuka teknisi pemilik dan admin.'],
];

$pageTitle = 'Daftar teknisi';
require __DIR__ . '/../includes/header.php';
?>

<div class="container auth-wrap auth-wrap-split">
    <div class="auth-shell auth-shell-tall">
        <?php require __DIR__ . '/../includes/auth_brand.php'; ?>

        <div class="auth-card auth-card-wide">
            <h1>Daftar sebagai teknisi</h1>
            <p>Setelah membuat akun, lengkapi alamat toko/perusahaan, keterampilan, kategori keahlian, dan CV. Admin akan meninjau profil sebelum Anda tampil di rekomendasi pengguna.</p>

            <ol class="auth-steps">
                <li>Buat akun dasar.</li>
                <li>Lengkapi profil dan unggah CV.</li>
                <li>Tunggu verifikasi admin.</li>
            </ol>

            <div class="form-note">
                Siapkan CV dalam format <strong>PDF</strong> (maksimal 5 MB). CV diunggah pada langkah profil setelah akun dibuat.
            </div>

            <?php if ($error): ?>
                <div class="flash flash-error" style="margin-bottom:1.2rem"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" novalidate>
                <?= csrf_field() ?>

                <div class="field">
                    <label for="nama">Nama lengkap</label>
                    <input type="text" id="nama" name="nama" value="<?= e($nama) ?>" autocomplete="name" required>
                </div>

                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required>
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
                    <?= render_kota_datalist('kota-indonesia') ?>
                    <span class="hint" id="kota-hint">Ketik nama kota/kabupaten, lalu pilih dari saran yang muncul.</span>
                </div>

                <div class="field">
                    <label for="password">Kata sandi</label>
                    <div class="password-wrap">
                        <input type="password" id="password" name="password" autocomplete="new-password" required>
                        <button type="button" class="password-toggle" data-password-toggle="password">Tampilkan</button>
                    </div>
                    <span class="hint">Minimal 8 karakter.</span>
                </div>

                <div class="field">
                    <label for="password_confirm">Ulangi kata sandi</label>
                    <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Buat akun teknisi</button>
            </form>

            <div class="auth-foot">
                Sudah punya akun? <a href="<?= url('/pages/login.php') ?>">Masuk</a>
                <span class="auth-foot-sep">&middot;</span>
                Mencari bantuan? <a href="<?= url('/pages/daftar.php') ?>">Daftar sebagai pengguna</a>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
