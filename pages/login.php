<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

if (is_logged_in()) {
    redirect('/pages/riwayat.php');
}

$error = '';
$email = '';

if (is_post()) {
    csrf_verify();
    $email = strtolower(post_str('email'));
    $password = post_str('password');

    if ($email === '' || $password === '') {
        $error = 'Email dan kata sandi wajib diisi.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'    => (int) $user['id'],
                'nama'  => $user['nama'],
                'email' => $user['email'],
                'role'  => $user['role'],
            ];

            $target = (string) ($_SESSION['redirect_after_login'] ?? '');
            unset($_SESSION['redirect_after_login']);

            if ($target === '') {
                $target = match ($user['role']) {
                    'admin'   => url('/admin/index.php'),
                    'teknisi' => url('/pages/teknisi_dashboard.php'),
                    default   => url('/pages/riwayat.php'),
                };
            }
            $_SESSION['setelah_profil'] = $target;

            $userId = (int) $user['id'];
            $butuhProfilDasar = $user['role'] !== 'admin'
                && (trim((string) ($user['no_hp'] ?? '')) === '' || trim((string) ($user['kota'] ?? '')) === '');

            if ($butuhProfilDasar) {
                flash('info', 'Lengkapi nomor HP dan kota Anda sebelum melanjutkan.');
                redirect('/pages/profil.php?lengkapi=1');
            }

            if ($user['role'] === 'teknisi') {
                $profilTeknisi = $repo->technicianProfile($userId);
                $butuhProfilTeknisi = !$profilTeknisi
                    || trim((string) $profilTeknisi['alamat']) === ''
                    || trim((string) $profilTeknisi['keterampilan']) === ''
                    || !cv_file_exists($profilTeknisi['cv_path'] ?? null)
                    || !$repo->technicianSkillIds($userId);

                if ($butuhProfilTeknisi) {
                    flash('info', 'Lengkapi profil teknisi dan unggah CV terlebih dahulu.');
                    redirect('/pages/profil_teknisi.php?wajib=1');
                }
            }

            flash('success', 'Selamat datang kembali, ' . $user['nama'] . '.');
            header('Location: ' . $target);
            exit;
        }

        $error = 'Email atau kata sandi tidak cocok.';
    }
}

$authKicker = 'Akun FIXIT';
$authTitle = 'Solusi perangkat, dari diagnosis sampai teknisi.';
$authText = 'Masuk untuk menyimpan riwayat diagnosis dan berkonsultasi dengan teknisi terverifikasi.';
$authPoints = [
    ['title' => 'Riwayat tersimpan', 'text' => 'Hasil diagnosis bisa dibuka lagi kapan saja.'],
    ['title' => 'Teknisi terpercaya', 'text' => 'Profil teknisi ditinjau admin sebelum tampil.'],
    ['title' => 'Chat yang aman', 'text' => 'Nomor HP baru terbuka setelah pengajuan diterima.'],
];

$pageTitle = 'Masuk';
require __DIR__ . '/../includes/header.php';
?>

<div class="container auth-wrap auth-wrap-split">
    <div class="auth-shell">
        <?php require __DIR__ . '/../includes/auth_brand.php'; ?>

        <div class="auth-card">
            <h1>Masuk ke FIXIT</h1>
            <p>Simpan riwayat diagnosis dan akses fitur yang membutuhkan akun.</p>

            <?php if ($error): ?>
                <div class="flash flash-error" style="margin-bottom:1.2rem"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" novalidate>
                <?= csrf_field() ?>

                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required>
                </div>

                <div class="field">
                    <label for="password">Kata sandi</label>
                    <div class="password-wrap">
                        <input type="password" id="password" name="password" autocomplete="current-password" required>
                        <button type="button" class="password-toggle" data-password-toggle="password">Tampilkan</button>
                    </div>
                    <div class="field-aside">
                        <a href="<?= url('/pages/lupa_sandi.php') ?>">Lupa kata sandi?</a>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Masuk</button>
            </form>

            <div class="auth-foot">
                Belum punya akun? <a href="<?= url('/pages/daftar.php') ?>">Daftar sekarang</a>
                <span class="auth-foot-sep">&middot;</span>
                <a href="<?= url('/pages/daftar_teknisi.php') ?>">Daftar sebagai teknisi</a>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
