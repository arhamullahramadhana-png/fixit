<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_login();
$pengguna = current_user();
$userId = (int) $pengguna['id'];
$offerId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$offer = require_offer_participant($offerId);
if (!in_array($offer['status'], ['diterima', 'selesai'], true)) {
    flash('info', 'Chat akan terbuka setelah pengajuan diterima.');
    redirect('/pages/pesan.php');
}

$adalahUser = (int) $offer['user_id'] === $userId;

if (is_post()) {
    csrf_verify();
    $aksi = post_str('aksi');

    if ($aksi === 'kirim') {
        $isi = post_str('isi');
        if ($offer['status'] !== 'diterima') {
            flash('error', 'Percakapan ini sudah ditutup.');
        } elseif ($isi === '') {
            flash('error', 'Pesan tidak boleh kosong.');
        } elseif (mb_strlen($isi) > 2000) {
            flash('error', 'Pesan maksimal 2.000 karakter.');
        } else {
            $terakhir = (int) ($_SESSION['chat_terakhir'][$offerId] ?? 0);
            if ((time() - $terakhir) < 1) {
                flash('error', 'Tunggu sebentar sebelum mengirim pesan lagi.');
            } else {
                $repo->sendMessage($offerId, $userId, $isi);
                $_SESSION['chat_terakhir'][$offerId] = time();
            }
        }
        redirect('/pages/percakapan.php?id=' . $offerId . '#pesan-terakhir');
    }

    if ($aksi === 'rating') {
        $bintang = post_int('bintang');
        $ulasan = post_str('ulasan');
        try {
            $repo->saveRating($offerId, $userId, $bintang, $ulasan !== '' ? mb_substr($ulasan, 0, 1000) : null);
            flash('success', 'Rating berhasil disimpan. Terima kasih!');
            redirect('/pages/pesan.php');
        } catch (InvalidArgumentException $e) {
            flash('error', $e->getMessage());
        } catch (Throwable $e) {
            error_log('Simpan rating gagal: ' . $e->getMessage());
            flash('error', 'Rating gagal disimpan. Coba lagi.');
        }
        redirect('/pages/percakapan.php?id=' . $offerId . '#rating');
    }
}

$offer = $repo->offer($offerId);
if (!$offer) {
    flash('error', 'Percakapan tidak ditemukan.');
    redirect('/pages/pesan.php');
}

$repo->markMessagesRead($offerId, $userId);
$messages = $repo->messagesForOffer($offerId);
$lastId = $messages ? (int) $messages[count($messages) - 1]['id'] : 0;
$rating = $repo->ratingForOffer($offerId);

$bisaRating = $adalahUser && $offer['status'] === 'selesai'
    && (!$rating || (strtotime((string) $rating['dibuat_pada']) + 7 * 86400) >= time());
$ratingTerkunci = $rating && !$bisaRating;

if ($adalahUser) {
    $lawanNamaAsli = (string) $offer['nama_teknisi'];
    $lawanToko = trim((string) ($offer['toko_teknisi'] ?? ''));
    $lawanNama = $lawanToko !== '' ? $lawanToko : $lawanNamaAsli;
    $lawanHp = (string) ($offer['hp_teknisi'] ?? '');
    $lawanKota = (string) ($offer['kota_teknisi'] ?? '');
    $lawanAlamat = (string) ($offer['alamat_teknisi'] ?? '');
} else {
    $lawanNamaAsli = (string) $offer['nama_user'];
    $lawanToko = '';
    $lawanNama = $lawanNamaAsli;
    $lawanHp = (string) ($offer['hp_user'] ?? '');
    $lawanKota = (string) ($offer['kota_user'] ?? '');
    $lawanAlamat = '';
}

$tombolKembaliInline = true;
$pageTitle = 'Chat dengan ' . $lawanNama;
require __DIR__ . '/../includes/header.php';
?>

<div class="container chat-page">
    <div class="page-crumb">
        <?php require __DIR__ . '/../includes/back_link.php'; ?>
        <nav class="breadcrumb" aria-label="Remah roti">
            <a href="<?= url('/index.php') ?>">Beranda</a>
            <span>/</span>
            <a href="<?= url('/pages/pesan.php') ?>">Pesan</a>
            <span>/</span>
            <span>Chat</span>
        </nav>
    </div>

    <div class="conversation-shell">
        <section class="chat-card">
            <header class="chat-header chat-header-conversation">
                <span class="user-avatar" aria-hidden="true"><?= e(inisial($lawanNama)) ?></span>
                <div>
                    <h1><?= e($lawanNama) ?></h1>
                    <p>
                        <?php if ($lawanToko !== ''): ?>
                            Teknisi: <?= e($lawanNamaAsli) ?> &middot;
                        <?php endif; ?>
                        <?= e($lawanKota ?: 'Kota belum diisi') ?> &middot;
                        <?= $offer['status'] === 'selesai' ? 'Konsultasi selesai' : 'Konsultasi aktif' ?>
                    </p>
                </div>
                <?php if ($offer['status'] === 'diterima' && $adalahUser): ?>
                    <form method="post" action="<?= url('/pages/aksi_pengajuan.php') ?>" class="chat-header-action" data-confirm="Tandai konsultasi ini selesai? Chat akan menjadi hanya-baca.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="offer_id" value="<?= (int) $offerId ?>">
                        <input type="hidden" name="aksi" value="selesai">
                        <input type="hidden" name="redirect" value="/pages/percakapan.php?id=<?= (int) $offerId ?>">
                        <button type="submit" class="btn btn-outline btn-sm">Tandai selesai</button>
                    </form>
                <?php endif; ?>
            </header>

            <div class="chat-context">
                <span>Diagnosis: <strong><?= e($offer['hasil_teratas'] ?: 'Diagnosis') ?></strong></span>
                <span class="muted small"><?= e(format_tanggal($offer['waktu_diagnosis'], true)) ?></span>
            </div>

            <div
                class="chat-messages chat-messages-conversation"
                data-chat-thread
                data-offer-id="<?= (int) $offerId ?>"
                data-after-id="<?= $lastId ?>"
                data-api="<?= url('/api/pesan.php') ?>"
                data-csrf="<?= e(csrf_token()) ?>"
                data-status="<?= e($offer['status']) ?>"
                aria-live="polite"
                id="pesan-terakhir"
            >
                <?php if (!$messages): ?>
                    <p class="chat-empty" data-chat-empty>Belum ada pesan. Mulai percakapan dengan menyapa.</p>
                <?php endif; ?>

                <?php foreach ($messages as $pesan): ?>
                    <?php $milikSaya = (int) $pesan['sender_id'] === $userId; ?>
                    <div class="chat-bubble-row<?= $milikSaya ? ' is-mine' : '' ?>" data-message-id="<?= (int) $pesan['id'] ?>">
                        <div class="chat-bubble">
                            <div class="chat-bubble-text"><?= e($pesan['isi']) ?></div>
                            <span class="chat-bubble-time"><?= e(date('H:i', strtotime((string) $pesan['dibuat_pada']))) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($offer['status'] === 'diterima'): ?>
                <form method="post" class="chat-input chat-input-conversation" data-chat-form>
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="kirim">
                    <label class="sr-only" for="isi">Tulis pesan</label>
                    <div class="chat-input-row">
                        <textarea id="isi" name="isi" rows="2" maxlength="2000" placeholder="Tulis pesan..." required></textarea>
                        <button type="submit" class="btn btn-primary chat-send" aria-label="Kirim pesan">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="m22 2-7 20-4-9-9-4z"/><path d="M22 2 11 13"/>
                            </svg>
                        </button>
                    </div>
                    <span class="chat-error" data-chat-error role="alert"></span>
                </form>
            <?php else: ?>
                <div class="chat-locked">
                    Konsultasi sudah selesai. Percakapan hanya dapat dibaca.
                </div>
            <?php endif; ?>
        </section>

        <aside class="chat-aside">
            <div class="panel">
                <div class="panel-head">
                    <h2>Kontak</h2>
                </div>
                <div class="panel-body">
                    <p class="small muted">Terbuka karena pengajuan sudah diterima.</p>
                    <p class="mb-1"><strong><?= e($lawanNama) ?></strong></p>
                    <?php if ($lawanToko !== ''): ?>
                        <p class="small muted mb-1">Teknisi: <?= e($lawanNamaAsli) ?></p>
                    <?php endif; ?>
                    <?php if ($lawanHp): ?>
                        <p class="mb-1">
                            <a href="<?= e(phone_wa_url($lawanHp)) ?>" target="_blank" rel="noopener"><?= e($lawanHp) ?></a>
                        </p>
                        <p class="small muted">Buka WhatsApp</p>
                    <?php endif; ?>
                    <?php if ($lawanAlamat): ?>
                        <hr>
                        <p class="small mb-0"><?= nl2br(e($lawanAlamat)) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <h2>Keamanan</h2>
                </div>
                <div class="panel-body">
                    <p class="small muted mb-0">
                        Jangan mengirim kata sandi atau kode OTP. Pembayaran di luar FIXIT bukan tanggung jawab platform.
                        Laporkan pesan mencurigakan kepada admin.
                    </p>
                </div>
            </div>
        </aside>
    </div>

    <?php if ($offer['status'] === 'selesai'): ?>
        <section class="panel rating-panel" id="rating">
            <div class="panel-head">
                <h2>Rating teknisi</h2>
            </div>
            <div class="panel-body">
                <?php if (!$adalahUser): ?>
                    <?php if ($rating): ?>
                        <div class="rating-existing">
                            <span class="rating-stars" aria-hidden="true"><?= rating_bintang((float) $rating['bintang']) ?></span>
                            <strong><?= (int) $rating['bintang'] ?>/5</strong>
                            <?php if (!empty($rating['ulasan'])): ?>
                                <p><?= nl2br(e($rating['ulasan'])) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <p class="muted mb-0">Pengguna belum memberi rating untuk konsultasi ini.</p>
                    <?php endif; ?>
                <?php elseif ($rating && $ratingTerkunci): ?>
                    <div class="rating-existing">
                        <span class="rating-stars" aria-hidden="true"><?= rating_bintang((float) $rating['bintang']) ?></span>
                        <strong><?= (int) $rating['bintang'] ?>/5</strong>
                        <?php if (!empty($rating['ulasan'])): ?>
                            <p><?= nl2br(e($rating['ulasan'])) ?></p>
                        <?php endif; ?>
                        <p class="small muted mb-0">Batas 7 hari untuk mengubah rating sudah lewat.</p>
                    </div>
                <?php else: ?>
                    <?php if ($rating): ?>
                        <p class="small muted">Anda masih dapat mengubah rating ini sampai 7 hari setelah dibuat.</p>
                    <?php endif; ?>
                    <form method="post" class="rating-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="rating">

                        <fieldset class="field rating-field">
                            <legend>Nilai konsultasi</legend>
                            <div class="rating-input">
                                <?php for ($bintang = 5; $bintang >= 1; $bintang--): ?>
                                    <input type="radio" id="bintang-<?= $bintang ?>" name="bintang" value="<?= $bintang ?>"<?= (int) ($rating['bintang'] ?? 0) === $bintang ? ' checked' : '' ?> required>
                                    <label for="bintang-<?= $bintang ?>" title="<?= $bintang ?> bintang">&#9733;</label>
                                <?php endfor; ?>
                            </div>
                        </fieldset>

                        <div class="field">
                            <label for="ulasan">Ulasan (opsional)</label>
                            <textarea id="ulasan" name="ulasan" rows="3" maxlength="1000" placeholder="Bagaimana pengalaman konsultasi Anda?"><?= e($rating['ulasan'] ?? '') ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">Simpan rating</button>
                    </form>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>
</div>

<script src="<?= asset('/assets/js/percakapan.js') ?>" defer></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
