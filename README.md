# FIXIT: Asisten Pemecahan Masalah Perangkat

> **Kenali gejalanya, temukan penyebabnya, mulai dari solusi awal.**

FIXIT adalah website yang membantu pengguna mengidentifikasi kemungkinan penyebab kerusakan laptop atau komputer berdasarkan gejala yang dialami. Sistem menggunakan diagnosis berbasis aturan (*rule-based*) dengan skor kepastian (*certainty factor*), dilengkapi chatbot konsultasi yang menanyakan gejala tambahan sebelum memberi kemungkinan penyebab dan solusi awal.

---

## Daftar Isi

1. [Latar Belakang](#latar-belakang)
2. [Tujuan](#tujuan)
3. [Fitur Utama](#fitur-utama)
4. [Ruang Lingkup](#ruang-lingkup)
5. [Teknologi](#teknologi)
6. [Struktur Folder](#struktur-folder)
7. [Kategori dan Contoh Gejala](#kategori-dan-contoh-gejala)
8. [Contoh Basis Aturan](#contoh-basis-aturan)
9. [Mesin Diagnosis](#mesin-diagnosis)
10. [Alur Chatbot](#alur-chatbot)
11. [Rancangan Database](#rancangan-database)
12. [Struktur Halaman](#struktur-halaman)
13. [Instalasi (XAMPP)](#instalasi-xampp)
14. [Pengujian dan Evaluasi](#pengujian-dan-evaluasi)
15. [Rencana Pengembangan](#rencana-pengembangan)
16. [Catatan Keselamatan](#catatan-keselamatan)

---

## Latar Belakang

Pengguna sering tidak mengetahui penyebab kerusakan pada laptop atau komputernya. Akibatnya, mereka bingung menentukan langkah pertama, salah menangani, atau langsung membawa perangkat ke servis padahal masalahnya bisa diperiksa lebih dulu. FIXIT hadir sebagai pendamping yang memandu pengguna dari gejala menuju kemungkinan penyebab dan solusi awal.

## Tujuan

- Membantu pengguna mengidentifikasi kemungkinan penyebab kerusakan berdasarkan gejala.
- Memberikan rekomendasi solusi awal yang aman dan bertahap.
- Menyediakan chatbot konsultasi agar proses diagnosis terasa seperti berbicara dengan teknisi.
- Menyediakan riwayat diagnosis dan artikel panduan perbaikan sebagai referensi.
- Menghubungkan pengguna dengan teknisi terverifikasi lewat pengajuan, chat, dan rating.
- Menyediakan pengelolaan basis pengetahuan (CRUD) bagi admin.

## Fitur Utama

### Pengguna
- **Pilihan kategori kerusakan**: layar, daya, performa, penyimpanan, jaringan/periferal.
- **Input gejala**: pilih gejala dari daftar atau tulis lewat chatbot.
- **Diagnosis rule-based**: peringkat kemungkinan penyebab dengan skor kepastian.
- **Rekomendasi solusi**: langkah bertahap, dengan penanda jika perlu teknisi.
- **Detail 3D langkah solusi**: viewer laptop interaktif yang menyorot komponen hardware maupun software terkait setiap langkah (baterai, RAM, kipas, layar, sistem operasi, jaringan, dan lainnya), lengkap dengan keterangan dan catatan keselamatan. Tersedia di halaman hasil diagnosis dan detail riwayat.
- **Riwayat diagnosis**: simpan dan lihat kembali hasil sebelumnya.
- **Lupa kata sandi**: minta tautan pengaturan ulang kata sandi lewat email, dengan token sekali pakai yang berlaku 60 menit.
- **Umpan balik diagnosis**: tandai hasil sebagai *tepat* atau *kurang tepat* beserta catatan, bahkan tanpa login.
- **Ringkasan diagnosis**: cetak atau salin ringkasan untuk dikirim ke teknisi.
- **Artikel panduan perbaikan**: panduan per kategori dengan gambar.
- **Chatbot konsultasi kerusakan**: menanyakan gejala tambahan secara bertahap, dengan fallback AI opsional untuk pesan yang tidak dikenali basis aturan.
- **Rekomendasi teknisi**: hasil diagnosis menampilkan teknisi terverifikasi berdasarkan kategori gejala, rating, dan kota; setiap penyebab yang butuh teknisi juga mendapat rekomendasi sendiri.
- **Undangan dan pengajuan**: pengguna dapat mengundang teknisi dari hasil diagnosis; teknisi juga dapat mengajukan diri ke diagnosis terbuka.
- **Notifikasi undangan**: badge menu Pesan dan banner menampilkan jumlah undangan chat yang masih menunggu.
- **Profil teknisi publik**: nama/alamat toko dengan tautan Google Maps, keahlian, pengalaman, dan ulasan pengguna.
- **Chat dalam aplikasi**: percakapan dibuka setelah pengajuan diterima, tanpa perlu bertukar nomor telepon lebih dulu.
- **Rating**: bintang 1-5 dan ulasan setelah konsultasi selesai, dapat diubah dalam 7 hari; setelah tersimpan pengguna kembali ke halaman Pesan.
- **Privasi**: nama pengguna disamarkan dan nomor HP disembunyikan sampai pengajuan diterima.
- **Pilihan wilayah**: formulir pendaftaran dan profil memakai pencarian instan dengan saran 514 kabupaten/kota dari 38 provinsi beserta nama provinsinya.
- **Navigasi**: tombol Kembali tersedia di halaman publik, pengguna, teknisi, dan admin.

### Teknisi
- Pendaftaran akun teknisi terpisah dengan verifikasi admin.
- Profil berisi nama dan alamat toko/perusahaan, link Google Maps opsional, keterampilan, kategori keahlian, dan CV PDF wajib.
- CV disimpan privat dan hanya dapat dibuka teknisi pemilik serta admin.
- Dashboard pengajuan masuk, undangan terkirim, konsultasi aktif, dan riwayat.
- Daftar diagnosis terbuka dari pengguna terdaftar dalam 30 hari terakhir.
- Chat dengan pengguna dan nomor kontak yang terbuka setelah pengajuan diterima.

### Admin
- CRUD kategori, gejala, penyebab, aturan, solusi, dan artikel.
- Peninjauan log chatbot (pesan yang tidak dikenali) untuk memperkaya basis pengetahuan.
- Rekap umpan balik pengguna dan daftar penyebab yang paling sering dinilai kurang tepat.
- Verifikasi, penolakan, dan pencabutan status teknisi.
- Statistik: penyebab paling sering terdiagnosis, gejala yang paling sering dipilih, jumlah teknisi, dan konsultasi.

## Ruang Lingkup

Agar proyek terkendali, tahap awal dibatasi pada:
- Jenis perangkat: **laptop** (PC desktop menjadi pengembangan lanjutan).
- Sekitar **4-5 kategori** dan **25-40 gejala**.
- Diagnosis bersifat **perkiraan awal**, bukan pengganti pemeriksaan teknisi.

## Teknologi

| Komponen | Teknologi |
|---|---|
| Backend | PHP |
| Database | MySQL |
| Frontend | HTML, CSS, JavaScript |
| Server lokal | XAMPP (Apache + MySQL) |
| Metode diagnosis | Rule-based dengan *certainty factor* |
| Detail 3D | Three.js r187 (di-vendor lokal, tanpa CDN) |
| Chatbot | Pencocokan kata kunci dan sinonim terhadap tabel gejala |
| Fallback AI (opsional) | Google Gemini REST API (`generateContent`) via cURL |

## Struktur Folder

```
fixit/
├── index.php
├── config/
│   └── database.php
├── includes/
│   ├── header.php
│   ├── footer.php
│   ├── functions.php
│   ├── auth.php
│   ├── bootstrap.php
│   ├── feedback_form.php   # formulir umpan balik diagnosis
│   ├── solusi_3d.php       # partial viewer 3D langkah solusi
│   ├── wilayah.php         # helper pencarian kabupaten/kota
│   ├── data/
│   │   └── kota_indonesia.php
│   └── classes/
│       ├── Repository.php
│       ├── DiagnosisEngine.php
│       ├── AiFallback.php
│       └── Chatbot.php
├── pages/
│   ├── diagnosis.php
│   ├── hasil.php
│   ├── feedback.php
│   ├── chat.php
│   ├── riwayat.php
│   ├── artikel.php
│   ├── artikel_detail.php
│   ├── login.php
│   ├── daftar.php
│   ├── daftar_teknisi.php
│   ├── profil_teknisi.php
│   ├── teknisi.php
│   ├── teknisi_detail.php
│   └── unduh_cv.php
├── api/
│   ├── chatbot.php
│   ├── diagnose.php
│   └── symptoms.php
├── admin/
│   ├── index.php
│   ├── kategori.php
│   ├── gejala.php
│   ├── penyebab.php
│   ├── aturan.php
│   ├── solusi.php
│   ├── artikel.php
│   ├── log_chat.php
│   └── umpan_balik.php
├── assets/
│   ├── css/
│   ├── js/
│   └── img/
├── database/
│   ├── fixit.sql
│   ├── migrasi_umpan_balik.sql
│   ├── migrasi_ai_fallback.sql
│   ├── migrasi_teknisi.sql
│   ├── migrasi_nama_toko.sql
│   ├── migrasi_solusi_3d.sql
│   ├── migrasi_solusi_3d_v2.sql
│   └── seed_teknisi_contoh.sql
├── storage/
│   └── cv/                # CV teknisi (privat, tidak diakses langsung)
├── docs/
│   ├── laporan-proyek.md
│   ├── pengujian-blackbox.md
│   ├── instrumen-evaluasi.md
│   └── panduan-pengguna.md
├── tools/
│   ├── seed_check.php
│   └── buat_cv_contoh.php
└── README.md
```

> Struktur ini bersifat rancangan awal dan dapat disesuaikan selama pengembangan.

## Kategori dan Contoh Gejala

| Kategori | Contoh gejala |
|---|---|
| Layar/tampilan | layar hitam, layar bergaris, redup, berkedip, tidak ada gambar di monitor eksternal |
| Daya/baterai | tidak mau menyala, mati sendiri, baterai cepat habis, charger tidak mengisi |
| Performa | lambat, hang, panas berlebih, kipas berisik, restart sendiri |
| Penyimpanan | bunyi klik pada HDD, file hilang, bootloop, "no bootable device" |
| Jaringan/periferal | Wi-Fi tidak terdeteksi, keyboard/touchpad mati, USB tidak terbaca |

## Contoh Basis Aturan

| Kode | Aturan (IF gejala) | Kemungkinan penyebab | Bobot |
|---|---|---|---|
| R01 | menyala + layar hitam + kipas berputar + monitor eksternal tampil | Kerusakan panel atau kabel fleksibel layar | 0,8 |
| R02 | menyala + layar hitam + kipas berputar + monitor eksternal tidak tampil | RAM longgar atau bermasalah | 0,7 |
| R03 | menyala + layar hitam + bunyi beep berulang | RAM atau VGA bermasalah | 0,8 |
| R04 | menyala + layar hitam + lampu indikator mati | Masalah daya atau mainboard | 0,6 |

Setiap penyebab memiliki solusi bertahap. Contoh untuk **RAM longgar atau bermasalah**:
1. Matikan laptop dan lepas charger.
2. Cabut dan pasang ulang modul RAM, bersihkan kontak.
3. Coba satu modul secara bergantian.
4. Jika tetap gagal, bawa ke teknisi.

## Viewer 3D Solusi

Halaman hasil diagnosis dan detail riwayat menampilkan langkah solusi dalam viewer 3D interaktif. Setiap langkah terhubung ke satu komponen:

- **Hardware luar** (`layar`, `keyboard`, `port`, `daya`): tutup tetap terbuka dan kamera menyorot bagian luar perangkat.
- **Hardware dalam** (`baterai`, `ram`, `penyimpanan`, `kipas`, `motherboard`): tutup ditutup, penutup bawah dilepas, dan kamera melihat bagian dalam dari bawah. Komponen terpilih terangkat dengan label.
- **Software** (`sistem`, `driver`, `aplikasi`, `keamanan`, `jaringan`, `berkas`): kartu hologram melayang di sekitar laptop dan layar menampilkan ilustrasi kategori terkait.
- **Perangkat utuh** (`umum`): laptop utuh tanpa pembongkaran.

Langkah yang perlu teknisi diberi sorotan amber. Viewer memakai Three.js yang di-vendor lokal (tanpa CDN), membatasi maksimal tiga instance per halaman, menginisialisasi saat terlihat, menjeda render di luar layar, dan menyediakan fallback teks bila WebGL tidak tersedia. Detail riwayat memakai viewer yang sama; daftar riwayat tetap ringan tanpa memuat Three.js.

## Mesin Diagnosis

1. Kumpulkan gejala yang dipilih pengguna (atau dikenali dari chatbot).
2. Untuk tiap aturan, hitung **kecocokan** = gejala terpenuhi ÷ gejala yang dibutuhkan aturan.
3. **Skor aturan** = kecocokan × bobot aturan.
4. Jika beberapa aturan mengarah ke penyebab yang sama, gabungkan dengan rumus certainty factor:

   ```
   CF_gabungan = CF1 + CF2 × (1 − CF1)
   ```

5. Urutkan penyebab dari skor tertinggi, tampilkan **3 teratas** beserta solusi bertahap.
6. Simpan hasil ke `diagnoses` dan `diagnosis_details` jika pengguna login.

## Alur Chatbot

**Contoh percakapan**

> **Pengguna:** Laptop saya menyala tetapi layarnya hitam.
> **Bot:** Saya catat: menyala, layar hitam. Apakah kipas atau lampu indikator menyala?
> **Pengguna:** Kipas berputar, lampu menyala.
> **Bot:** Apakah ada suara beep saat dinyalakan? Dan jika disambungkan ke monitor atau TV lewat HDMI, apakah gambar muncul?
> **Pengguna:** Tidak ada beep, di monitor tidak muncul.
> **Bot:** Kemungkinan penyebab: (1) RAM longgar atau bermasalah (skor 0,70), (2) VGA/mainboard (0,45). Solusi awal: cabut dan pasang ulang RAM, lalu coba satu modul saja. Jika tetap gagal, sebaiknya bawa ke teknisi.

**Langkah teknis**

1. **Ekstraksi gejala**: normalisasi pesan (huruf kecil, hapus tanda baca), lalu cocokkan kata kunci dan sinonim ke tabel `symptoms` (misalnya "blank", "hitam", "gelap" dipetakan ke gejala *layar hitam*).
2. **Pemilihan pertanyaan lanjutan**: pilih gejala yang paling membedakan antarpenyebab kandidat.
3. **Kriteria berhenti**: skor teratas melewati ambang batas atau jumlah pertanyaan mencapai batas (misalnya 5).
4. **Hasil**: tampilkan penyebab teratas dan solusi awal.
5. **Fallback**: jika input tidak dikenali, chatbot mencoba menjawab lewat AI (bila `GEMINI_API_KEY` diatur). Jawaban AI hanya ditambahkan ke percakapan dan tidak mengubah gejala atau hasil diagnosis. Bila AI nonaktif/gagal, tampilkan pesan fallback lama. Semua kasus dicatat ke `chat_logs` dengan `dikenali = 0` dan penanda `sumber` (`aturan` atau `ai`) untuk ditinjau admin.

## Alur Konsultasi Teknisi

1. **Pendaftaran**: calon teknisi membuat akun di `daftar_teknisi`, lalu mengisi alamat toko/perusahaan, link Google Maps (opsional), keterampilan, kategori keahlian, dan mengunggah CV PDF.
2. **Verifikasi**: admin meninjau profil dan CV di `admin/teknisi.php` dan menyetujui atau menolak dengan catatan.
3. **Rekomendasi**: setelah pengguna menyelesaikan diagnosis, sistem menampilkan maksimal tiga teknisi terverifikasi. Urutannya: kecocokan kategori gejala, rating, lalu kesamaan kota.
4. **Pengajuan**: pengguna dapat mengundang teknisi, atau teknisi mengajukan diri dari daftar diagnosis terbuka. Pengguna hanya dapat menerima satu pengajuan per diagnosis; pengajuan lain otomatis ditolak.
5. **Chat**: setelah diterima, percakapan dibuka di `percakapan.php`. Nama lengkap dan nomor HP pengguna baru terlihat oleh teknisi pada tahap ini. Chat memakai polling AJAX sekitar 4 detik dan tetap memiliki fallback formulir biasa.
6. **Selesai dan rating**: pengguna menandai konsultasi selesai, lalu memberi rating 1-5 dan ulasan. Rating dapat diubah dalam 7 hari dan tampil di profil publik teknisi.

## Rancangan Database

| Tabel | Isi utama |
|---|---|
| `users` | id, nama, email, password_hash, no_hp, kota, role (`user`/`admin`/`teknisi`) |
| `categories` | id, nama_kategori |
| `symptoms` | id, category_id, kode, pertanyaan/gejala, kata_kunci |
| `causes` | id, kode, nama_penyebab, deskripsi, tingkat_risiko |
| `rules` | id, cause_id, bobot (certainty factor) |
| `rule_symptoms` | rule_id, symptom_id |
| `solutions` | id, cause_id, langkah, urutan, butuh_teknisi (0/1) |
| `diagnoses` | id, user_id, waktu, hasil_teratas |
| `diagnosis_details` | diagnosis_id, symptom_id, jawaban |
| `diagnosis_results` | diagnosis_id, cause_id, skor, urutan |
| `diagnosis_feedback` | diagnosis_id, user_id, penilaian, catatan, waktu |
| `password_resets` | user_id, token_hash, expires_at, used_at, created_at, requested_ip |
| `technician_profiles` | user_id, nama_toko, alamat toko/perusahaan, link_maps, cv_path, cv_nama, keterampilan, status verifikasi, catatan admin |
| `technician_skills` | technician_user_id, category_id |
| `technician_offers` | diagnosis_id, user_id, teknisi_id, initiated_by, pesan, status, waktu respons/selesai |
| `messages` | offer_id, sender_id, isi, dibaca_pada, dibuat_pada |
| `technician_ratings` | offer_id, teknisi_id, user_id, bintang (1-5), ulasan |
| `articles` | id, category_id, judul, isi, gambar |
| `chat_logs` | id, user_id, pesan, balasan, dikenali (0/1), sumber (`aturan`/`ai`), waktu |

## Struktur Halaman

| Halaman | Fungsi |
|---|---|
| `index` | Beranda dan pengantar |
| `diagnosis` | Pilih kategori, lalu centang gejala |
| `chat` | Konsultasi dengan chatbot |
| `hasil` | Peringkat penyebab, solusi bertahap, dan umpan balik |
| `riwayat` | Daftar diagnosis sebelumnya dan detail umpan balik |
| `artikel` | Daftar dan detail panduan perbaikan |
| `login` / `daftar` / `daftar_teknisi` | Autentikasi pengguna dan pendaftaran teknisi |
| `profil` / `profil_teknisi` | Data akun, nomor HP, kota, serta profil keahlian teknisi, alamat toko, link Maps, dan CV |
| `teknisi` / `teknisi_detail` | Direktori teknisi terverifikasi dan profil publik |
| `teknisi_dashboard` / `teknisi_cari` / `teknisi_diagnosis` | Dashboard, daftar diagnosis terbuka, dan detail pengajuan teknisi |
| `pesan` / `percakapan` | Pengajuan, daftar chat, chat, dan rating |
| `lupa_sandi` / `reset_sandi` | Permintaan tautan reset dan pembuatan kata sandi baru |
| `admin/` | Pengelolaan basis pengetahuan, log chatbot, umpan balik, dan verifikasi teknisi |

## Instalasi (XAMPP)

1. Instal [XAMPP](https://www.apachefriends.org/) dan jalankan **Apache** serta **MySQL**.
2. Salin folder `fixit` ke direktori `htdocs`.
3. Buka `http://localhost/phpmyadmin`, buat database `fixit`, lalu impor `database/fixit.sql`.
   Untuk database yang sudah berisi data lama, impor `database/migrasi_teknisi.sql` (aplikasi juga menambahkan tabel/kolom baru secara otomatis saat pertama dijalankan).
4. Sesuaikan koneksi database di `config/database.php`:
   ```php
   $host = "localhost";
   $user = "root";
   $pass = "";
   $db   = "fixit";
   ```
5. Akses website di `http://localhost/fixit`.

### Fallback AI (opsional)

Chatbot tetap berjalan tanpa AI. Untuk mengaktifkan fallback Gemini:

1. Buat API key di [Google AI Studio](https://aistudio.google.com/).
2. Set environment variable sebelum menjalankan Apache/PHP:
   - `GEMINI_API_KEY` — wajib, kunci API Gemini.
   - `GEMINI_MODEL` — opsional, default `gemini-3.5-flash-lite` (cepat dan mendukung `thinkingLevel: low`).
3. Muat ulang halaman chatbot. Bila key kosong, timeout, atau kuota habis, chatbot otomatis memakai fallback lama.

Di XAMPP Windows, environment variable dapat diatur lewat System Properties atau konfigurasi Apache. Contoh pada `httpd.conf` atau virtual host:

```apache
SetEnv GEMINI_API_KEY "kunci-anda"
```

Restart Apache setelah mengubah konfigurasi. Jangan menulis API key langsung di kode atau meng-commit-nya ke git.

Fallback memakai cURL bila tersedia; jika tidak, memakai HTTPS stream selama `allow_url_fopen=On`. Pada XAMPP Windows, cURL Apache bisa gagal dimuat karena `brotlidec.dll` tidak ditemukan. Tambahkan baris berikut di `conf/extra/httpd-xampp.conf` sebelum `LoadModule php_module`, lalu restart Apache:

```apache
LoadFile "C:/xampp/php/brotlicommon.dll"
LoadFile "C:/xampp/php/brotlidec.dll"
```

Bila muncul error SSL, arahkan `curl.cainfo`/`openssl.cafile` ke berkas sertifikat CA.

Pesan yang tidak dikenali akan dikirim ke Google Gemini untuk dijawab. Jangan mengetik data pribadi atau rahasia ke chatbot.

### Email reset kata sandi (Brevo)

Fitur **Lupa kata sandi** mengirim tautan reset lewat API [Brevo](https://www.brevo.com/). Tanpa konfigurasi email, fitur tetap bisa diuji di `localhost`: tautan reset akan ditampilkan langsung di halaman. Di server lain (misalnya Railway), tautan tidak pernah ditampilkan dan email hanya terkirim bila konfigurasi diisi.

1. Buat akun Brevo, verifikasi alamat pengirim, lalu buat API key di menu **SMTP & API → API Keys**.
2. Set environment variable:
   - `BREVO_API_KEY` — wajib untuk mengirim email.
   - `MAIL_FROM` — alamat email pengirim yang sudah diverifikasi di Brevo.
   - `MAIL_FROM_NAME` — opsional, default `FIXIT`.
   - `APP_URL` — opsional tetapi disarankan saat deploy, misalnya `https://fixit.example.com`. Dipakai untuk membentuk tautan absolut di email.
3. Contoh konfigurasi Apache:

```apache
SetEnv BREVO_API_KEY "kunci-anda"
SetEnv MAIL_FROM "no-reply@example.com"
SetEnv MAIL_FROM_NAME "FIXIT"
SetEnv APP_URL "http://localhost/fixit"
```

Restart Apache setelah mengubah konfigurasi. Jangan menulis API key di kode atau meng-commit-nya ke git. Pengiriman memakai cURL, dengan fallback HTTPS stream seperti pada fallback AI.

### Akun contoh

| Peran | Email | Kata sandi | Toko |
|---|---|---|---|
| Admin | `admin@fixit.test` | `admin123` | - |
| Pengguna | `user@fixit.test` | `user123` | - |
| Teknisi | `teknisi@fixit.test` | `teknisi123` | FIXIT Computer Service |
| Teknisi | `teknisi.bandung@fixit.test` | `teknisi123` | Rizky Computer |
| Teknisi | `teknisi.surabaya@fixit.test` | `teknisi123` | Siti Laptop Care |
| Teknisi | `teknisi.yogyakarta@fixit.test` | `teknisi123` | Budi Tech Service |
| Teknisi | `teknisi.medan@fixit.test` | `teknisi123` | Dewi Gadget Repair |

> Ganti kata sandi akun contoh sebelum memakai aplikasi di luar lingkungan latihan.
>
> Profil `teknisi@fixit.test` belum memiliki CV pada data awal. Empat teknisi contoh lainnya sudah memakai CV demo di `storage/cv/contoh-*.pdf`. Jika berkas demo hilang, buat ulang dengan `php tools/buat_cv_contoh.php`.

### Memperbarui database lama

Bila database `fixit` sudah pernah diimpor sebelum fitur umpan balik ditambahkan, jalankan migrasi berikut sekali:

```bash
mysql -u root fixit < database/migrasi_umpan_balik.sql
```

Atau impor `database/migrasi_umpan_balik.sql` melalui phpMyAdmin. Mengimpor ulang `database/fixit.sql` juga bisa, tetapi akan menghapus seluruh data yang sudah ada.

Jika database dibuat sebelum fitur fallback AI ditambahkan, jalankan juga:

```bash
mysql -u root fixit < database/migrasi_ai_fallback.sql
```

Jika database dibuat sebelum fitur lupa kata sandi ditambahkan, jalankan:

```bash
mysql -u root fixit < database/migrasi_lupa_sandi.sql
```

Jika database dibuat sebelum fitur teknisi ditambahkan, jalankan:

```bash
mysql -u root fixit < database/migrasi_teknisi.sql
```

Jika database sudah memakai fitur teknisi tetapi belum memiliki kolom nama toko, jalankan:

```bash
mysql -u root fixit < database/migrasi_nama_toko.sql
```

Jika database dibuat sebelum fitur detail 3D ditambahkan, jalankan migrasi kolom komponen lalu migrasi tag software:

```bash
mysql -u root fixit < database/migrasi_solusi_3d.sql
mysql -u root fixit < database/migrasi_solusi_3d_v2.sql
```

Migrasi pertama menambahkan kolom `komponen`; migrasi kedua hanya mengubah baris yang masih memakai tag default lama, sehingga perubahan manual admin tetap dipertahankan. Aplikasi juga menjalankan penyesuaian ini secara otomatis saat pertama kali dijalankan.

Untuk menambahkan empat teknisi contoh ke database yang sudah berisi data, jalankan seed idempoten:

```bash
mysql -u root fixit < database/seed_teknisi_contoh.sql
php tools/buat_cv_contoh.php
```

Seed tidak menghapus data pengguna dan aman dijalankan berulang. Tabel `password_resets` dan seluruh tabel fitur teknisi juga dibuat otomatis saat aplikasi pertama kali dijalankan, sehingga langkah migrasi manual di atas bersifat opsional.

## Dokumentasi

- [Laporan proyek](docs/laporan-proyek.md) — draf laporan akhir; lengkapi identitas dan daftar pustaka.
- [Pengujian black-box](docs/pengujian-blackbox.md) — 79 skenario pengujian dan hasilnya.
- [Instrumen evaluasi](docs/instrumen-evaluasi.md) — validasi ahli, akurasi diagnosis, dan kuesioner SUS.
- [Panduan pengguna](docs/panduan-pengguna.md) — cara memakai aplikasi dan panel admin.

## Pengujian dan Evaluasi

- **Akurasi diagnosis**: uji 30-50 kasus yang disusun bersama teknisi atau dosen, lalu bandingkan hasil sistem dengan penilaian pakar.
- **Black-box testing** untuk seluruh fitur, termasuk pengiriman umpan balik sebagai pengguna anonim dan pengguna yang login.
- **Kegunaan**: kuesioner *System Usability Scale* (SUS) pada 15-20 responden.
- **Validasi pakar**: teknisi servis memeriksa basis aturan, bobot, dan solusi.

## Rencana Pengembangan

- [x] Penyusunan basis pengetahuan (gejala, penyebab, aturan, solusi) bersama pakar
- [x] Database dan CRUD admin
- [x] Mesin diagnosis (rule + certainty factor)
- [x] Halaman diagnosis berbasis pilihan gejala
- [x] Chatbot konsultasi
- [x] Riwayat diagnosis dan artikel panduan
- [x] Login, polesan tampilan, dan pengujian
- [x] Pendaftaran, verifikasi, profil, chat, dan rating teknisi
- [x] Draf laporan proyek
- [ ] (Opsional) Dukungan PC desktop — di luar ruang lingkup tahap ini
- [x] (Opsional) Tombol "diagnosis ini benar/salah" untuk menyempurnakan bobot aturan
- [x] (Opsional) Ringkasan diagnosis yang bisa dicetak atau disalin untuk teknisi
- [x] (Opsional) Detail 3D interaktif pada setiap langkah solusi

## Catatan Keselamatan

- Hasil FIXIT adalah **perkiraan awal**, bukan diagnosis pasti.
- Solusi berisiko (membuka casing, baterai menggembung, bau terbakar, percikan listrik) harus disertai peringatan agar pengguna berhenti dan menghubungi teknisi.
- Seluruh isi basis aturan dan solusi sebaiknya divalidasi oleh teknisi atau dosen sebelum dipublikasikan.
- Pesan chatbot yang tidak dikenali dapat dikirim ke layanan AI Gemini untuk dijawab; hindari menulis data pribadi atau rahasia.
