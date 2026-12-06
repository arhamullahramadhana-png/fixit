<?php
/**
 * Panel brand untuk halaman masuk dan daftar.
 * Variabel opsional: $authKicker, $authTitle, $authText, $authPoints.
 */
$authKicker = $authKicker ?? 'FIXIT';
$authTitle = $authTitle ?? 'Perbaiki perangkat tanpa tebak-tebakan.';
$authText = $authText ?? 'Diagnosis awal, riwayat, dan teknisi terverifikasi dalam satu tempat.';
$authPoints = $authPoints ?? [];
?>
<aside class="auth-brand">
    <div class="auth-brand-top">
        <span class="auth-brand-badge"><?= e($authKicker) ?></span>
        <p class="auth-brand-title"><?= e($authTitle) ?></p>
        <p class="auth-brand-text"><?= e($authText) ?></p>
    </div>

    <?php if ($authPoints): ?>
        <ul class="auth-brand-points">
            <?php foreach ($authPoints as $point): ?>
                <li>
                    <span class="auth-brand-check" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 6 9 17l-5-5"/>
                        </svg>
                    </span>
                    <span>
                        <strong><?= e($point['title']) ?></strong>
                        <small><?= e($point['text']) ?></small>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <p class="auth-brand-foot">
        <span class="auth-brand-dot" aria-hidden="true"></span>
        Aman dan tanpa biaya awal. Konsultasi dibuka setelah pengajuan diterima.
    </p>
</aside>
