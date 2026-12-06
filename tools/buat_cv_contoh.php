<?php

declare(strict_types=1);

/**
 * Membuat PDF CV contoh untuk akun teknisi demo.
 *
 * Jalankan dari root proyek:
 *   php tools/buat_cv_contoh.php
 *
 * Berkas ditulis ke storage/cv/ dan tidak dapat diakses langsung dari web.
 */

define('APP_ROOT', dirname(__DIR__));
define('CV_DIR', APP_ROOT . '/storage/cv');

/** Buat PDF satu halaman sederhana tanpa pustaka eksternal. */
function pdf_contoh(string $judul, array $baris): string
{
    $escape = static function (string $teks): string {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $teks);
    };

    $stream = "BT\n/F1 20 Tf\n72 748 Td\n(" . $escape($judul) . ") Tj\nET\n";
    $y = 710;
    foreach ($baris as $teks) {
        $stream .= "BT\n/F1 11 Tf\n72 {$y} Td\n(" . $escape($teks) . ") Tj\nET\n";
        $y -= 22;
    }

    $objects = [
        1 => '<< /Type /Catalog /Pages 2 0 R >>',
        2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>',
        4 => '<< /Length ' . strlen($stream) . " >>\nstream\n" . $stream . "endstream",
        5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
    ];

    $pdf = "%PDF-1.4\n";
    $offset = [];
    foreach ($objects as $nomor => $isi) {
        $offset[$nomor] = strlen($pdf);
        $pdf .= $nomor . " 0 obj\n" . $isi . "\nendobj\n";
    }

    $xref = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
    $pdf .= "0000000000 65535 f \n";
    for ($i = 1; $i <= count($objects); $i++) {
        $pdf .= str_pad((string) $offset[$i], 10, '0', STR_PAD_LEFT) . " 00000 n \n";
    }
    $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\n";
    $pdf .= "startxref\n" . $xref . "\n%%EOF\n";

    return $pdf;
}

$contoh = [
    'contoh-cv-rizky-pratama.pdf' => [
        'CV Demo - Rizky Pratama',
        'Rizky Computer - Kota Bandung',
        'Keahlian: layar dan tampilan, baterai, perbaikan engsel, cek daya.',
        'Pengalaman: 6 tahun servis laptop konsumen dan toko komputer.',
        'Kontak: teknisi.bandung@fixit.test',
        'Berkas ini hanya contoh untuk demonstrasi aplikasi FIXIT.',
    ],
    'contoh-cv-siti-aminah.pdf' => [
        'CV Demo - Siti Aminah',
        'Siti Laptop Care - Kota Surabaya',
        'Keahlian: performa laptop, upgrade SSD/RAM, instalasi sistem, pemulihan data.',
        'Pengalaman: 5 tahun menangani laptop pelajar dan perkantoran.',
        'Kontak: teknisi.surabaya@fixit.test',
        'Berkas ini hanya contoh untuk demonstrasi aplikasi FIXIT.',
    ],
    'contoh-cv-budi-santoso.pdf' => [
        'CV Demo - Budi Santoso',
        'Budi Tech Service - Kota Yogyakarta',
        'Keahlian: baterai, panas berlebih, konektor charger, jaringan Wi-Fi.',
        'Pengalaman: 7 tahun servis perangkat laptop dan jaringan rumah.',
        'Kontak: teknisi.yogyakarta@fixit.test',
        'Berkas ini hanya contoh untuk demonstrasi aplikasi FIXIT.',
    ],
    'contoh-cv-dewi-lestari.pdf' => [
        'CV Demo - Dewi Lestari',
        'Dewi Gadget Repair - Kota Medan',
        'Keahlian: layar, upgrade penyimpanan, pembersihan sistem, laptop lemot.',
        'Pengalaman: 4 tahun reparasi laptop dan gadget konsumen.',
        'Kontak: teknisi.medan@fixit.test',
        'Berkas ini hanya contoh untuk demonstrasi aplikasi FIXIT.',
    ],
];

if (!is_dir(CV_DIR) && !mkdir(CV_DIR, 0775, true) && !is_dir(CV_DIR)) {
    fwrite(STDERR, "Folder CV tidak dapat dibuat: " . CV_DIR . PHP_EOL);
    exit(1);
}

foreach ($contoh as $namaBerkas => $baris) {
    $judul = array_shift($baris);
    $isi = pdf_contoh((string) $judul, $baris);
    $tujuan = CV_DIR . '/' . $namaBerkas;
    if (file_put_contents($tujuan, $isi) === false) {
        fwrite(STDERR, "Gagal menulis " . $tujuan . PHP_EOL);
        exit(1);
    }
    echo "Dibuat: storage/cv/" . $namaBerkas . PHP_EOL;
}
