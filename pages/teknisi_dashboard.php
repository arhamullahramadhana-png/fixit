<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_teknisi();
$pengguna = current_user();
$userId = (int) $pengguna['id'];
$profil = $repo->technicianProfile($userId);
$status = (string) ($profil['status'] ?? 'belum_lengkap');
$terverifikasi = $status === 'terverifikasi';

$offers = $repo->offersForTechnician($userId);
$masuk = [];
$terkirim = [];
$aktif = [];
$selesai = [];
foreach ($offers as $offer) {
    if ($offer['status'] === 'menunggu' && $offer['initiated_by'] === 'user') {
        $masuk[] = $offer;
    } elseif ($offer['status'] === 'menunggu' && $offer['initiated_by'] === 'teknisi') {
        $terkirim[] = $offer;
    } elseif ($offer['status'] === 'diterima') {
        $aktif[] = $offer;
    } elseif ($offer['status'] === 'selesai') {
        $selesai[] = $offer;
    }
}

$rating = $repo->technicianRatingSummary($userId);
$diagnosisTerbuka = $terverifikasi ? count($repo->openDiagnosesForTechnician($userId, null, '', '', 100)) : 0;
$skills = $repo->technicianSkills($userId);

$pageTitle = 'Dashboard teknisi';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <nav class="breadcrumb" aria-label="Remah roti">
            <a href="<?= url('/index.php') ?>">Beranda</a>
            <span>/</span>
            <span>Dashboard teknisi</span>
        </nav>
        <div class="page-header-row">
            <div>
                <h1>Dashboard teknisi</h1>
                <p>Kelola pengajuan, undangan, dan konsultasi Anda.</p>
            </div>
            <div class="page-header-actions" style="margin-top: 20px;">
                <a class="btn btn-outline" href="<?= url('/pages/profil_teknisi.php') ?>">Edit profil</a>
                <?php if ($terverifikasi): ?>
                    <a class="btn btn-primary" href="<?= url('/pages/teknisi_cari.php') ?>">Cari diagnosis</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="container" style="padding-top:2rem;padding-bottom:4rem">
    <?php if ($status === 'belum_lengkap'): ?>
        <div class="notice notice-warning">
            <strong>Profil belum lengkap.</strong>
            Isi alamat toko/perusahaan, keterampilan, kategori keahlian, dan unggah CV agar admin dapat memverifikasi akun Anda.
            <a href="<?= url('/pages/profil_teknisi.php') ?>">Lengkapi profil</a>
        </div>
    <?php elseif ($status === 'menunggu'): ?>
        <div class="notice notice-warning">
            <strong>Menunggu verifikasi admin.</strong>
            Anda belum tampil di rekomendasi pengguna. Pantau halaman ini setelah admin meninjau profil.
        </div>
    <?php elseif ($status === 'ditolak'): ?>
        <div class="notice notice-danger">
            <strong>Profil ditolak.</strong>
            <?= e($profil['catatan_admin'] ?: 'Perbaiki profil lalu ajukan ulang.') ?>
            <a href="<?= url('/pages/profil_teknisi.php') ?>">Perbaiki profil</a>
        </div>
    <?php endif; ?>

    <?php if ($profil && !cv_file_exists($profil['cv_path'] ?? null)): ?>
        <div class="notice notice-warning">
            <strong>CV belum diunggah.</strong>
            Unggah CV dalam format PDF agar profil Anda dapat ditinjau dan dipertahankan admin.
            <a href="<?= url('/pages/profil_teknisi.php') ?>">Unggah CV</a>
        </div>
    <?php endif; ?>

    <div class="stat-grid stat-grid-4">
        <div class="stat-card">
            <span>Pengajuan masuk</span>
            <strong><?= count($masuk) ?></strong>
            <small class="muted">menunggu respons Anda</small>
        </div>
        <div class="stat-card">
            <span>Undangan terkirim</span>
            <strong><?= count($terkirim) ?></strong>
            <small class="muted">menunggu respons pengguna</small>
        </div>
        <div class="stat-card">
            <span>Konsultasi aktif</span>
            <strong><?= count($aktif) ?></strong>
            <small class="muted">chat sedang berjalan</small>
        </div>
        <div class="stat-card<?= $terverifikasi ? '' : ' is-warning' ?>">
            <span>Diagnosis terbuka</span>
            <strong><?= $diagnosisTerbuka ?></strong>
            <small class="muted"><?= $terverifikasi ? 'bisa Anda ajukan' : 'perlu verifikasi' ?></small>
        </div>
    </div>

    <div class="dashboard-grid">
        <section class="panel">
            <div class="panel-head">
                <h2>Pengajuan masuk</h2>
            </div>
            <div class="panel-body flush">
                <?php if (!$masuk): ?>
                    <div class="table-empty">Belum ada pengguna yang mengundang Anda.</div>
                <?php else: ?>
                    <div class="offer-list">
                        <?php foreach ($masuk as $offer): ?>
                            <article class="offer-item">
                                <div class="offer-main">
                                    <div class="offer-title">
                                        <strong><?= e(nama_samar((string) $offer['nama_user'])) ?></strong>
                                        <span class="badge badge-neutral"><?= e($offer['kota_user'] ?: 'Kota belum diisi') ?></span>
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
                                    <a class="btn btn-ghost btn-sm" href="<?= url('/pages/teknisi_diagnosis.php?id=' . (int) $offer['diagnosis_id']) ?>">Lihat diagnosis</a>
                                    <form method="post" action="<?= url('/pages/aksi_pengajuan.php') ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="offer_id" value="<?= (int) $offer['id'] ?>">
                                        <input type="hidden" name="redirect" value="/pages/teknisi_dashboard.php">
                                        <button type="submit" name="aksi" value="terima" class="btn btn-primary btn-sm">Terima</button>
                                    </form>
                                    <form method="post" action="<?= url('/pages/aksi_pengajuan.php') ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="offer_id" value="<?= (int) $offer['id'] ?>">
                                        <input type="hidden" name="redirect" value="/pages/teknisi_dashboard.php">
                                        <button type="submit" name="aksi" value="tolak" class="btn btn-ghost btn-sm">Tolak</button>
                                    </form>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="panel">
            <div class="panel-head">
                <h2>Undangan terkirim</h2>
            </div>
            <div class="panel-body flush">
                <?php if (!$terkirim): ?>
                    <div class="table-empty">Belum ada undangan yang Anda kirim.</div>
                <?php else: ?>
                    <div class="offer-list">
                        <?php foreach ($terkirim as $offer): ?>
                            <article class="offer-item">
                                <div class="offer-main">
                                    <div class="offer-title">
                                        <strong><?= e(nama_samar((string) $offer['nama_user'])) ?></strong>
                                        <span class="badge badge-warning">Menunggu</span>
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
                                        <input type="hidden" name="redirect" value="/pages/teknisi_dashboard.php">
                                        <button type="submit" name="aksi" value="batal" class="btn btn-ghost btn-sm">Batalkan</button>
                                    </form>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="panel">
            <div class="panel-head">
                <h2>Konsultasi aktif</h2>
            </div>
            <div class="panel-body flush">
                <?php if (!$aktif): ?>
                    <div class="table-empty">Tidak ada konsultasi yang sedang berjalan.</div>
                <?php else: ?>
                    <div class="offer-list">
                        <?php foreach ($aktif as $offer): ?>
                            <article class="offer-item">
                                <div class="offer-main">
                                    <div class="offer-title">
                                        <strong><?= e($offer['nama_user']) ?></strong>
                                        <span class="badge badge-green">Aktif</span>
                                    </div>
                                    <p class="small muted mb-0">
                                        <?= e($offer['hasil_teratas'] ?: 'Diagnosis') ?> &middot;
                                        <?= e(format_tanggal($offer['waktu_diagnosis'])) ?>
                                    </p>
                                    <p class="small mb-0">
                                        HP:
                                        <?php if (!empty($offer['no_hp'])): ?>
                                            <a href="<?= e(phone_wa_url((string) $offer['no_hp'])) ?>" target="_blank" rel="noopener"><?= e($offer['no_hp']) ?></a>
                                        <?php else: ?>
                                            <span class="muted">belum diisi</span>
                                        <?php endif; ?>
                                    </p>
                                </div>
                                <div class="offer-actions">
                                    <a class="btn btn-primary btn-sm" href="<?= url('/pages/percakapan.php?id=' . (int) $offer['id']) ?>">Buka chat</a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="panel">
            <div class="panel-head">
                <h2>Profil dan rating</h2>
            </div>
            <div class="panel-body">
                <div class="profile-identity">
                    <span class="user-avatar user-avatar-lg" aria-hidden="true"><?= e(inisial((string) $pengguna['nama'])) ?></span>
                    <div>
                        <strong><?= e($pengguna['nama']) ?></strong>
                        <?php if (!empty($profil['nama_toko'])): ?>
                            <span class="muted small"><?= e($profil['nama_toko']) ?></span>
                        <?php endif; ?>
                        <span class="rating-stars" aria-hidden="true"><?= rating_bintang($rating['rata']) ?></span>
                        <span class="muted small"><?= number_format($rating['rata'], 1, ',', '.') ?> dari <?= $rating['total'] ?> ulasan</span>
                    </div>
                </div>

                <?php if ($skills): ?>
                    <div class="tech-skills" style="margin-top:1rem">
                        <?php foreach ($skills as $skill): ?>
                            <span class="badge badge-neutral"><?= e($skill['nama_kategori']) ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="profile-actions">
                    <a class="btn btn-outline btn-sm" href="<?= url('/pages/teknisi_detail.php?id=' . $userId) ?>">Lihat profil publik</a>
                    <a class="btn btn-ghost btn-sm" href="<?= url('/pages/profil.php') ?>">Profil akun</a>
                </div>
            </div>
        </section>
    </div>

    <?php if ($selesai): ?>
        <section class="panel" style="margin-top:1.5rem">
            <div class="panel-head">
                <h2>Konsultasi selesai</h2>
            </div>
            <div class="panel-body flush">
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Pengguna</th>
                                <th>Diagnosis</th>
                                <th>Selesai</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($selesai as $offer): ?>
                                <tr>
                                    <td><?= e($offer['nama_user']) ?></td>
                                    <td><?= e($offer['hasil_teratas'] ?: 'Diagnosis') ?></td>
                                    <td class="small nowrap"><?= e(format_tanggal($offer['selesai_pada'], true)) ?></td>
                                    <td class="actions"><a class="btn btn-ghost btn-sm" href="<?= url('/pages/percakapan.php?id=' . (int) $offer['id']) ?>">Lihat</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
