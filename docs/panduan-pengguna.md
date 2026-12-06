# Panduan Penggunaan FIXIT

## 1. Menjalankan Aplikasi

1. Jalankan **Apache** dan **MySQL** dari XAMPP.
2. Pastikan database `fixit` sudah diimpor dari `database/fixit.sql`.
3. Buka `http://localhost/fixit` di browser.
4. (Opsional) Atur environment variable `GEMINI_API_KEY` untuk mengaktifkan fallback AI chatbot. Detailnya ada di README.

Jika aplikasi dipasang di folder lain, sesuaikan URL dan konfigurasi di `config/database.php`.

## 2. Halaman Pengguna

### 2.1 Beranda

Beranda menampilkan penjelasan singkat, statistik basis pengetahuan, daftar kategori, dan artikel terbaru.

### 2.2 Diagnosis Berbasis Gejala

1. Buka menu **Diagnosis**.
2. Pilih kategori atau gunakan kolom pencarian.
3. Centang gejala yang benar-benar dialami.
4. Klik **Lihat kemungkinan penyebab**.

Hasil menampilkan maksimal tiga penyebab, skor kepastian, solusi bertahap, dan alasan aturan. Gunakan tombol:

- **Cetak hasil** untuk mencetak.
- **Salin ringkasan** untuk menyalin ringkasan ke clipboard.
- **Ubah gejala** untuk kembali mengedit pilihan.

### 2.3 Chatbot

1. Buka menu **Chatbot**.
2. Tulis gejala dengan bahasa sehari-hari, misalnya:
   - "laptop menyala tapi layar hitam"
   - "kipas berisik dan laptop panas"
3. Jawab pertanyaan lanjutan dengan **Ya**, **Tidak**, atau **Tidak tahu**.
4. Setelah cukup, chatbot menampilkan kemungkinan penyebab dan solusi awal.

Jika pesan tidak dikenali, chatbot dapat menjawab lewat asisten AI Gemini (bila admin mengaktifkannya). Jawaban AI adalah perkiraan awal dan tidak mengubah gejala yang tercatat. Anda tetap bisa memilih kategori yang muncul atau menggunakan halaman diagnosis.

### 2.4 Riwayat Diagnosis

Riwayat hanya tersedia setelah login. Setiap hasil diagnosis yang dibuat saat login akan tersimpan otomatis.

1. Masuk melalui menu **Masuk**.
2. Buka menu **Riwayat**.
3. Klik salah satu riwayat untuk melihat detail.
4. Di halaman detail, Anda dapat mengubah umpan balik.

### 2.5 Umpan Balik Diagnosis

Pada halaman hasil atau detail riwayat:

1. Pilih **Tepat** atau **Kurang tepat**.
2. Tambahkan catatan bila perlu.
3. Klik tombol penilaian untuk mengirim.

Umpan balik boleh dikirim tanpa login. Feedback digunakan admin untuk mengevaluasi bobot aturan, bukan untuk mengubah hasil secara otomatis.

### 2.6 Artikel

Menu **Artikel** berisi panduan perbaikan per kategori. Klik artikel untuk membaca isi lengkap.

### 2.7 Teknisi dan Konsultasi

1. Setelah diagnosis selesai, bagian **Teknisi yang cocok** menampilkan teknisi terverifikasi. Setiap penyebab yang memiliki langkah **butuh teknisi** juga menampilkan rekomendasi teknisi khusus untuk penyebab tersebut.
2. Klik **Undang** pada kartu teknisi, tulis pesan singkat, lalu kirim.
3. Buka menu **Pesan** untuk melihat pengajuan masuk dan percakapan. Jumlah undangan chat yang masih menunggu tampil pada badge menu **Pesan** dan banner notifikasi.
4. Setelah pengajuan diterima, chat terbuka. Nama lengkap dan nomor HP baru terlihat pada tahap ini.
5. Setelah masalah selesai, klik **Tandai selesai** di halaman chat.
6. Beri rating 1-5 dan ulasan. Setelah rating berhasil disimpan, Anda diarahkan kembali ke halaman **Pesan**. Rating dapat diubah dalam 7 hari.

Teknisi juga dapat mengajukan diri. Daftar diagnosis terbuka tersedia di dashboard teknisi dan hanya mencakup diagnosis pengguna terdaftar dari 30 hari terakhir yang belum ditangani teknisi lain. Filter kota pada halaman ini berisi kota yang benar-benar memiliki diagnosis terbuka.

Untuk mendaftar sebagai teknisi, buka **Daftar sebagai teknisi**, buat akun, lalu lengkapi **nama toko/perusahaan**, alamat toko, link Google Maps (opsional), keterampilan, kategori keahlian, dan unggah **CV berformat PDF (maksimal 5 MB)**. Nama toko tampil di direktori, profil publik, chat, dashboard, dan panel admin; jika dikosongkan, nama pribadi teknisi yang dipakai. CV hanya dapat dibuka oleh teknisi pemilik dan admin. Profil baru tampil di direktori setelah diverifikasi admin. Halaman **Teknisi** menyediakan filter kategori dan kota; tombol **Lihat lokasi di Google Maps** membuka alamat toko di aplikasi peta.

### 2.8 Akun dan Profil

Saat mendaftar dan mengubah profil, ketik nama kabupaten/kota pada kolom pencarian. Saran muncul dari daftar **514 kabupaten/kota di 38 provinsi** beserta nama provinsinya. Pilih salah satu saran agar validasi berhasil. Nilai kota lama yang tidak ada di daftar resmi tetap disimpan sebagai **(data lama)** supaya profil pengguna lama masih dapat diperbarui.

## 3. Panel Admin

Masuk dengan akun admin, lalu buka menu **Admin**.

### 3.1 Ringkasan

Menampilkan jumlah gejala, penyebab, aturan, diagnosis, umpan balik, penyebab yang sering dinilai kurang tepat, dan log chatbot terbaru.

### 3.2 Kategori

Mengelola kategori kerusakan: nama, slug, ikon, dan urutan tampil.

### 3.3 Gejala

Mengelola gejala: kategori, kode, pernyataan, kata kunci chatbot, dan status aktif.

> Kata kunci dipisahkan dengan koma. Contoh: `layar hitam, blank, layar gelap`.

### 3.4 Penyebab

Mengelola kemungkinan penyebab: kode, nama, deskripsi, dan tingkat risiko.

### 3.5 Aturan

Menghubungkan satu penyebab dengan satu atau beberapa gejala, serta menentukan bobot 0–1. Aturan nonaktif tidak dipakai dalam diagnosis.

### 3.6 Solusi

Mengelola langkah solusi per penyebab. Tandai **butuh teknisi** untuk langkah berisiko.

### 3.7 Artikel

Mengelola artikel: kategori, judul, slug, isi HTML sederhana, dan gambar utama (maksimal 2 MB).

### 3.8 Log Chatbot

Menampilkan pesan yang tidak dikenali chatbot. Kolom **Sumber** menandai balasan dari basis aturan atau fallback AI. Gunakan daftar ini untuk menambah kata kunci atau gejala baru.

### 3.9 Umpan Balik

Menampilkan statistik feedback dan daftar penilaian pengguna. Gunakan informasi ini untuk meninjau aturan yang terlalu luas atau bobot yang perlu disesuaikan.

### 3.10 Teknisi

Menu **Teknisi** menampilkan profil calon teknisi beserta alamat toko/perusahaan, tautan Google Maps, keahlian, kontak, dan tombol **Lihat CV**. Gunakan tombol **Setujui teknisi** untuk memverifikasi, atau **Tolak / beri catatan** untuk meminta perbaikan. Teknisi terverifikasi dapat dicabut statusnya bila diperlukan. Verifikasi menentukan apakah teknisi muncul di rekomendasi dan direktori publik.

## 4. Pemeriksaan Basis Pengetahuan

Jalankan dari terminal:

```bash
php tools/seed_check.php
```

Perintah ini memeriksa aturan tanpa gejala, penyebab tanpa solusi, gejala yatim, bobot tidak valid, contoh diagnosis, dan ekstraksi chatbot.

## 5. Migrasi Database Lama

Jika database sudah ada sebelum fitur umpan balik ditambahkan:

```bash
mysql -u root fixit < database/migrasi_umpan_balik.sql
```

Atau impor file tersebut melalui phpMyAdmin.

Jika database dibuat sebelum fitur fallback AI ditambahkan, jalankan juga:

```bash
mysql -u root fixit < database/migrasi_ai_fallback.sql
```

Jika database dibuat sebelum fitur teknisi ditambahkan, jalankan:

```bash
mysql -u root fixit < database/migrasi_teknisi.sql
```

Jika database sudah memakai fitur teknisi tetapi belum memiliki kolom nama toko:

```bash
mysql -u root fixit < database/migrasi_nama_toko.sql
```

Untuk menambahkan empat teknisi contoh beserta CV demo:

```bash
mysql -u root fixit < database/seed_teknisi_contoh.sql
php tools/buat_cv_contoh.php
```

Aplikasi juga menambahkan tabel dan kolom baru secara otomatis saat halaman pertama dibuka, sehingga migrasi manual bersifat opsional.

## 6. Masalah Umum

| Masalah | Solusi |
|---|---|
| Koneksi database gagal | Pastikan MySQL berjalan dan database `fixit` sudah diimpor |
| Halaman admin menolak akses | Login dengan akun berperan `admin` |
| Chatbot tidak mengenali gejala | Tambahkan kata kunci pada menu admin > Gejala |
| Chatbot tidak menjawab lewat AI | Pastikan `GEMINI_API_KEY` sudah diatur dan kuota Gemini masih tersedia; chatbot otomatis memakai fallback lama |
| Hasil diagnosis kosong | Pilih lebih banyak gejala yang relevan |
| Umpan balik gagal dikirim | Muat ulang halaman agar token sesi diperbarui |
| Gambar artikel tidak muncul | Pastikan folder `assets/img` dapat ditulis dan format gambar didukung |
| Teknisi tidak muncul di rekomendasi | Pastikan profil sudah diverifikasi admin dan memiliki kategori keahlian |
| CV teknisi gagal diunggah | Pastikan berkas berformat PDF, ukuran maksimal 5 MB, dan folder `storage/cv` dapat ditulis |
| Tombol Google Maps tidak muncul | Isi alamat toko/perusahaan; link Maps opsional karena sistem dapat membuat tautan pencarian otomatis |
| Chat tidak bisa dikirim | Chat hanya terbuka setelah pengajuan diterima dan menjadi hanya-baca setelah konsultasi selesai |
| Rating tidak bisa diubah | Perubahan rating hanya diperbolehkan dalam 7 hari setelah rating dibuat |

## 7. Catatan Keselamatan

- Hasil FIXIT adalah perkiraan awal, bukan diagnosis pasti.
- Hentikan pemakaian dan hubungi teknisi jika baterai menggembung, tercium bau terbakar, atau ada percikan listrik.
- Jangan membongkar komponen yang masih dalam masa garansi.
