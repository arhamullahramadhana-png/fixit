<?php

declare(strict_types=1);

/** Escape output untuk mencegah XSS. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Bangun URL internal aplikasi. */
function url(string $path = ''): string
{
    if ($path === '') {
        return BASE_URL . '/';
    }
    return BASE_URL . '/' . ltrim($path, '/');
}

/** Bangun URL absolut, dipakai untuk tautan di dalam email. */
function app_url(string $path = ''): string
{
    $configured = getenv('APP_URL');
    if (is_string($configured) && trim($configured) !== '') {
        $base = rtrim(trim($configured), '/');
    } else {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
            || (($_SERVER['SERVER_PORT'] ?? '') === '443');
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        if (!preg_match('/^(?:[A-Za-z0-9.\-]+|\[[0-9A-Fa-f:]+\])(?::\d+)?$/', $host)) {
            $host = 'localhost';
        }
        $base = ($https ? 'https' : 'http') . '://' . $host . BASE_URL;
    }

    if ($path === '') {
        return $base . '/';
    }
    return $base . '/' . ltrim($path, '/');
}

/** Apakah aplikasi sedang dibuka dari komputer lokal (untuk mode demo). */
function is_local_request(): bool
{
    $host = parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);
    $host = is_string($host) ? strtolower($host) : '';

    return in_array($host, ['localhost', '127.0.0.1', '[::1]', '::1'], true);
}

/** Alias untuk aset statis, dengan versi berdasarkan waktu ubah berkas. */
function asset(string $path): string
{
    $url = url($path);
    $file = dirname(__DIR__) . '/' . ltrim($path, '/');

    if (is_file($file)) {
        $url .= '?v=' . filemtime($file);
    }

    return $url;
}

/** Redirect ke halaman internal. */
function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Simpan pesan sekali tampil. */
function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash_get(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/** Token CSRF. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    $token = $_POST['_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('Sesi formulir sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.');
    }
}

/** Data pengguna yang sedang masuk. */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user']['id']);
}

function is_admin(): bool
{
    return is_logged_in() && ($_SESSION['user']['role'] ?? '') === 'admin';
}

/** Nilai POST sebagai string aman. */
function post_str(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

/** Nilai POST sebagai integer. */
function post_int(string $key, int $default = 0): int
{
    return (int) ($_POST[$key] ?? $default);
}

/** Kumpulan id integer dari input checkbox. */
function post_ids(string $key): array
{
    $value = $_POST[$key] ?? [];
    if (!is_array($value)) {
        return [];
    }
    return array_values(array_unique(array_filter(array_map('intval', $value))));
}

function format_tanggal(?string $datetime, bool $dengan_jam = false): string
{
    if (!$datetime) {
        return '-';
    }
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    $ts = strtotime($datetime);
    if ($ts === false) {
        return $datetime;
    }
    $hasil = date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
    if ($dengan_jam) {
        $hasil .= ', ' . date('H.i', $ts);
    }
    return $hasil;
}

function excerpt(string $html, int $limit = 150): string
{
    $teks = trim(preg_replace('/\s+/', ' ', strip_tags($html)) ?? '');
    if (mb_strlen($teks) <= $limit) {
        return $teks;
    }
    return rtrim(mb_substr($teks, 0, $limit)) . '...';
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-');
}

function score_persen(float|string $score): int
{
    return (int) round((float) $score * 100);
}

/** Label dan kelas CSS untuk tingkat risiko. */
function risk_meta(string $level): array
{
    return match ($level) {
        'tinggi' => ['label' => 'Risiko tinggi', 'class' => 'risk-tinggi'],
        'rendah' => ['label' => 'Risiko rendah', 'class' => 'risk-rendah'],
        default  => ['label' => 'Risiko sedang', 'class' => 'risk-sedang'],
    };
}

/**
 * Label pilihan komponen 3D untuk langkah solusi.
 *
 * @return array<string, string>
 */
function solusi_komponen_options(): array
{
    $opsi = [];
    foreach (solusi_komponen_meta() as $kunci => $meta) {
        $opsi[$kunci] = $meta['label'];
    }
    return $opsi;
}

/**
 * Pilihan komponen untuk form admin, dengan penanda hardware/software.
 *
 * @return array<string, string>
 */
function solusi_komponen_admin_options(): array
{
    $opsi = [];
    foreach (solusi_komponen_meta() as $kunci => $meta) {
        $grup = ($meta['mode'] ?? 'hardware') === 'software' ? 'Software' : 'Hardware';
        $opsi[$kunci] = $grup . ' — ' . $meta['label'];
    }
    return $opsi;
}

/**
 * Metadata komponen 3D: label, keterangan, catatan keselamatan, dan mode.
 *
 * @return array<string, array{label: string, detail: string, safety: string, mode: string}>
 */
function solusi_komponen_meta(): array
{
    return [
        'umum' => [
            'label'  => 'Perangkat utuh',
            'detail' => 'Kenali bagian luar laptop sebelum membuka bagian apa pun.',
            'safety' => 'Matikan perangkat dan lepaskan charger sebelum membuka casing.',
            'mode'   => 'hardware',
        ],
        'layar' => [
            'label'  => 'Layar & engsel',
            'detail' => 'Panel layar dan kabel fleksibel yang menghubungkannya ke mainboard.',
            'safety' => 'Kabel fleksibel layar sangat tipis dan mudah putus. Jangan membongkar panel sendiri.',
            'mode'   => 'hardware',
        ],
        'keyboard' => [
            'label'  => 'Keyboard & touchpad',
            'detail' => 'Tombol, touchpad, dan konektor pita di bawah dek keyboard.',
            'safety' => 'Lepaskan baterai sebelum melepas konektor pita agar tidak terjadi korsleting.',
            'mode'   => 'hardware',
        ],
        'baterai' => [
            'label'  => 'Baterai',
            'detail' => 'Sel baterai di bagian bawah laptop, biasanya di bawah keyboard.',
            'safety' => 'Hentikan pemakaian bila baterai menggembung. Jangan menekan atau menusuk sel baterai.',
            'mode'   => 'hardware',
        ],
        'daya' => [
            'label'  => 'Adaptor & port daya',
            'detail' => 'Port charger, adaptor, dan jalur daya menuju mainboard.',
            'safety' => 'Gunakan charger dengan tegangan dan arus yang sesuai spesifikasi perangkat.',
            'mode'   => 'hardware',
        ],
        'ram' => [
            'label'  => 'RAM',
            'detail' => 'Modul memori pada slot SO-DIMM di dekat prosesor.',
            'safety' => 'Pegang modul pada tepinya dan lepaskan baterai sebelum mengganti RAM.',
            'mode'   => 'hardware',
        ],
        'penyimpanan' => [
            'label'  => 'Penyimpanan',
            'detail' => 'SSD/HDD pada slot M.2 atau SATA beserta konektornya.',
            'safety' => 'Cadangkan data penting sebelum melepas atau mengganti media penyimpanan.',
            'mode'   => 'hardware',
        ],
        'kipas' => [
            'label'  => 'Kipas & pendingin',
            'detail' => 'Kipas, heatsink, dan jalur ventilasi pembuang panas.',
            'safety' => 'Jangan menyemprotkan cairan pembersih ke dalam kipas atau heatsink.',
            'mode'   => 'hardware',
        ],
        'port' => [
            'label'  => 'Port & konektor',
            'detail' => 'USB, HDMI, audio, dan slot kartu di sisi perangkat.',
            'safety' => 'Periksa benda asing pada port dengan perangkat dalam keadaan mati.',
            'mode'   => 'hardware',
        ],
        'motherboard' => [
            'label'  => 'Motherboard',
            'detail' => 'Papan utama yang menghubungkan seluruh komponen.',
            'safety' => 'Pemeriksaan motherboard sebaiknya dilakukan teknisi karena berisiko tinggi.',
            'mode'   => 'hardware',
        ],
        'sistem' => [
            'label'  => 'Sistem operasi',
            'detail' => 'Berkas sistem operasi, proses boot, dan mode pemulihan.',
            'safety' => 'Cadangkan data penting sebelum memperbaiki atau memasang ulang sistem operasi.',
            'mode'   => 'software',
        ],
        'driver' => [
            'label'  => 'Driver perangkat',
            'detail' => 'Driver yang menghubungkan sistem operasi dengan perangkat keras.',
            'safety' => 'Unduh driver hanya dari situs resmi produsen perangkat.',
            'mode'   => 'software',
        ],
        'aplikasi' => [
            'label'  => 'Aplikasi & startup',
            'detail' => 'Aplikasi, tab peramban, dan program yang berjalan saat startup.',
            'safety' => 'Tutup aplikasi dari sumber tepercaya dan hindari mematikan proses sistem sembarangan.',
            'mode'   => 'software',
        ],
        'keamanan' => [
            'label'  => 'Keamanan & malware',
            'detail' => 'Antivirus, malware, dan ekstensi peramban yang mencurigakan.',
            'safety' => 'Jangan mematikan antivirus saat pemindaian sedang berlangsung.',
            'mode'   => 'software',
        ],
        'jaringan' => [
            'label'  => 'Jaringan & internet',
            'detail' => 'Pengaturan Wi-Fi, adaptor jaringan, dan koneksi internet.',
            'safety' => 'Catat pengaturan jaringan sebelum mengubah konfigurasi.',
            'mode'   => 'software',
        ],
        'berkas' => [
            'label'  => 'Penyimpanan & berkas',
            'detail' => 'Kapasitas disk, berkas besar, dan pembersihan ruang penyimpanan.',
            'safety' => 'Cadangkan berkas penting sebelum menghapus data.',
            'mode'   => 'software',
        ],
    ];
}

/** Label komponen 3D, dengan cadangan "Perangkat utuh". */
function solusi_komponen_label(string $kunci): string
{
    $meta = solusi_komponen_meta();
    return $meta[$kunci]['label'] ?? $meta['umum']['label'];
}

/**
 * Metadata aksi viewer 3D per langkah solusi.
 *
 * @return array<string, array{label: string, detail: string, group: string}>
 */
function solusi_aksi_meta(): array
{
    return [
        'auto' => ['label' => 'Otomatis', 'detail' => 'Hanya menyorot komponen terkait tanpa animasi tambahan.', 'group' => 'Panduan'],
        'simpan_kerja' => ['label' => 'Simpan pekerjaan', 'detail' => 'Simpan dokumen dan pekerjaan yang masih terbuka sebelum layar bermasalah.', 'group' => 'Software'],
        'layar_eksternal' => ['label' => 'Gunakan layar eksternal', 'detail' => 'Sambungkan monitor atau TV sebagai layar sementara untuk memastikan gambar masih keluar.', 'group' => 'Software'],
        'peringatan' => ['label' => 'Peringatan keselamatan', 'detail' => 'Hentikan tindakan berisiko dan baca peringatan keselamatan sebelum melanjutkan.', 'group' => 'Panduan'],
        'serah_teknisi' => ['label' => 'Serahkan ke teknisi', 'detail' => 'Serahkan perangkat ke teknisi bila pemeriksaan mandiri sudah mencapai batas aman.', 'group' => 'Panduan'],
        'lepas_charger_baterai' => ['label' => 'Lepas charger & baterai', 'detail' => 'Lepas charger, lalu keluarkan baterai bila modelnya dapat dilepas.', 'group' => 'Hardware'],
        'pasang_ram' => ['label' => 'Pasang RAM', 'detail' => 'Buka slot, masukkan modul RAM sampai terkunci, lalu pasang kembali penutup.', 'group' => 'Hardware'],
        'uji_ram' => ['label' => 'Uji RAM', 'detail' => 'Uji satu modul RAM secara bergantian untuk menemukan modul yang bermasalah.', 'group' => 'Hardware'],
        'lepas_charger' => ['label' => 'Lepas charger', 'detail' => 'Lepas charger dan tahan tombol power untuk membuang daya sisa.', 'group' => 'Hardware'],
        'pola_beep' => ['label' => 'Catat pola beep', 'detail' => 'Dengarkan dan catat pola bunyi beep sebagai petunjuk komponen yang gagal.', 'group' => 'Hardware'],
        'cek_charger' => ['label' => 'Periksa charger', 'detail' => 'Periksa charger, kabel, dan konektor dari kerusakan atau koneksi longgar.', 'group' => 'Hardware'],
        'power_drain' => ['label' => 'Buang daya sisa', 'detail' => 'Lepas charger, tahan power 30 detik, lalu nyalakan kembali untuk membuang daya statis.', 'group' => 'Hardware'],
        'charger_resmi' => ['label' => 'Pakai charger resmi', 'detail' => 'Gunakan charger resmi dengan tegangan dan arus sesuai spesifikasi laptop.', 'group' => 'Hardware'],
        'baterai_kembung' => ['label' => 'Baterai menggembung', 'detail' => 'Hentikan pemakaian bila baterai menggembung; jangan menekan atau menusuk sel.', 'group' => 'Hardware'],
        'ganti_baterai' => ['label' => 'Ganti baterai', 'detail' => 'Ganti baterai yang rusak dengan baterai baru yang kompatibel.', 'group' => 'Hardware'],
        'kalibrasi_baterai' => ['label' => 'Kalibrasi baterai', 'detail' => 'Kalibrasi indikator baterai dengan siklus isi penuh dan habiskan secara aman.', 'group' => 'Hardware'],
        'ganti_charger' => ['label' => 'Ganti charger', 'detail' => 'Ganti charger atau kabel yang rusak dengan unit yang terbukti normal.', 'group' => 'Hardware'],
        'cek_port_daya' => ['label' => 'Periksa port daya', 'detail' => 'Periksa port daya dari debu, pin bengkok, atau koneksi longgar.', 'group' => 'Hardware'],
        'ventilasi' => ['label' => 'Perbaiki ventilasi', 'detail' => 'Letakkan laptop di permukaan keras agar ventilasi tidak tertutup.', 'group' => 'Hardware'],
        'bersihkan_debu' => ['label' => 'Bersihkan debu', 'detail' => 'Bersihkan debu pada kipas dan heatsink dengan udara bertekanan.', 'group' => 'Hardware'],
        'cooling_pad' => ['label' => 'Pakai cooling pad', 'detail' => 'Gunakan cooling pad untuk membantu aliran udara saat suhu tinggi.', 'group' => 'Hardware'],
        'thermal_paste' => ['label' => 'Ganti thermal paste', 'detail' => 'Ganti thermal paste yang mengering agar panas tersalur ke heatsink.', 'group' => 'Hardware'],
        'backup_data' => ['label' => 'Cadangkan data', 'detail' => 'Cadangkan data penting ke media eksternal sebelum drive benar-benar gagal.', 'group' => 'Software'],
        'hentikan_pemakaian' => ['label' => 'Hentikan pemakaian', 'detail' => 'Hentikan pemakaian saat drive mengeluarkan bunyi klik atau tik berulang.', 'group' => 'Panduan'],
        'jangan_jatuhkan' => ['label' => 'Jangan dijatuhkan', 'detail' => 'Jangan menjatuhkan atau mengguncang laptop karena drive mekanis mudah rusak.', 'group' => 'Hardware'],
        'ganti_drive' => ['label' => 'Ganti drive', 'detail' => 'Ganti media penyimpanan yang gagal dan pasang kembali data dari cadangan.', 'group' => 'Hardware'],
        'safe_mode' => ['label' => 'Masuk Safe Mode', 'detail' => 'Masuk ke Safe Mode untuk mempersempit penyebab masalah sistem.', 'group' => 'Software'],
        'pulihkan_sistem' => ['label' => 'Pulihkan sistem', 'detail' => 'Pulihkan sistem ke titik pemulihan sebelum masalah muncul.', 'group' => 'Software'],
        'media_instalasi' => ['label' => 'Siapkan media instalasi', 'detail' => 'Siapkan media instalasi resmi pada USB untuk perbaikan sistem.', 'group' => 'Software'],
        'instal_ulang' => ['label' => 'Instal ulang sistem', 'detail' => 'Instal ulang sistem operasi setelah data penting dicadangkan.', 'group' => 'Software'],
        'tutup_tab' => ['label' => 'Tutup tab', 'detail' => 'Tutup tab dan aplikasi peramban yang tidak dipakai untuk meringankan memori.', 'group' => 'Software'],
        'startup' => ['label' => 'Matikan startup', 'detail' => 'Matikan aplikasi startup yang tidak perlu agar boot lebih ringan.', 'group' => 'Software'],
        'tambah_ram' => ['label' => 'Tambah RAM', 'detail' => 'Tambahkan RAM bila kapasitas sering penuh saat banyak aplikasi terbuka.', 'group' => 'Hardware'],
        'mode_pesawat' => ['label' => 'Mode pesawat', 'detail' => 'Aktifkan mode pesawat untuk menguji apakah gangguan berasal dari koneksi nirkabel.', 'group' => 'Software'],
        'restart_router' => ['label' => 'Restart router', 'detail' => 'Restart router dan tunggu koneksi Wi-Fi tersambung kembali.', 'group' => 'Software'],
        'driver_wifi' => ['label' => 'Pasang driver Wi-Fi', 'detail' => 'Pasang ulang driver Wi-Fi dari situs resmi produsen.', 'group' => 'Software'],
        'cek_modul_wifi' => ['label' => 'Periksa modul Wi-Fi', 'detail' => 'Periksa modul Wi-Fi dan konektor antena di dalam perangkat.', 'group' => 'Hardware'],
        'bersihkan_keyboard' => ['label' => 'Bersihkan keyboard', 'detail' => 'Bersihkan debu dan kotoran di sela tombol keyboard.', 'group' => 'Hardware'],
        'keyboard_eksternal' => ['label' => 'Keyboard eksternal', 'detail' => 'Gunakan keyboard USB eksternal untuk memastikan keyboard internal bermasalah.', 'group' => 'Hardware'],
        'cek_konektor_keyboard' => ['label' => 'Periksa konektor keyboard', 'detail' => 'Periksa konektor pita keyboard yang longgar atau terlipat.', 'group' => 'Hardware'],
        'ganti_keyboard' => ['label' => 'Ganti keyboard', 'detail' => 'Ganti keyboard internal bila tombol sudah tidak merespons.', 'group' => 'Hardware'],
        'usb_port_lain' => ['label' => 'Coba port USB lain', 'detail' => 'Coba port USB lain untuk memastikan bukan port yang rusak.', 'group' => 'Hardware'],
        'uji_perangkat_lain' => ['label' => 'Uji perangkat lain', 'detail' => 'Uji perangkat USB lain pada port yang sama untuk membandingkan hasil.', 'group' => 'Hardware'],
        'driver_usb' => ['label' => 'Pasang driver USB', 'detail' => 'Pasang ulang driver USB dari situs resmi produsen.', 'group' => 'Software'],
        'scan_antivirus' => ['label' => 'Pindai antivirus', 'detail' => 'Jalankan pemindaian antivirus penuh dan karantina ancaman yang ditemukan.', 'group' => 'Software'],
        'hapus_ekstensi' => ['label' => 'Hapus ekstensi', 'detail' => 'Hapus ekstensi peramban yang mencurigakan atau tidak dikenal.', 'group' => 'Software'],
        'update_sistem' => ['label' => 'Update sistem', 'detail' => 'Perbarui sistem operasi dan antivirus ke versi terbaru.', 'group' => 'Software'],
        'backup_instal_ulang' => ['label' => 'Backup & instal ulang', 'detail' => 'Cadangkan data, lalu instal ulang sistem bila infeksi tidak bisa dibersihkan.', 'group' => 'Software'],
        'kosongkan_recycle_bin' => ['label' => 'Kosongkan recycle bin', 'detail' => 'Kosongkan recycle bin untuk membebaskan ruang penyimpanan.', 'group' => 'Software'],
        'hapus_file_besar' => ['label' => 'Hapus file besar', 'detail' => 'Hapus file dan aplikasi besar yang tidak dipakai.', 'group' => 'Software'],
        'pindah_data' => ['label' => 'Pindahkan data', 'detail' => 'Pindahkan data ke penyimpanan eksternal atau cloud.', 'group' => 'Software'],
        'ruang_kosong' => ['label' => 'Sisakan ruang kosong', 'detail' => 'Sisakan minimal 15 persen ruang kosong agar sistem tetap stabil.', 'group' => 'Software'],
    ];
}

/** Pilihan aksi datar, dipakai untuk validasi dan label. */
function solusi_aksi_options(): array
{
    $opsi = [];
    foreach (solusi_aksi_meta() as $kunci => $meta) {
        $opsi[$kunci] = $meta['label'];
    }
    return $opsi;
}

/**
 * Pilihan aksi untuk form admin, dikelompokkan menjadi optgroup.
 *
 * @return array<string, string|array<string, string>>
 */
function solusi_aksi_admin_options(): array
{
    $opsi = ['auto' => 'Otomatis — hanya sorot komponen'];
    foreach (solusi_aksi_meta() as $kunci => $meta) {
        if ($kunci === 'auto') {
            continue;
        }
        $grup = $meta['group'];
        if (!isset($opsi[$grup]) || !is_array($opsi[$grup])) {
            $opsi[$grup] = [];
        }
        $opsi[$grup][$kunci] = $meta['label'];
    }
    return $opsi;
}

/** Label aksi 3D, dengan cadangan "Otomatis". */
function solusi_aksi_label(string $kunci): string
{
    $meta = solusi_aksi_meta();
    return $meta[$kunci]['label'] ?? $meta['auto']['label'];
}

/** Keterangan aksi 3D, dengan cadangan keterangan "Otomatis". */
function solusi_aksi_detail(string $kunci): string
{
    $meta = solusi_aksi_meta();
    return $meta[$kunci]['detail'] ?? $meta['auto']['detail'];
}

/** Ikon SVG kategori berdasarkan slug. */
function category_icon(string $slug): string
{
    $paths = [
        'monitor' => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>',
        'battery' => '<rect x="2" y="7" width="16" height="10" rx="2"/><path d="M22 11v2"/><path d="M6 11v2M10 11v2"/>',
        'gauge' => '<path d="M12 14l4-4"/><path d="M3.5 18a9 9 0 1 1 17 0"/><circle cx="12" cy="14" r="1.5"/>',
        'disk' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 4v6h10V4M7 16h10"/>',
        'wifi' => '<path d="M5 12.5a10 10 0 0 1 14 0M8 16a6 6 0 0 1 8 0"/><circle cx="12" cy="19" r="1"/>',
    ];
    $path = $paths[$slug] ?? '<circle cx="12" cy="12" r="8"/>';
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" '
        . 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}

/** URL gambar artikel dengan cadangan placeholder. */
function article_image_url(?string $gambar): string
{
    return asset($gambar ?: '/assets/img/artikel-placeholder.svg');
}

/** Tandai menu navigasi yang aktif. Menerima satu atau beberapa nama file. */
function nav_active(string ...$files): string
{
    return in_array(basename($_SERVER['SCRIPT_NAME'] ?? ''), $files, true) ? ' is-active' : '';
}

/**
 * URL halaman sebelumnya yang aman untuk tombol kembali.
 *
 * Hanya memakai referer dari host yang sama; jika tidak tersedia, memakai
 * fallback internal. Mengembalikan null hanya bila fallback dikosongkan.
 */
function previous_page_url(string $fallback = '/index.php'): ?string
{
    $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
    if ($referer !== '') {
        $refererHost = parse_url($referer, PHP_URL_HOST);
        $host = parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);
        if (is_string($refererHost) && is_string($host)
            && strtolower($refererHost) === strtolower($host)) {
            $path = (string) parse_url($referer, PHP_URL_PATH);
            $query = (string) parse_url($referer, PHP_URL_QUERY);
            $fragment = (string) parse_url($referer, PHP_URL_FRAGMENT);

            if ($path !== '') {
                $currentPath = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
                $currentQuery = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_QUERY);
                if ($path !== $currentPath || $query !== $currentQuery) {
                    return $path
                        . ($query !== '' ? '?' . $query : '')
                        . ($fragment !== '' ? '#' . $fragment : '');
                }
            }
        }
    }

    return $fallback !== '' ? url($fallback) : null;
}

/**
 * Halaman induk untuk tombol kembali pada halaman submenu.
 * Mengembalikan null untuk halaman menu utama agar tombol tidak ditampilkan.
 */
function halaman_induk_kembali(): ?string
{
    $skrip = basename(str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '')));

    if ($skrip === 'riwayat.php') {
        return isset($_GET['id']) && (int) $_GET['id'] > 0 ? '/pages/riwayat.php' : null;
    }

    if ($skrip === 'profil.php') {
        if (is_admin()) {
            return '/admin/index.php';
        }
        if (is_teknisi()) {
            return '/pages/teknisi_dashboard.php';
        }
        return is_logged_in() ? '/pages/riwayat.php' : '/index.php';
    }

    $peta = [
        'artikel_detail.php'     => '/pages/artikel.php',
        'teknisi_detail.php'     => '/pages/teknisi.php',
        'percakapan.php'         => '/pages/pesan.php',
        'hasil.php'              => '/pages/diagnosis.php',
        'profil_teknisi.php'     => '/pages/teknisi_dashboard.php',
        'teknisi_cari.php'       => '/pages/teknisi_dashboard.php',
        'teknisi_diagnosis.php'  => '/pages/teknisi_cari.php',
    ];

    return $peta[$skrip] ?? null;
}

/**
 * Tautan tombol kembali khusus halaman submenu.
 * Referer internal dipakai jika tersedia; jika tidak, kembali ke halaman induk.
 */
function submenu_back_url(): ?string
{
    $induk = halaman_induk_kembali();
    if ($induk === null) {
        return null;
    }

    $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
    if ($referer !== '') {
        $refererPath = (string) parse_url($referer, PHP_URL_PATH);
        $berkasReferer = basename(str_replace('\\', '/', $refererPath));
        if (in_array($berkasReferer, ['login.php', 'daftar.php', 'daftar_teknisi.php', 'lupa_sandi.php', 'reset_sandi.php'], true)) {
            return url($induk);
        }
    }

    return previous_page_url($induk);
}

/** Bungkus pesan galat validasi. */
function validasi_gagal(string $pesan, string $kembali): never
{
    flash('error', $pesan);
    redirect($kembali);
}

/**
 * Susun ringkasan diagnosis sebagai teks polos untuk disalin atau dibagikan.
 *
 * @param array $items  hasil diagnosis, masing-masing berisi nama_penyebab, skor, dan solusi
 * @param array $gejala daftar gejala yang dipilih (memiliki kunci pertanyaan)
 */
function diagnosis_summary_text(array $items, array $gejala, ?string $waktu = null): string
{
    $baris = ['FIXIT - Ringkasan Diagnosis'];

    if ($waktu) {
        $baris[] = 'Waktu: ' . format_tanggal($waktu, true);
    }

    $baris[] = '';
    $baris[] = 'Gejala yang dipilih:';
    foreach ($gejala as $item) {
        $baris[] = '- ' . $item['pertanyaan'];
    }

    $baris[] = '';
    $baris[] = 'Kemungkinan penyebab:';
    foreach ($items as $index => $item) {
        $baris[] = ($index + 1) . '. ' . $item['nama_penyebab']
            . ' (' . score_persen($item['skor']) . '%)';
        foreach (($item['solusi'] ?? []) as $langkah) {
            $baris[] = '   - ' . $langkah['langkah'];
        }
    }

    $baris[] = '';
    $baris[] = 'Catatan: hasil ini adalah perkiraan awal, bukan diagnosis pasti.';
    $baris[] = 'Untuk kerusakan berisiko seperti baterai menggembung atau bau terbakar, hentikan pemakaian dan hubungi teknisi.';

    return implode("\n", $baris);
}

/** Normalisasi nomor HP Indonesia ke format 08xxxxxxxxxx. */
function normalize_phone(string $phone): ?string
{
    $digit = preg_replace('/\D+/', '', $phone) ?? '';
    if (str_starts_with($digit, '62')) {
        $digit = '0' . substr($digit, 2);
    } elseif (str_starts_with($digit, '8')) {
        $digit = '0' . $digit;
    }

    if (!preg_match('/^08[1-9][0-9]{7,10}$/', $digit)) {
        return null;
    }

    return $digit;
}

/** Tautan WhatsApp dari nomor yang sudah dinormalisasi. */
function phone_wa_url(string $phone): string
{
    $digit = preg_replace('/\D+/', '', $phone) ?? '';
    if (str_starts_with($digit, '0')) {
        $digit = '62' . substr($digit, 1);
    }
    return 'https://wa.me/' . $digit;
}

/** Validasi tautan lokasi Google Maps yang ditempel teknisi. */
function maps_url_valid(string $url): bool
{
    $url = trim($url);
    if ($url === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
        return false;
    }

    $host = strtolower((string) parse_url($url, PHP_URL_HOST));
    $path = (string) parse_url($url, PHP_URL_PATH);

    if ($host === 'maps.app.goo.gl') {
        return true;
    }
    if ($host === 'goo.gl') {
        return str_starts_with($path, '/maps');
    }
    if ($host === 'maps.google.com') {
        return true;
    }
    if ($host === 'google.com' || $host === 'www.google.com') {
        return str_starts_with($path, '/maps');
    }
    if (preg_match('/(^|\.)google\.[a-z.]+$/', $host) === 1) {
        return str_starts_with($path, '/maps');
    }

    return false;
}

/**
 * Tautan Google Maps untuk profil teknisi.
 * Pakai tautan yang diisi teknisi bila valid, jika tidak buat pencarian dari alamat.
 */
function google_maps_url(string $alamat, string $kota = '', ?string $linkMaps = null): ?string
{
    $linkMaps = trim((string) $linkMaps);
    if (maps_url_valid($linkMaps)) {
        return $linkMaps;
    }

    $query = trim($alamat);
    if ($kota !== '' && mb_stripos($query, $kota) === false) {
        $query .= ', ' . $kota;
    }
    if ($query === '') {
        return null;
    }

    return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($query);
}

/**
 * Simpan CV teknisi ke storage/cv dengan nama acak.
 *
 * @return array{path: ?string, nama: ?string, error: string}
 */
function simpan_cv(array $berkas): array
{
    $kodeError = (int) ($berkas['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($kodeError === UPLOAD_ERR_NO_FILE) {
        return ['path' => null, 'nama' => null, 'error' => 'CV wajib diunggah.'];
    }
    if ($kodeError === UPLOAD_ERR_INI_SIZE || $kodeError === UPLOAD_ERR_FORM_SIZE) {
        return ['path' => null, 'nama' => null, 'error' => 'Ukuran CV melebihi batas unggah server (maksimal 5 MB).'];
    }
    if ($kodeError !== UPLOAD_ERR_OK) {
        return ['path' => null, 'nama' => null, 'error' => 'CV gagal diunggah. Coba lagi.'];
    }

    if ((int) ($berkas['size'] ?? 0) > CV_MAX_BYTES) {
        return ['path' => null, 'nama' => null, 'error' => 'Ukuran CV maksimal 5 MB.'];
    }

    $tmp = (string) ($berkas['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['path' => null, 'nama' => null, 'error' => 'Berkas CV tidak valid.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp) ?: '';
    $awalan = file_get_contents($tmp, false, null, 0, 5);
    if ($mime !== 'application/pdf' || !is_string($awalan) || !str_starts_with($awalan, '%PDF-')) {
        return ['path' => null, 'nama' => null, 'error' => 'CV harus berupa berkas PDF.'];
    }

    if (!is_dir(CV_DIR) && !mkdir(CV_DIR, 0775, true) && !is_dir(CV_DIR)) {
        return ['path' => null, 'nama' => null, 'error' => 'Folder penyimpanan CV tidak dapat dibuat.'];
    }

    $namaAsli = trim((string) ($berkas['name'] ?? 'CV.pdf'));
    $namaAsli = preg_replace('/[^\pL\pN ._\-()]+/u', '', $namaAsli) ?? '';
    $namaAsli = trim(mb_substr($namaAsli, 0, 120));
    if ($namaAsli === '') {
        $namaAsli = 'CV.pdf';
    }
    if (!str_ends_with(strtolower($namaAsli), '.pdf')) {
        $namaAsli .= '.pdf';
    }

    $namaBerkas = 'cv-' . bin2hex(random_bytes(16)) . '.pdf';
    if (!move_uploaded_file($tmp, CV_DIR . '/' . $namaBerkas)) {
        return ['path' => null, 'nama' => null, 'error' => 'CV gagal disimpan. Coba lagi.'];
    }

    return ['path' => 'storage/cv/' . $namaBerkas, 'nama' => $namaAsli, 'error' => ''];
}

/** Hapus berkas CV lama bila berada di folder penyimpanan aplikasi. */
function hapus_cv(?string $path): void
{
    $path = str_replace('\\', '/', (string) $path);
    if (!str_starts_with($path, 'storage/cv/')) {
        return;
    }

    $berkas = APP_ROOT . '/' . $path;
    if (is_file($berkas)) {
        @unlink($berkas);
    }
}

/** Apakah berkas CV tersimpan dan masih ada di disk. */
function cv_file_exists(?string $path): bool
{
    $path = str_replace('\\', '/', (string) $path);
    return str_starts_with($path, 'storage/cv/') && is_file(APP_ROOT . '/' . $path);
}

/** Samarkan nama pengguna pada daftar diagnosis yang dilihat teknisi. */
function nama_samar(string $nama): string
{
    $nama = trim(preg_replace('/\s+/', ' ', $nama) ?? '');
    if ($nama === '') {
        return 'Pengguna';
    }

    $bagian = explode(' ', $nama);
    if (count($bagian) === 1) {
        return mb_strtoupper(mb_substr($nama, 0, 1)) . '.';
    }

    $akhir = end($bagian);
    return $bagian[0] . ' ' . mb_strtoupper(mb_substr($akhir, 0, 1)) . '.';
}

/** Inisial untuk avatar. */
function inisial(string $nama): string
{
    $nama = trim($nama);
    return $nama === '' ? '?' : mb_strtoupper(mb_substr($nama, 0, 1));
}

/** Label dan kelas badge untuk status pengajuan. */
function offer_status_meta(string $status): array
{
    return match ($status) {
        'diterima'  => ['label' => 'Diterima', 'class' => 'badge-green'],
        'selesai'   => ['label' => 'Selesai', 'class' => 'badge-green'],
        'ditolak'   => ['label' => 'Ditolak', 'class' => 'badge-danger'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'class' => 'badge-neutral'],
        default     => ['label' => 'Menunggu', 'class' => 'badge-warning'],
    };
}

/** Tampilkan bintang rating sebagai teks. */
function rating_bintang(float $rata): string
{
    $penuh = (int) round($rata);
    return str_repeat('&#9733;', max(0, min(5, $penuh))) . str_repeat('&#9734;', max(0, 5 - $penuh));
}
