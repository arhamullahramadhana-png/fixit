<?php

declare(strict_types=1);

/** Tombol kembali inline yang menyatu dengan baris breadcrumb. */
$tautanKembaliInline = submenu_back_url();
if ($tautanKembaliInline !== null):
    ?>
    <a class="back-link back-link-inline" href="<?= e($tautanKembaliInline) ?>" aria-label="Kembali">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="m15 18-6-6 6-6"/>
        </svg>
        Kembali
    </a>
    <?php
endif;
