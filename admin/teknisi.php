<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
require_once __DIR__ . '/_layout.php';

$status = (string) ($_GET['status'] ?? '');
if (!in_array($status, ['menunggu', 'terverifikasi', 'ditolak'], true)) {
    $status = '';
}
$q = trim((string) ($_GET['q'] ?? ''));

if (is_post()) {
    csrf_verify();
    $userId = post_int('user_id');
    $aksi = post_str('status');
    $catatan = post_str('catatan');
    $filter = post_str('filter');

    try {
        $repo->verifyTechnician($userId, (int) current_user()['id'], $aksi, $catatan ?: null);
        flash('success', $aksi === 'terverifikasi'
            ? 'Teknisi berhasil diverifikasi.'
            : 'Status teknisi diperbarui menjadi ditolak.');
    } catch (InvalidArgumentException $e) {
        flash('error', $e->getMessage());
    } catch (Throwable $e) {
        error_log('Verifikasi teknisi gagal: ' . $e->getMessage());
        flash('error', 'Verifikasi gagal diproses. Coba lagi.');
    }

    if (!in_array($filter, ['menunggu', 'terverifikasi', 'ditolak'], true)) {
        $filter = '';
    }
    $kembali = '/admin/teknisi.php';
    if ($filter !== '') {
        $kembali .= '?status=' . urlencode($filter);
    }
    redirect($kembali);
}

$daftar = $repo->techniciansForAdmin($status, $q);
$statistik = $repo->technicianStats();

$tabs = [
    ''              => ['label' => 'Semua', 'jumlah' => $statistik['menunggu'] + $statistik['terverifikasi'] + $statistik['ditolak']],
    'menunggu'      => ['label' => 'Menunggu', 'jumlah' => $statistik['menunggu']],
    'terverifikasi' => ['label' => 'Terverifikasi', 'jumlah' => $statistik['terverifikasi']],
    'ditolak'       => ['label' => 'Ditolak', 'jumlah' => $statistik['ditolak']],
];
$tautanStatus = '/admin/teknisi.php';
if ($status !== '') {
    $tautanStatus .= '?status=' . urlencode($status);
}

admin_header(
    'Teknisi',
    'teknisi.php',
    'Tinjau profil, setujui, atau cabut verifikasi teknisi.',
    '<a class="btn btn-outline btn-sm" href="' . url('/pages/teknisi.php') . '">Lihat direktori</a>'
);
?>

<div class="stat-grid stat-grid-4" style="margin-bottom:1.2rem">
    <div class="stat-card">
        <span>Menunggu verifikasi</span>
        <strong><?= $statistik['menunggu'] ?></strong>
    </div>
    <div class="stat-card">
        <span>Teknisi terverifikasi</span>
        <strong><?= $statistik['terverifikasi'] ?></strong>
    </div>
    <div class="stat-card">
        <span>Konsultasi</span>
        <strong><?= $statistik['konsultasi'] ?></strong>
    </div>
    <div class="stat-card">
        <span>Rating rata-rata</span>
        <strong><?= number_format($statistik['rating_rata'], 1, ',', '.') ?></strong>
    </div>
</div>

<div class="filter-bar">
    <div class="admin-tabs">
        <?php foreach ($tabs as $nilai => $tab): ?>
            <a class="admin-tab<?= $status === $nilai ? ' is-active' : '' ?>" href="<?= url('/admin/teknisi.php' . ($nilai !== '' ? '?status=' . urlencode($nilai) : '')) ?>">
                <?= e($tab['label']) ?>
                <span><?= (int) $tab['jumlah'] ?></span>
            </a>
        <?php endforeach; ?>
    </div>
    <form method="get" class="filter-bar-form">
        <?php if ($status !== ''): ?>
            <input type="hidden" name="status" value="<?= e($status) ?>">
        <?php endif; ?>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama, toko, email, keterampilan">
        <button type="submit" class="btn btn-outline btn-sm">Cari</button>
        <?php if ($q !== ''): ?>
            <a class="btn btn-ghost btn-sm" href="<?= url($tautanStatus) ?>">Reset</a>
        <?php endif; ?>
    </form>
</div>

<?php if (!$daftar): ?>
    <div class="panel">
        <div class="table-empty">Tidak ada teknisi pada filter ini.</div>
    </div>
<?php else: ?>
    <div class="tech-admin-list">
        <?php foreach ($daftar as $item): ?>
            <?php $meta = offer_status_meta($item['status'] === 'terverifikasi' ? 'diterima' : ($item['status'] === 'ditolak' ? 'ditolak' : 'menunggu')); ?>
            <article class="panel tech-admin-card">
                <div class="tech-admin-head">
                    <span class="user-avatar user-avatar-lg" aria-hidden="true"><?= e(inisial((string) $item['nama'])) ?></span>
                    <div class="tech-admin-title">
                        <h2><?= e($item['nama_toko'] ?: $item['nama']) ?></h2>
                        <p class="muted small mb-0">
                            <?php if (!empty($item['nama_toko'])): ?>
                                <?= e($item['nama']) ?> &middot;
                            <?php endif; ?>
                            <?= e($item['email']) ?> &middot; <?= e($item['no_hp'] ?: 'HP belum diisi') ?> &middot; <?= e($item['kota'] ?: 'Kota belum diisi') ?>
                        </p>
                    </div>
                    <span class="badge <?= e($meta['class']) ?>"><?= e(ucfirst($item['status'])) ?></span>
                </div>

                <div class="tech-admin-body">
                    <div>
                        <h3>Keahlian</h3>
                        <?php if ($item['keahlian']): ?>
                            <div class="tech-skills">
                                <?php foreach (explode(', ', $item['keahlian']) as $skill): ?>
                                    <span class="badge badge-neutral"><?= e($skill) ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="muted small">Belum memilih kategori keahlian.</p>
                        <?php endif; ?>

                        <h3 style="margin-top:1rem">Keterampilan</h3>
                        <p class="small"><?= nl2br(e($item['keterampilan'])) ?></p>

                        <h3>Alamat toko / perusahaan</h3>
                        <p class="small mb-0"><?= nl2br(e($item['alamat'])) ?></p>
                        <?php $mapsUrl = google_maps_url((string) $item['alamat'], (string) $item['kota'], $item['link_maps'] ?? null); ?>
                        <?php if ($mapsUrl): ?>
                            <p class="small" style="margin:.35rem 0 0">
                                <a href="<?= e($mapsUrl) ?>" target="_blank" rel="noopener">Buka lokasi di Google Maps</a>
                            </p>
                        <?php endif; ?>

                        <h3 style="margin-top:1rem">CV</h3>
                        <?php if (cv_file_exists($item['cv_path'] ?? null)): ?>
                            <p class="small" style="margin-bottom:0">
                                <a class="btn btn-outline btn-sm" href="<?= url('/pages/unduh_cv.php?id=' . (int) $item['user_id']) ?>" target="_blank" rel="noopener">Lihat CV</a>
                                <?php if (!empty($item['cv_nama'])): ?>
                                    <span class="muted"><?= e($item['cv_nama']) ?></span>
                                <?php endif; ?>
                            </p>
                        <?php else: ?>
                            <p class="small" style="margin-bottom:0"><span class="badge badge-warning">CV belum diunggah</span></p>
                        <?php endif; ?>

                        <?php if (!empty($item['catatan_admin'])): ?>
                            <div class="form-note" style="margin-top:1rem">
                                <strong>Catatan admin:</strong> <?= e($item['catatan_admin']) ?>
                            </div>
                        <?php endif; ?>

                        <p class="muted small" style="margin-top:1rem;margin-bottom:0">
                            Didaftarkan <?= e(format_tanggal($item['dibuat_pada'])) ?>.
                            <?php if (!empty($item['diverifikasi_pada'])): ?>
                                Diverifikasi <?= e(format_tanggal($item['diverifikasi_pada'], true)) ?>.
                            <?php endif; ?>
                        </p>
                    </div>

                    <div class="tech-admin-actions">
                        <?php if ($item['status'] !== 'terverifikasi'): ?>
                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="user_id" value="<?= (int) $item['user_id'] ?>">
                                <input type="hidden" name="status" value="terverifikasi">
                                <input type="hidden" name="filter" value="<?= e($status) ?>">
                                <button type="submit" class="btn btn-primary btn-sm btn-block">Setujui teknisi</button>
                            </form>
                        <?php endif; ?>

                        <details class="admin-action-details"<?= $item['status'] === 'ditolak' ? ' open' : '' ?>>
                            <summary class="btn btn-outline btn-sm btn-block">
                                <?= $item['status'] === 'terverifikasi' ? 'Cabut verifikasi' : 'Tolak / beri catatan' ?>
                            </summary>
                            <form method="post" class="admin-action-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="user_id" value="<?= (int) $item['user_id'] ?>">
                                <input type="hidden" name="status" value="ditolak">
                                <input type="hidden" name="filter" value="<?= e($status) ?>">
                                <label for="catatan-<?= (int) $item['user_id'] ?>">Catatan untuk teknisi</label>
                                <textarea id="catatan-<?= (int) $item['user_id'] ?>" name="catatan" rows="3" maxlength="500" required placeholder="Jelaskan bagian profil yang perlu diperbaiki."><?= e($item['catatan_admin'] ?? '') ?></textarea>
                                <button type="submit" class="btn btn-danger btn-sm btn-block">
                                    <?= $item['status'] === 'terverifikasi' ? 'Cabut verifikasi' : 'Tolak profil' ?>
                                </button>
                            </form>
                        </details>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php admin_footer(); ?>
