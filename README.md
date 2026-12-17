# SIMPKL – KPU Provinsi Banten

**Sistem Informasi Magang dan Praktik Kerja Lapangan**  
Komisi Pemilihan Umum Provinsi Banten

SIMPKL adalah aplikasi berbasis web untuk mengelola administrasi magang dan Praktik Kerja Lapangan (PKL) secara terpusat. Aplikasi mencakup proses pengajuan, pengelolaan peserta, pencatatan kehadiran, pelaporan kegiatan, hingga penerbitan sertifikat.

## Fungsionalitas

| Modul | Cakupan |
| --- | --- |
| Administrasi peserta | Pendaftaran, verifikasi pengajuan, registrasi peserta berjalan, dan pengelolaan periode magang. |
| Kehadiran | Absensi masuk dan pulang, validasi lokasi, dokumentasi foto, monitoring kehadiran, serta pengajuan izin. |
| Kalender kerja | Pengaturan jadwal absensi, hari kerja, dan hari libur. |
| Pelaporan | Laporan kegiatan harian, rekap kehadiran, dan dokumen laporan. |
| Sertifikat | Pengajuan, penerbitan, dan verifikasi sertifikat melalui QR Code. |
| Komunikasi | Notifikasi WhatsApp, pesan manual, dan riwayat pengiriman. |
| Administrasi sistem | Pengelolaan akun, konfigurasi aplikasi, dan pencatatan aktivitas sistem. |

## Teknologi dan dependensi

| Komponen | Spesifikasi |
| --- | --- |
| Bahasa pemrograman | PHP 8.2 atau lebih baru |
| Framework | Laravel 12 |
| Antarmuka | Blade, CSS, JavaScript |
| Basis data | MySQL / MariaDB |
| Manajemen dependensi | Composer 2 |
| Integrasi WhatsApp | WAHA (WhatsApp HTTP API) |

PHP 8.4 digunakan pada pengujian lokal. Versi dependensi PHP mengacu pada `composer.lock`.

## Instalasi

Petunjuk berikut ditujukan untuk administrator server. Pastikan PHP, Composer, ekstensi PHP yang diperlukan, dan layanan basis data telah tersedia.

**1. Siapkan source code**

```bash
git clone https://github.com/Nazul0110/SIMPKL-KPU-BANTEN.git
cd SIMPKL-KPU-BANTEN
```

**2. Siapkan direktori aplikasi**

Pada server Linux, buat direktori runtime apabila belum tersedia.

```bash
mkdir -p bootstrap/cache storage/app/private storage/app/public
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs
```

Pastikan proses web server memiliki izin tulis pada `storage/` dan `bootstrap/cache/`.

**3. Konfigurasi environment**

Siapkan file `.env` pada direktori utama aplikasi berdasarkan konfigurasi server, termasuk URL aplikasi, basis data, kunci aplikasi, layanan email, dan integrasi WhatsApp.

Gunakan `APP_ENV=production` dan `APP_DEBUG=false` pada lingkungan produksi. Untuk instalasi dengan data terenkripsi yang sudah ada, pertahankan `APP_KEY` yang sesuai; jangan membuat ulang kunci tanpa memeriksa dampaknya.

**4. Pasang dependensi**

```bash
composer install --no-dev --optimize-autoloader
composer check-platform-reqs --no-dev
```

**5. Siapkan basis data**

Impor file `simpkl_kpu_banten.sql` yang diserahkan secara terpisah ke basis data tujuan. Pastikan konfigurasi koneksi telah sesuai, kemudian periksa status migrasi.

```bash
php artisan migrate:status
```

Terapkan migrasi yang masih diperlukan setelah pencadangan dan pemeriksaan skema basis data. Jangan mengimpor ulang SQL awal ke basis data yang sudah digunakan untuk operasional.

## Konfigurasi produksi

- Arahkan document root web server ke direktori `public/` dan aktifkan HTTPS.
- Jalankan scheduler Laravel setiap menit menggunakan `php artisan schedule:run` melalui penjadwal server.
- Siapkan layanan email untuk pemulihan akun administrator serta layanan WAHA apabila notifikasi WhatsApp digunakan.
- Lakukan pencadangan basis data dan penyimpanan dokumen secara berkala.
- Verifikasi autentikasi, pendaftaran, absensi, pelaporan, dan penerbitan sertifikat sebelum penggunaan operasional.

## Pengelolaan repository

Repository ini memuat source code aplikasi. File `.env`, direktori `vendor/`, basis data SQL, serta data operasional tidak disertakan. Konfigurasi dan kredensial produksi dikelola oleh administrator server melalui jalur terpisah.

---

**Versi aplikasi: 8.4.2**
