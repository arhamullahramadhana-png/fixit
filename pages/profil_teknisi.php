<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_teknisi();
$pengguna = current_user();
$userId = (int) $pengguna['id'];
$wajib = isset($_GET['wajib']);

$profil = $repo->technicianProfile($userId);
$skillIds = $repo->technicianSkillIds($userId);
$kategori = $repo->categories();

$error = '';
$namaToko = (string) ($profil['nama_toko'] ?? '');
$alamat = (string) ($profil['alamat'] ?? '');
$keterampilan = (string) ($profil['keterampilan'] ?? '');
$linkMaps = (string) ($profil['link_maps'] ?? '');
$cvPath = (string) ($profil['cv_path'] ?? '');
$cvNama = (string) ($profil['cv_nama'] ?? '');
$cvAda = cv_file_exists($cvPath);

if (is_post()) {
    csrf_verify();
    $namaToko = post_str('nama_toko');
    $alamat = post_str('alamat');
    $keterampilan = post_str('keterampilan');
    $linkMaps = post_str('link_maps');
    $skillIds = post_ids('skills');

    $cvBerkas = $_FILES['cv'] ?? null;
    $adaCvBaru = is_array($cvBerkas)
        && (int) ($cvBerkas['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    $cvBaru = null;

    if (mb_strlen($namaToko) > 150) {
        $error = 'Nama toko/perusahaan maksimal 150 karakter.';
    } elseif ($alamat === '' || $keterampilan === '') {
        $error = 'Alamat toko/perusahaan dan keterampilan wajib diisi.';
    } elseif (mb_strlen($alamat) < 10) {
        $error = 'Alamat terlalu singkat. Tulis alamat toko/perusahaan yang dapat ditemui.';
    } elseif (mb_strlen($keterampilan) < 20) {
        $error = 'Ceritakan keterampilan Anda minimal 20 karakter.';
    } elseif (!$skillIds) {
        $error = 'Pilih minimal satu kategori keahlian.';
    } elseif (mb_strlen($linkMaps) > 500) {
        $error = 'Link Google Maps terlalu panjang.';
    } elseif ($linkMaps !== '' && !maps_url_valid($linkMaps)) {
        $error = 'Link Google Maps tidak valid. Tempel tautan dari aplikasi Google Maps.';
    } elseif (!$adaCvBaru && !$cvAda) {
        $error = 'CV wajib diunggah dalam format PDF.';
    } elseif ($adaCvBaru) {
        $unggah = simpan_cv($cvBerkas);
        if ($unggah['error'] !== '') {
            $error = $unggah['error'];
        } else {
            $cvBaru = $unggah;
        }
    }

    if ($error === '') {
        try {
            $repo->saveTechnicianProfile(
                $userId,
                $alamat,
                $keterampilan,
                $skillIds,
                $linkMaps !== '' ? $linkMaps : null,
                $cvBaru['path'] ?? null,
                $cvBaru['nama'] ?? null,
                $namaToko !== '' ? $namaToko : null
            );

            if ($cvBaru !== null && $cvPath !== '') {
                hapus_cv($cvPath);
            }

            flash('success', 'Profil teknisi tersimpan. Admin akan meninjau data Anda.');
            redirect('/pages/teknisi_dashboard.php');
        } catch (Throwable $e) {
            if ($cvBaru !== null) {
                hapus_cv($cvBaru['path']);
            }
            error_log('Simpan profil teknisi gagal: ' . $e->getMessage());
            $error = 'Profil gagal disimpan. Coba lagi.';
        }
    }
}

$status = $profil['status'] ?? '';
$tombolKembaliInline = true;
$pageTitle = 'Profil teknisi';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <div class="page-crumb">
            <?php require __DIR__ . '/../includes/back_link.php'; ?>
            <nav class="breadcrumb" aria-label="Remah roti">
                <a href="<?= url('/index.php') ?>">Beranda</a>
                <span>/</span>
                <a href="<?= url('/pages/teknisi_dashboard.php') ?>">Dashboard teknisi</a>
                <span>/</span>
                <span>Profil</span>
            </nav>
        </div>
        <h1>Profil teknisi</h1>
        <p>Data ini tampil di direktori teknisi setelah diverifikasi admin.</p>
    </div>
</div>

<div class="container profile-wrap">
    <?php if ($wajib && !$profil): ?>
        <div class="notice notice-warning">
            <strong>Lengkapi profil dulu.</strong>
            Sebelum dapat menerima konsultasi, isi nama dan alamat toko/perusahaan, keterampilan, minimal satu kategori keahlian, dan unggah CV.
        </div>
    <?php elseif ($profil && !$cvAda): ?>
        <div class="notice notice-warning">
            <strong>CV belum diunggah.</strong>
            Unggah CV dalam format PDF agar profil Anda dapat ditinjau admin.
        </div>
    <?php endif; ?>

    <?php if ($status === 'menunggu'): ?>
        <div class="notice notice-warning">
            <strong>Menunggu verifikasi admin.</strong>
            Profil Anda sudah tersimpan, tetapi belum tampil di rekomendasi dan belum bisa mengajukan diri ke diagnosis pengguna.
            <?php if (!empty($profil['catatan_admin'])): ?>
                Catatan admin: <?= e($profil['catatan_admin']) ?>
            <?php endif; ?>
        </div>
    <?php elseif ($status === 'ditolak'): ?>
        <div class="notice notice-danger">
            <strong>Profil ditolak.</strong>
            <?= e($profil['catatan_admin'] ?: 'Perbaiki data profil lalu ajukan ulang.') ?>
            Simpan ulang profil untuk mengajukan verifikasi kembali.
        </div>
    <?php elseif ($status === 'terverifikasi'): ?>
        <div class="notice notice-success">
            <strong>Profil terverifikasi.</strong>
            Anda sudah tampil di direktori teknisi dan dapat menerima pengajuan dari pengguna.
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="flash flash-error" style="margin-bottom:1.2rem"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="profile-grid">
        <section class="panel">
            <div class="panel-head">
                <h2>Data teknisi</h2>
            </div>
            <div class="panel-body">
                <form method="post" enctype="multipart/form-data" novalidate>
                    <?= csrf_field() ?>

                    <div class="field">
                        <label for="nama_toko">Nama toko / perusahaan</label>
                        <input type="text" id="nama_toko" name="nama_toko" value="<?= e($namaToko) ?>" maxlength="150" placeholder="Contoh: FIXIT Computer Service">
                        <span class="hint">Nama usaha yang tampil di direktori. Jika kosong, nama pribadi Anda yang ditampilkan.</span>
                    </div>

                    <div class="field">
                        <label for="alamat">Alamat toko / perusahaan</label>
                        <textarea id="alamat" name="alamat" rows="3" required placeholder="Contoh: Jl. Merdeka No. 10, Bandung"><?= e($alamat) ?></textarea>
                        <span class="hint">Alamat ini tampil di profil publik agar pengguna tahu lokasi toko/perusahaan Anda.</span>
                    </div>

                    <div class="field">
                        <label for="link_maps">Link Google Maps (opsional)</label>
                        <input type="url" id="link_maps" name="link_maps" value="<?= e($linkMaps) ?>" maxlength="500" placeholder="https://maps.app.goo.gl/...">
                        <span class="hint">Tempel tautan lokasi toko dari Google Maps. Jika kosong, pengguna tetap bisa membuka pencarian dari alamat dan kota Anda.</span>
                    </div>

                    <div class="field">
                        <label for="keterampilan">Keterampilan dan layanan</label>
                        <textarea id="keterampilan" name="keterampilan" rows="5" required placeholder="Ceritakan pengalaman, layanan yang ditawarkan, dan peralatan yang Anda miliki."><?= e($keterampilan) ?></textarea>
                    </div>

                    <div class="field">
                        <label for="cv">CV (PDF, maks. 5 MB)</label>
                        <?php if ($cvAda): ?>
                            <div class="cv-current">
                                <span class="badge badge-green">CV tersimpan</span>
                                <a href="<?= url('/pages/unduh_cv.php?id=' . $userId) ?>" target="_blank" rel="noopener"><?= e($cvNama ?: 'Lihat CV') ?></a>
                            </div>
                        <?php endif; ?>
                        <input type="file" id="cv" name="cv" accept="application/pdf,.pdf"<?= $cvAda ? '' : ' required' ?>>
                        <span class="hint">
                            <?= $cvAda
                                ? 'Unggah berkas baru hanya jika ingin mengganti CV.'
                                : 'Wajib diunggah saat pertama kali melengkapi profil.' ?>
                            CV hanya dapat dibuka oleh Anda dan admin.
                        </span>
                    </div>

                    <fieldset class="field field-fieldset">
                        <legend>Kategori keahlian</legend>
                        <p class="hint">Pilih semua kategori yang benar-benar Anda tangani. Rekomendasi pengguna memakai data ini.</p>
                        <div class="choice-grid">
                            <?php foreach ($kategori as $item): ?>
                                <label class="choice-card">
                                    <input type="checkbox" name="skills[]" value="<?= (int) $item['id'] ?>"<?= in_array((int) $item['id'], $skillIds, true) ? ' checked' : '' ?>>
                                    <span>
                                        <strong><?= e($item['nama_kategori']) ?></strong>
                                        <small><?= e($item['slug']) ?></small>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>

                    <button type="submit" class="btn btn-primary">Simpan profil teknisi</button>
                </form>
            </div>
        </section>

        <aside class="profile-side">
            <div class="panel">
                <div class="panel-head">
                    <h2>Identitas akun</h2>
                </div>
                <div class="panel-body">
                    <div class="profile-identity">
                        <span class="user-avatar user-avatar-lg" aria-hidden="true"><?= e(inisial((string) $pengguna['nama'])) ?></span>
                        <div>
                            <strong><?= e($pengguna['nama']) ?></strong>
                            <span class="muted small"><?= e($pengguna['email']) ?></span>
                        </div>
                    </div>
                    <p class="small muted">Nama, nomor HP, dan kota diatur di <a href="<?= url('/pages/profil.php') ?>">profil akun</a>.</p>
                    <p class="small muted mb-0">Status verifikasi: <strong><?= e(ucfirst($status ?: 'belum lengkap')) ?></strong></p>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <h2>Tips profil</h2>
                </div>
                <div class="panel-body">
                    <ul class="small muted" style="margin:0;padding-left:1.1rem">
                        <li>Pilih kategori yang benar-benar Anda kuasai.</li>
                        <li>Tulis layanan spesifik, misalnya ganti panel atau reballing.</li>
                        <li>Tempel link Google Maps agar pengguna mudah menemukan toko Anda.</li>
                        <li>Profil yang lengkap lebih mungkin dipilih pengguna.</li>
                    </ul>
                </div>
            </div>
        </aside>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
