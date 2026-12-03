<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

if (is_logged_in()) {
    redirect('/pages/riwayat.php');
}

$token = '';
if (isset($_GET['token']) && is_string($_GET['token'])) {
    $token = trim($_GET['token']);
}
if ($token === '' && isset($_POST['token']) && is_string($_POST['token'])) {
    $token = trim($_POST['token']);
}

$reset = $token !== '' ? password_reset_find($pdo, $token) : null;
$error = '';

if (is_post()) {
    csrf_verify();

    if (!$reset) {
        $error = 'Link reset tidak valid atau sudah kedaluwarsa. Silakan minta link baru.';
    } else {
        $password = post_str('password');
        $konfirmasi = post_str('password_confirm');

        if ($password === '' || $konfirmasi === '') {
            $error = 'Kata sandi baru dan konfirmasinya wajib diisi.';
        } elseif (strlen($password) < 8) {
            $error = 'Kata sandi minimal 8 karakter.';
        } elseif ($password !== $konfirmasi) {
            $error = 'Konfirmasi kata sandi tidak cocok.';
        } else {
            $pdo->beginTransaction();

            try {
                $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $stmt->execute([password_hash($password, PASSWORD_DEFAULT), (int) $reset['user_id']]);

                $stmt = $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?');
                $stmt->execute([(int) $reset['id']]);

                $stmt = $pdo->prepare('DELETE FROM password_resets WHERE user_id = ? AND id <> ?');
                $stmt->execute([(int) $reset['user_id'], (int) $reset['id']]);

                $pdo->commit();
            } catch (Throwable $resetError) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('FIXIT reset password error: ' . $resetError->getMessage());
                $error = 'Kata sandi gagal disimpan. Silakan coba lagi.';
            }

            if ($error === '') {
                flash('success', 'Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru.');
                redirect('/pages/login.php');
            }
        }
    }
}

$pageTitle = 'Reset Kata Sandi';
require __DIR__ . '/../includes/header.php';
?>

<div class="container auth-wrap">
    <div class="auth-card">
        <?php if (!$reset): ?>
            <h1>Link tidak valid</h1>
            <p>Link pengaturan ulang kata sandi tidak valid, sudah dipakai, atau sudah kedaluwarsa.</p>

            <?php if ($error): ?>
                <div class="flash flash-error" style="margin-bottom:1.2rem"><?= e($error) ?></div>
            <?php endif; ?>

            <a class="btn btn-primary btn-block" href="<?= url('/pages/lupa_sandi.php') ?>">Minta link baru</a>

            <div class="auth-foot">
                Sudah ingat kata sandi? <a href="<?= url('/pages/login.php') ?>">Masuk</a>
            </div>
        <?php else: ?>
            <h1>Buat kata sandi baru</h1>
            <p>Halo <?= e($reset['nama']) ?>. Masukkan kata sandi baru untuk akun <?= e($reset['email']) ?>.</p>

            <?php if ($error): ?>
                <div class="flash flash-error" style="margin-bottom:1.2rem"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="token" value="<?= e($token) ?>">

                <div class="field">
                    <label for="password">Kata sandi baru</label>
                    <div class="password-wrap">
                        <input type="password" id="password" name="password" autocomplete="new-password" required>
                        <button type="button" class="password-toggle" data-password-toggle="password">Tampilkan</button>
                    </div>
                    <span class="hint">Minimal 8 karakter.</span>
                </div>

                <div class="field">
                    <label for="password_confirm">Ulangi kata sandi baru</label>
                    <div class="password-wrap">
                        <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" required>
                        <button type="button" class="password-toggle" data-password-toggle="password_confirm">Tampilkan</button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Simpan kata sandi baru</button>
            </form>

            <div class="auth-foot">
                Sudah ingat kata sandi? <a href="<?= url('/pages/login.php') ?>">Masuk</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
