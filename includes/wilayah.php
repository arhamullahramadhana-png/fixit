<?php

declare(strict_types=1);

/** Data provinsi dan kabupaten/kota Indonesia. */
function kota_indonesia(): array
{
    static $data = null;

    if ($data === null) {
        $data = require __DIR__ . '/data/kota_indonesia.php';
    }

    return $data;
}

/**
 * Daftar datar kabupaten/kota: nama kota => nama provinsi.
 *
 * @return array<string, string>
 */
function kota_indonesia_flat(): array
{
    static $flat = null;

    if ($flat === null) {
        $flat = [];
        foreach (kota_indonesia() as $provinsi) {
            $namaProvinsi = (string) ($provinsi['nama'] ?? '');
            foreach ((array) ($provinsi['kota'] ?? []) as $kota) {
                $flat[(string) $kota] = $namaProvinsi;
            }
        }
    }

    return $flat;
}

/** Apakah nilai kota termasuk kabupaten/kota pada daftar resmi. */
function kota_indonesia_valid(string $kota): bool
{
    $kota = trim($kota);

    return $kota !== '' && isset(kota_indonesia_flat()[$kota]);
}

/**
 * Opsi <select> kabupaten/kota, dikelompokkan per provinsi.
 *
 * Nilai lama yang tidak ada di daftar resmi tetap ditampilkan sebagai opsi
 * "data lama" agar profil pengguna lama tidak rusak.
 */
function render_kota_options(string $selected = '', string $legacy = ''): string
{
    $selected = trim($selected);
    $legacy = trim($legacy);
    $flat = kota_indonesia_flat();
    $html = '<option value="">Pilih kabupaten/kota</option>';

    if ($legacy !== '' && !isset($flat[$legacy])) {
        $html .= '<option value="' . e($legacy) . '"'
            . ($selected === $legacy ? ' selected' : '') . '>'
            . e($legacy) . ' (data lama)</option>';
    }

    foreach (kota_indonesia() as $provinsi) {
        $items = (array) ($provinsi['kota'] ?? []);
        if ($items === []) {
            continue;
        }

        $html .= '<optgroup label="' . e((string) ($provinsi['nama'] ?? '')) . '">';
        foreach ($items as $kota) {
            $kota = (string) $kota;
            $html .= '<option value="' . e($kota) . '"'
                . ($selected === $kota ? ' selected' : '') . '>'
                . e($kota) . '</option>';
        }
        $html .= '</optgroup>';
    }

    return $html;
}

/**
 * Opsi <datalist> kabupaten/kota untuk pencarian instan tanpa library.
 *
 * Nilai lama tetap dimasukkan agar pengguna lama dapat menyimpan pilihannya.
 */
function render_kota_datalist(string $id, string $legacy = ''): string
{
    $legacy = trim($legacy);
    $flat = kota_indonesia_flat();
    $html = '<datalist id="' . e($id) . '">';

    if ($legacy !== '' && !isset($flat[$legacy])) {
        $html .= '<option value="' . e($legacy) . '" label="Data lama"></option>';
    }

    foreach ($flat as $kota => $provinsi) {
        $html .= '<option value="' . e((string) $kota) . '" label="' . e($provinsi) . '"></option>';
    }

    return $html . '</datalist>';
}
