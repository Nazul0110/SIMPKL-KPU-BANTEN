# SIMPKL — KPU Provinsi Banten

Sistem Informasi Magang dan Praktik Kerja Lapangan (SIMPKL) mengelola pengajuan, pemeriksaan, akun peserta, absensi, izin, laporan kegiatan, sertifikat, dan notifikasi WhatsApp. Aplikasi menggunakan Laravel 12, Blade, CSS, JavaScript, dan MySQL/MariaDB.

Status: pengembangan dan pengujian internal. Penggunaan resmi, kebijakan pengelolaan data, serta template sertifikat memerlukan persetujuan KPU Provinsi Banten. Template sertifikat saat ini belum merupakan format resmi yang disetujui SDM.

## Struktur

| Direktori | Tanggung jawab |
|---|---|
| `app/` | Controller, middleware, model, layanan dan perintah aplikasi |
| `bootstrap/`, `config/` | Inisialisasi dan konfigurasi Laravel |
| `database/` | Migrasi dan seeder |
| `resources/views/` | Tampilan Blade |
| `public/` | Document root dan aset publik |
| `routes/` | Route web dan jadwal tugas |
| `storage/` | Dokumen privat, cache, sesi dan log |
| `scripts/` | Utilitas pemeliharaan |

## Lingkungan pengembangan Windows

Kebutuhan: PHP 8.2 atau lebih baru yang kompatibel dengan dependensi Composer (lingkungan saat ini menggunakan PHP 8.4), Composer, MySQL/MariaDB, dan Docker/WAHA apabila notifikasi otomatis digunakan. Jalankan MySQL terlebih dahulu. Pada instalasi yang sudah berjalan, jangan membuat ulang APP_KEY, akun, atau database.

Dari root project melalui Command Prompt:

```bat
C:\php84\php.exe artisan serve --host=127.0.0.1 --port=8000
```

Buka `http://127.0.0.1:8000`. Perintah ini khusus pengembangan lokal. Script peluncur eksternal juga tersedia pada paket cleanup v6.8.2.

## Alur penggunaan

- Calon peserta mengajukan Magang/PKL melalui formulir publik. Admin memeriksa pengajuan dan menetapkan keputusan.
- Revisi pengajuan menggunakan tautan privat dengan verifikasi identitas. Halaman cek status publik lama tidak digunakan.
- Peserta yang berhak dapat login, melakukan absensi sesuai jadwal dengan validasi lokasi, mengajukan izin, melihat riwayat, mencatat kegiatan, dan mengajukan sertifikat sesuai ketentuan sistem.
- Admin mengelola peserta, jadwal, lokasi, izin, laporan, sertifikat dan notifikasi WhatsApp.

## Pemeliharaan dan pembaruan

Gunakan paket pembaruan yang sesuai dengan baseline source terbaru. Simpan paket, installer dan arsip backup di luar root aplikasi. Periksa kompatibilitas terlebih dahulu, cadangkan data, kemudian pasang dan uji pembaruan. Jangan menimpa database operasional dengan database pengujian. Migrasi historis dipertahankan.

Konfigurasi WhatsApp menggunakan WAHA pada instalasi saat ini. Scheduler dan listener ACK dijalankan secara terpisah. Jangan mengaktifkan dua scheduler atau dua pengirim pada saat cutover. Jangan menyimpan API key, sesi WhatsApp, data peserta atau `.env` aktif pada repository publik.

## Persiapan deployment

Koordinasikan lingkungan hosting, versi PHP, database, izin Docker, domain HTTPS, firewall, backup, akses operator dan kebijakan data dengan IT KPU. Arahkan web server hanya ke direktori `public/`. Gunakan `APP_ENV=production`, `APP_DEBUG=false`, dan cookie aman melalui HTTPS. Fitur reset data pengujian lokal harus tetap tidak tersedia di production; uji sebelum rilis. Jalankan scheduler tiap menit dan gunakan worker ACK yang sesuai sistem operasi. Migrasi database, dokumen privat, APP_KEY dan konfigurasi rahasia memerlukan prosedur transfer aman serta uji restore. Jangan menjalankan migrasi atau mengganti APP_KEY pada database yang sudah berisi data tanpa rencana yang disetujui.

Template sertifikat resmi dan pengujian operasional akhir masih menunggu finalisasi. Dokumen ini bukan pernyataan bahwa deployment atau persetujuan instansi telah selesai.
