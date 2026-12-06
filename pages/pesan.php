<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_login();
$pengguna = current_user();
$userId = (int) $pengguna['id'];

$offers = is_teknisi() ? $repo->offersForTechnician($userId) : $repo->offersForUser($userId);
$masuk = [];
$terkirim = [];
foreach ($offers as $offer) {
    if ($offer['status'] !== 'menunggu') {
        continue;
    }
    if ((int) $offer['user_id'] === $userId) {
        if ($offer['initiated_by'] === 'teknisi') {
            $masuk[] = $offer;
        } else {
            $terkirim[] = $offer;
        }
    } else {
        if ($offer['initiated_by'] === 'user') {
            $masuk[] = $offer;
        } else {
            $terkirim[] = $offer;
        }
    }
}

$percakapan = $repo->conversationsForUser($userId);

$pageTitle = 'Pesan';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <nav class="breadcrumb" aria-label="Remah roti">
            <a href="<?= url('/index.php') ?>">Beranda</a>
            <span>/</span>
            <span>Pesan</span>
        </nav>
        <h1>Pesan &amp; konsultasi</h1>
        <p>Kelola pengajuan teknisi dan lanjutkan percakapan di dalam FIXIT.</p>
    </div>
</div>

<div class="container" style="padding-top:2rem;padding-bottom:4rem">
    <?php if (!$masuk && !$terkirim && !$percakapan): ?>
        <div class="empty-state">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                <path d="M21 15a2 2 0 0 1-2 2H8l-4 4V5a2 2 0 0 1 2-2h13a2 2 0 0 1 2 2z"/>
            </svg>
            <h2>Belum ada pesan</h2>
            <p>Lakukan diagnosis agar teknisi dapat melihat masalah Anda, atau cari teknisi di direktori.</p>
            <a class="btn btn-primary" href="<?= is_teknisi() ? url('/pages/teknisi_cari.php') : url('/pages/diagnosis.php') ?>">
                <?= is_teknisi() ? 'Cari diagnosis' : 'Mulai diagnosis' ?>
            </a>
        </div>
    <?php endif; ?>

    <?php if ($masuk): ?>
        <section class="panel" id="undangan-masuk" style="margin-bottom:1.5rem">
            <div class="panel-head">
                <h2>Pengajuan masuk</h2>
                <span class="badge badge-warning"><?= count($masuk) ?></span>
            </div>
            <div class="panel-body flush">
                <div class="offer-list">
                    <?php foreach ($masuk as $offer): ?>
                        <?php
                        $lawan = (int) $offer['user_id'] === $userId
                            ? (trim((string) ($offer['toko_teknisi'] ?? '')) ?: (string) $offer['nama_teknisi'])
                            : nama_samar((string) $offer['nama_user']);
                        ?>
                        <article class="offer-item">
                            <div class="offer-main">
                                <div class="offer-title">
                                    <span class="user-avatar" aria-hidden="true"><?= e(inisial($lawan)) ?></span>
                                    <strong><?= e($lawan) ?></strong>
                                    <span class="badge badge-warning">Menunggu</span>
                                </div>
                                <p class="small muted mb-0">
                                    <?= e(format_tanggal($offer['waktu_diagnosis'], true)) ?> &middot;
                                    <?= e($offer['hasil_teratas'] ?: 'Diagnosis') ?>
                                </p>
                                <?php if (!empty($offer['pesan'])): ?>
                                    <blockquote class="offer-message"><?= e($offer['pesan']) ?></blockquote>
                                <?php endif; ?>
                            </div>
                            <div class="offer-actions">
                                <?php if ((int) $offer['user_id'] === $userId): ?>
                                    <a class="btn btn-ghost btn-sm" href="<?= url('/pages/teknisi_detail.php?id=' . (int) $offer['teknisi_id'] . '&diagnosis=' . (int) $offer['diagnosis_id']) ?>">Lihat teknisi</a>
                                <?php else: ?>
                                    <a class="btn btn-ghost btn-sm" href="<?= url('/pages/teknisi_diagnosis.php?id=' . (int) $offer['diagnosis_id']) ?>">Lihat diagnosis</a>
                                <?php endif; ?>
                                <form method="post" action="<?= url('/pages/aksi_pengajuan.php') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="offer_id" value="<?= (int) $offer['id'] ?>">
                                    <input type="hidden" name="redirect" value="/pages/pesan.php">
                                    <button type="submit" name="aksi" value="terima" class="btn btn-primary btn-sm">Terima</button>
                                </form>
                                <form method="post" action="<?= url('/pages/aksi_pengajuan.php') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="offer_id" value="<?= (int) $offer['id'] ?>">
                                    <input type="hidden" name="redirect" value="/pages/pesan.php">
                                    <button type="submit" name="aksi" value="tolak" class="btn btn-ghost btn-sm">Tolak</button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($terkirim): ?>
        <section class="panel" style="margin-bottom:1.5rem">
            <div class="panel-head">
                <h2>Pengajuan terkirim</h2>
            </div>
            <div class="panel-body flush">
                <div class="offer-list">
                    <?php foreach ($terkirim as $offer): ?>
                        <?php
                        $lawan = (int) $offer['user_id'] === $userId
                            ? (string) $offer['nama_teknisi']
                            : nama_samar((string) $offer['nama_user']);
                        ?>
                        <article class="offer-item">
                            <div class="offer-main">
                                <div class="offer-title">
                                    <strong><?= e($lawan) ?></strong>
                                    <span class="badge badge-warning">Menunggu respons</span>
                                </div>
                                <p class="small muted mb-0">
                                    <?= e(format_tanggal($offer['waktu_diagnosis'], true)) ?> &middot;
                                    <?= e($offer['hasil_teratas'] ?: 'Diagnosis') ?>
                                </p>
                            </div>
                            <div class="offer-actions">
                                <form method="post" action="<?= url('/pages/aksi_pengajuan.php') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="offer_id" value="<?= (int) $offer['id'] ?>">
                                    <input type="hidden" name="redirect" value="/pages/pesan.php">
                                    <button type="submit" name="aksi" value="batal" class="btn btn-ghost btn-sm">Batalkan</button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <section class="panel">
        <div class="panel-head">
            <h2>Percakapan</h2>
        </div>
        <div class="panel-body flush">
            <?php if (!$percakapan): ?>
                <div class="table-empty">Belum ada percakapan aktif. Terima pengajuan untuk membuka chat.</div>
            <?php else: ?>
                <div class="conversation-list">
                    <?php foreach ($percakapan as $item): ?>
                        <?php
                        $tokoLawan = (int) $item['user_id'] === $userId
                            ? trim((string) ($item['toko_teknisi'] ?? ''))
                            : '';
                        $namaLawan = $tokoLawan !== '' ? $tokoLawan : (string) $item['lawan_nama'];
                        ?>
                        <a class="conversation-item" href="<?= url('/pages/percakapan.php?id=' . (int) $item['id']) ?>">
                            <span class="user-avatar" aria-hidden="true"><?= e(inisial($namaLawan)) ?></span>
                            <span class="conversation-main">
                                <span class="conversation-top">
                                    <strong><?= e($namaLawan) ?></strong>
                                    <?php if ((int) $item['belum_dibaca'] > 0): ?>
                                        <span class="nav-badge"><?= (int) $item['belum_dibaca'] ?></span>
                                    <?php endif; ?>
                                    <span class="muted small"><?= e(format_tanggal($item['waktu_pesan_terakhir'] ?: $item['direspons_pada'], true)) ?></span>
                                </span>
                                <span class="conversation-sub"><?= e($item['hasil_teratas'] ?: 'Konsultasi') ?></span>
                                <span class="conversation-preview"><?= e(excerpt((string) ($item['pesan_terakhir'] ?? 'Belum ada pesan.'), 90)) ?></span>
                            </span>
                            <span class="badge <?= $item['status'] === 'selesai' ? 'badge-green' : 'badge-ai' ?>">
                                <?= $item['status'] === 'selesai' ? 'Selesai' : 'Aktif' ?>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
