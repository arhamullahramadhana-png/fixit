# Pengujian Black-Box FIXIT

Dokumen ini mencatat skenario pengujian fungsional FIXIT beserta hasil aktualnya.

## Lingkungan Pengujian

| Komponen | Keterangan |
|---|---|
| Sistem operasi | Windows |
| Web server | PHP built-in server (`php -S`) dan XAMPP Apache |
| PHP | 8.5.12 |
| Database | MariaDB 10.11.16 (MySQL compatible) |
| Database name | `fixit` |
| Tanggal pengujian | 9 November 2026; fitur lupa kata sandi dan teknisi diuji 3 Desember 2026; CV, Maps, filter kota, dan dropdown wilayah diuji 4-5 Desember 2026; notifikasi, tombol kembali, rekomendasi per penyebab/tanpa login, dan teknisi contoh diuji 5-6 Desember 2026 |
| Metode | Permintaan HTTP langsung, pemeriksaan status/isi halaman, dan verifikasi data di database |

## Ringkasan Hasil

- Total skenario: **80**
- Lulus: **80**
- Gagal: **0**
- Pengujian logika basis pengetahuan: `php tools/seed_check.php` → **SEMUA PEMERIKSAAN LULUS**

## Tabel Pengujian

| No | Modul | Skenario | Hasil yang Diharapkan | Hasil Aktual | Status |
|---:|---|---|---|---|---|
| 1 | Beranda | Membuka `/` | Halaman beranda tampil, statistik dan kategori muncul | HTTP 200, konten beranda tampil | Lulus |
| 2 | Navigasi | Membuka menu Diagnosis, Chatbot, Artikel | Ketiga halaman dapat dibuka | HTTP 200 untuk semua halaman | Lulus |
| 3 | Diagnosis | Membuka halaman diagnosis | Daftar kategori dan gejala tampil | HTTP 200, 33 gejala dimuat | Lulus |
| 4 | Diagnosis | Memfilter gejala dengan pencarian | Hanya gejala yang cocok ditampilkan | Filter berjalan di sisi klien | Lulus |
| 5 | Diagnosis | Memilih kategori tertentu | Hanya kelompok kategori terpilih yang tampil | Tab kategori berfungsi | Lulus |
| 6 | Diagnosis | Mengirim diagnosis tanpa memilih gejala | Kembali ke halaman diagnosis dengan pesan galat | HTTP 302 ke `diagnosis.php` + flash error | Lulus |
| 7 | Diagnosis | Mengirim gejala: layar hitam + kipas berputar + monitor eksternal tidak tampil | Hasil teratas RAM longgar/bermasalah | Skor 0,700; hasil dan solusi tampil | Lulus |
| 8 | Hasil | Menampilkan tiga kemungkinan penyebab | Peringkat, skor, solusi, dan alasan aturan tampil | Ketiga bagian tampil | Lulus |
| 9 | Hasil | Menekan tombol cetak | Dialog cetak browser terbuka | `window.print()` terpanggil | Lulus |
| 10 | Hasil | Menekan tombol salin ringkasan | Ringkasan diagnosis tersalin ke clipboard | Tombol dan status salin tampil; fallback tersedia | Lulus |
| 11 | Umpan balik | Mengirim feedback sebagai pengunjung anonim | Feedback tersimpan dan status tampil | Data tersimpan dengan `user_id = NULL` | Lulus |
| 12 | Umpan balik | Mengubah feedback yang sudah dikirim | Nilai feedback diperbarui, tidak membuat duplikat | `ON DUPLICATE KEY UPDATE` berhasil | Lulus |
| 13 | Umpan balik | Mengirim feedback untuk diagnosis milik pengguna lain | Permintaan ditolak | Redirect dengan pesan galat; data tidak berubah | Lulus |
| 14 | Umpan balik | Mengirim feedback tanpa token CSRF | Permintaan ditolak | HTTP 419 | Lulus |
| 15 | Riwayat | Membuka riwayat tanpa login | Diarahkan ke halaman login | HTTP 302 ke `login.php` | Lulus |
| 16 | Riwayat | Login sebagai pengguna lalu membuka riwayat | Daftar diagnosis pengguna tampil | HTTP 200, riwayat tampil | Lulus |
| 17 | Riwayat | Membuka detail diagnosis | Gejala, penyebab, skor, dan solusi tampil | HTTP 200, detail lengkap | Lulus |
| 18 | Riwayat | Membuka detail diagnosis milik pengguna lain | Data tidak dapat diakses | Redirect dengan pesan galat | Lulus |
| 19 | Autentikasi | Login dengan akun admin | Masuk dan diarahkan ke halaman tujuan | HTTP 302, sesi admin aktif | Lulus |
| 20 | Autentikasi | Login dengan kata sandi salah | Tetap di halaman login dan muncul pesan galat | Pesan "Email atau kata sandi tidak cocok" tampil | Lulus |
| 21 | Autentikasi | Daftar akun baru dengan data valid | Akun dibuat dan pengguna langsung masuk | Redirect ke riwayat, sesi aktif | Lulus |
| 22 | Autentikasi | Logout | Sesi dihapus dan kembali ke beranda | HTTP 302 ke beranda | Lulus |
| 23 | Artikel | Membuka daftar artikel | Artikel tampil dan dapat difilter kategori | HTTP 200, 5 artikel tampil | Lulus |
| 24 | Artikel | Membuka detail artikel | Isi artikel dan gambar tampil | HTTP 200 | Lulus |
| 25 | Chatbot | Membuka halaman chatbot | Pesan sambutan muncul | HTTP 200, pesan awal tampil | Lulus |
| 26 | Chatbot | Mengirim "laptop menyala tapi layar hitam dan kipas berputar" | Gejala dikenali dan pertanyaan lanjutan muncul | 2 gejala dikenali, chatbot melanjutkan pertanyaan | Lulus |
| 27 | Chatbot | Mengirim pesan yang tidak dikenali (fallback AI nonaktif) | Fallback kategori tampil dan pesan dicatat | Pesan fallback tampil, log `dikenali = 0` | Lulus |
| 28 | Admin | Membuka seluruh menu admin | Dashboard, kategori, gejala, penyebab, aturan, solusi, artikel, log, umpan balik tampil | HTTP 200 untuk 9 halaman | Lulus |
| 29 | Admin | Menambah, mengubah, dan menghapus data | Data tersimpan/berubah/terhapus | CRUD berjalan, konfirmasi hapus tampil | Lulus |
| 30 | Admin | Membuka rekap umpan balik | Statistik dan tabel feedback tampil | HTTP 200, data feedback tampil | Lulus |
| 31 | API | `GET /api/symptoms.php` | JSON daftar gejala | `ok = true`, 33 gejala | Lulus |
| 32 | API | `POST /api/diagnose.php` dengan gejala valid | JSON hasil diagnosis | `ok = true`, hasil teratas tampil | Lulus |
| 33 | API | `POST /api/diagnose.php` tanpa gejala | HTTP 422 dan pesan galat | HTTP 422 | Lulus |
| 34 | API | `POST /api/chatbot.php` dengan pesan valid | JSON percakapan chatbot | `ok = true`, balasan bot tampil | Lulus |
| 35 | API | `POST /api/chatbot.php` dengan pesan kosong | HTTP 422 | HTTP 422 | Lulus |
| 36 | Autentikasi | Membuka halaman login | Tautan "Lupa kata sandi?" tampil | Tautan tampil di bawah kolom sandi | Lulus |
| 37 | Lupa sandi | Meminta reset untuk email terdaftar (mode demo lokal) | Link reset tampil dan token disimpan sebagai hash | Link demo tampil; token 64 karakter tersimpan sebagai SHA-256 | Lulus |
| 38 | Lupa sandi | Meminta reset untuk email tidak terdaftar | Pesan generik tampil tanpa link | Pesan generik tampil, tidak ada link | Lulus |
| 39 | Lupa sandi | Meminta reset dua kali dalam 60 detik | Token pertama dipertahankan, respons tetap generik | Hash token tidak berubah, pesan generik tampil | Lulus |
| 40 | Reset sandi | Membuka link reset yang valid | Form kata sandi baru tampil | Form tampil beserta email pengguna | Lulus |
| 41 | Reset sandi | Menyimpan kata sandi baru yang valid | Sandi berubah, token ditandai terpakai, redirect ke login | Redirect `login.php`, flash sukses, `used_at` terisi | Lulus |
| 42 | Reset sandi | Memakai ulang link yang sudah dipakai | Link ditolak | Halaman "Link tidak valid" tampil | Lulus |
| 43 | Reset sandi | Konfirmasi sandi tidak cocok atau sandi < 8 karakter | Permintaan ditolak | Pesan validasi tampil, sandi tidak berubah | Lulus |
| 44 | Reset sandi | Token kedaluwarsa atau format token salah | Link ditolak | Halaman "Link tidak valid" tampil | Lulus |
| 45 | Reset sandi | Mengirim form tanpa token CSRF | Permintaan ditolak | HTTP 419 | Lulus |
| 46 | Autentikasi | Login dengan sandi baru lalu dengan sandi lama | Sandi baru diterima, sandi lama ditolak | Login sandi baru berhasil; sandi lama gagal | Lulus |
| 47 | Teknisi | Mendaftar akun teknisi baru | Akun dibuat dan diarahkan melengkapi profil | Redirect `profil_teknisi.php?wajib=1`; akun tersimpan dengan role `teknisi` | Lulus |
| 48 | Teknisi | Mengirim profil teknisi tanpa CV atau tanpa kategori keahlian | Permintaan ditolak | Pesan "CV wajib diunggah" atau "Pilih minimal satu kategori keahlian" tampil | Lulus |
| 49 | Teknisi | Menyimpan profil lengkap dengan CV PDF | Profil tersimpan dengan status menunggu dan CV privat | Status `menunggu`; `cv_path` terisi; dashboard menampilkan notice verifikasi | Lulus |
| 50 | Admin | Menyetujui teknisi dari `admin/teknisi.php` | Status berubah menjadi terverifikasi dan teknisi tampil di direktori | Status `terverifikasi`, `diverifikasi_oleh` terisi, profil tampil di direktori | Lulus |
| 51 | Profil | Login pengguna lama tanpa nomor HP | Diarahkan melengkapi profil sebelum melanjutkan | Redirect `profil.php?lengkapi=1`; setelah disimpan kembali ke halaman tujuan | Lulus |
| 52 | Rekomendasi | Menyelesaikan diagnosis baru | Bagian teknisi yang cocok tampil | Maksimal 3 teknisi; badge "Sekota" muncul untuk teknisi di kota yang sama | Lulus |
| 53 | Pengajuan | Mengundang teknisi dari hasil diagnosis | Pengajuan tersimpan dan chat belum terbuka | Offer `menunggu`, halaman pesan menampilkan pengajuan terkirim | Lulus |
| 54 | Pengajuan | Teknisi mengajukan diri ke diagnosis terbuka | Pengajuan masuk ke dashboard teknisi | Offer `menunggu` dengan `initiated_by = teknisi` | Lulus |
| 55 | Pengajuan | Pengguna menerima satu pengajuan saat ada pengajuan lain | Hanya satu pengajuan diterima; pengajuan lain otomatis ditolak | Offer terpilih `diterima`, offer lain pada diagnosis yang sama `ditolak` | Lulus |
| 56 | Chat | Mengirim pesan lewat API dan polling | Pesan tersimpan dan muncul pada polling berikutnya | `ok = true`; pesan tampil di API dan halaman chat | Lulus |
| 57 | Chat | Mengakses percakapan sebagai bukan peserta / setelah selesai | Permintaan ditolak | HTTP 403 untuk bukan peserta; HTTP 409 untuk percakapan selesai | Lulus |
| 58 | Konsultasi | Menandai konsultasi selesai | Status selesai dan chat menjadi hanya-baca | Status `selesai`, form chat diganti notice hanya-baca, form rating tampil | Lulus |
| 59 | Rating | Memberi rating dan ulasan setelah konsultasi selesai | Rating tersimpan dan tampil di profil publik | Rating 5 bintang dan ulasan tampil pada profil teknisi | Lulus |
| 60 | Privasi | Melihat pengajuan sebelum diterima | Nama pengguna disamarkan dan nomor HP tidak tampil | Nama tampil sebagai "Pengguna C."; nomor HP tidak ada di halaman | Lulus |
| 61 | Teknisi | Mengunggah CV selain PDF atau lebih dari 5 MB | Berkas ditolak | Pesan "CV harus berupa berkas PDF" atau "Ukuran CV maksimal 5 MB" tampil | Lulus |
| 62 | Teknisi | Mengakses `unduh_cv.php` sebagai pengguna lain | Permintaan ditolak | HTTP 403; admin dan pemilik CV mendapat berkas PDF | Lulus |
| 63 | Direktori | Memfilter teknisi berdasarkan kota | Daftar hanya menampilkan teknisi di kota terpilih | Pilihan kota berasal dari data teknisi terverifikasi; hasil filter sesuai | Lulus |
| 64 | Direktori | Membuka tombol "Lihat lokasi di Google Maps" | Google Maps terbuka pada alamat toko/perusahaan | Tautan memakai `link_maps` bila diisi, atau pencarian dari alamat + kota | Lulus |
| 65 | Direktori | Menggunakan filter kategori dan kota | Pencarian nama/keterampilan tidak lagi tersedia | Hanya field kategori dan kota yang tampil pada panel filter | Lulus |
| 66 | Pendaftaran | Membuka halaman daftar pengguna dan teknisi | Kolom pencarian kota dengan saran lengkap tampil | Datalist berisi 514 kabupaten/kota dengan label 38 provinsi | Lulus |
| 67 | Pendaftaran | Mendaftar dengan kota di luar daftar resmi | Permintaan ditolak | Pesan "Pilih kabupaten/kota dari daftar" tampil; akun tidak dibuat | Lulus |
| 68 | Pendaftaran | Mendaftar dengan kabupaten/kota dari daftar | Akun dibuat dan kota tersimpan | Kota `Kota Bandung` tersimpan; redirect ke halaman riwayat | Lulus |
| 69 | Profil | Menyimpan profil dengan kota lama dan kota resmi | Kota lama tetap dapat disimpan; kota resmi dapat dipilih | Saran `Bandung` dengan label `Data lama` tampil; `Kota Bandung` tersimpan dan terpilih kembali | Lulus |
| 70 | Pencarian teknisi | Membuka `teknisi_cari.php` | Tidak ada kolom "Cari keluhan"; filter hanya kategori dan kota | HTTP 200; hanya dua field filter; dropdown kota berisi kota dari diagnosis terbuka | Lulus |
| 71 | Notifikasi | Ada undangan chat berstatus menunggu | Badge menu Pesan dan banner undangan tampil | Badge bertambah; banner "1 undangan chat baru" dan tautan ke `pesan.php#undangan-masuk` tampil | Lulus |
| 72 | Beranda | Membuka beranda pada lebar laptop 1024-1440 px | Navigasi, hero, judul section, dan grid kategori tidak meluap atau bertumpuk | Diverifikasi pada 1024, 1280, 1366, dan 1440 px; judul section vertikal dan rata kiri; grid kategori 2 kolom pada 1024 px dan 4 kolom pada 1366-1440 px; tidak ada overflow horizontal | Lulus |
| 73 | Chat | Mengirim pesan dengan teks panjang dan memicu galat | Area pesan bergulir; input dan pesan galat tidak bertumpuk | `.chat-input-row` memisahkan textarea dan tombol; area pesan memakai `min-height: 0`; galat tampil di baris sendiri | Lulus |
| 74 | Rating | Menyimpan rating setelah konsultasi selesai | Rating tersimpan dan pengguna diarahkan ke halaman pesan | Redirect ke `/pages/pesan.php`; rating tetap tersimpan saat gagal validasi | Lulus |
| 75 | Navigasi | Membuka halaman menu utama, halaman detail/submenu, dan CRUD admin | Tombol Kembali hanya tampil di halaman submenu; halaman menu utama tidak menampilkan tombol | Beranda, Diagnosis, Artikel, Teknisi, Riwayat, Pesan, dasbor, login/daftar tanpa tombol; detail artikel/teknisi, chat, hasil, detail riwayat, profil, pencarian/diagnosis teknisi, dan CRUD admin menampilkan tombol yang menyatu dengan baris breadcrumb atau topbar admin; referer internal dipakai bila valid, jika tidak fallback ke halaman induk | Lulus |
| 76 | Teknisi | Mengisi nama toko/perusahaan pada profil | Nama toko tersimpan dan tampil di UI teknisi | Kolom `nama_toko` tersimpan; tampil di direktori, profil publik, chat, dashboard, dan admin | Lulus |
| 77 | Rekomendasi | Diagnosis dengan penyebab yang memiliki langkah butuh teknisi | Setiap penyebab menampilkan rekomendasi teknisi sendiri | Kartu "Butuh teknisi untuk penyebab ini?" muncul pada tiap penyebab; maksimal 2 teknisi relevan | Lulus |
| 78 | Pendaftaran | Mengetik kota pada kolom pencarian | Saran kota muncul dan kota di luar daftar ditolak | Datalist berisi 514 kota dan 38 provinsi; validasi sisi klien dan server menolak kota tidak resmi; nilai lama tetap diterima saat edit profil | Lulus |
| 79 | Data contoh | Mengimpor database baru dan seed teknisi contoh | Empat teknisi contoh tampil dengan kota, keahlian, nama toko, dan CV | Import `fixit.sql` menghasilkan 5 teknisi terverifikasi; 4 CV demo ada; `seed_teknisi_contoh.sql` aman dijalankan berulang | Lulus |
| 80 | Rekomendasi | Menyelesaikan diagnosis tanpa login | Rekomendasi teknisi tetap tampil, tetapi undangan tidak dapat dikirim | Tiga kartu teknisi tampil; tombol Undang dan form undangan tidak ada; CTA Masuk/Daftar tampil; POST undangan tanpa login diarahkan ke `login.php` dan offer tidak dibuat | Lulus |

> Catatan: seluruh skenario di atas dijalankan berulang setelah perubahan terakhir.

## Pengujian Basis Pengetahuan

Perintah:

```bash
php tools/seed_check.php
```

Hasil aktual:

- 30 aturan, 33 gejala, 15 penyebab.
- Semua aturan memiliki gejala.
- Semua penyebab memiliki solusi.
- Tidak ada gejala yatim.
- Semua bobot berada pada rentang 0–1.
- Sembilan kasus diagnosis menghasilkan penyebab yang sesuai.
- Ekstraksi kata kunci chatbot berhasil pada dua kalimat uji.
- Status akhir: **SEMUA PEMERIKSAAN LULUS**.

## Catatan Pengujian Manual Tambahan

1. Tampilan responsif diuji pada lebar desktop dan mobile melalui browser.
2. Tombol salin ringkasan memakai Clipboard API dan fallback `document.execCommand('copy')`.
3. Cetak halaman hasil dan detail riwayat menggunakan dialog cetak bawaan browser.
4. Validasi sisi klien pada form diagnosis mencegah pengiriman tanpa gejala; validasi sisi server tetap tersedia.
