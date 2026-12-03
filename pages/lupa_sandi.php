<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

if (is_logged_in()) {
    redirect('/pages/riwayat.php');
}

$error = '';
$success = '';
$email = '';
$demoLink = '';
$demoNote = '';

if (is_post()) {
    csrf_verify();
    $email = strtolower(post_str('email'));

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Masukkan alamat email yang valid.';
    } else {
        $stmt = $pdo->prepare('SELECT id, nama, email FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            $token = password_reset_create(
                $pdo,
                (int) $user['id'],
                $_SERVER['REMOTE_ADDR'] ?? null
            );

            if ($token !== null) {
                $resetUrl = app_url('/pages/reset_sandi.php') . '?token=' . urlencode($token);

                if (!$mailer->isConfigured()) {
                    error_log('FIXIT: BREVO_API_KEY/MAIL_FROM belum dikonfigurasi; email reset tidak dikirim.');
                    if (is_local_request()) {
                        $demoLink = $resetUrl;
                        $demoNote = 'Mode demo: API email belum dikonfigurasi, jadi link reset ditampilkan di sini.';
                    }
                } elseif (!$mailer->sendPasswordReset((string) $user['email'], (string) $user['nama'], $resetUrl)) {
                    if (is_local_request()) {
                        $demoLink = $resetUrl;
                        $demoNote = 'Email gagal dikirim. Untuk pengujian lokal, gunakan link di bawah.';
                    }
                }
            }
        }

        if ($error === '') {
            $success = 'Jika email tersebut terdaftar, link pengaturan ulang kata sandi sudah dikirim. '
                . 'Periksa kotak masuk dan folder spam Anda.';
        }
    }
}

$pageTitle = 'Lupa Kata Sandi';
require __DIR__ . '/../includes/header.php';
?>

<div class="container auth-wrap">
    <div class="auth-card">
        <h1>Lupa kata sandi?</h1>
        <p>Masukkan email akun FIXIT Anda. Kami akan mengirim tautan untuk membuat kata sandi baru.</p>

        <?php if ($error): ?>
            <div class="flash flash-error" style="margin-bottom:1.2rem"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="flash flash-success" style="margin-bottom:1.2rem"><?= e($success) ?></div>
        <?php endif; ?>

        <?php if ($demoLink !== ''): ?>
            <div class="flash flash-info" style="margin-bottom:1.2rem">
                <?= e($demoNote) ?><br>
                <a href="<?= e($demoLink) ?>" style="word-break:break-all"><?= e($demoLink) ?></a>
            </div>
        <?php endif; ?>

        <form method="post" novalidate>
            <?= csrf_field() ?>

            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required>
                <span class="hint">Gunakan email yang Anda pakai saat mendaftar.</span>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Kirim link reset</button>
        </form>

        <div class="auth-foot">
            Ingat kata sandi? <a href="<?= url('/pages/login.php') ?>">Masuk</a><br>
            Belum punya akun? <a href="<?= url('/pages/daftar.php') ?>">Daftar sekarang</a>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
