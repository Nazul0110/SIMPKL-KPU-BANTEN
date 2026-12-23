# SIMPKL KPU Provinsi Banten

**Sistem Informasi Magang dan Praktik Kerja Lapangan**

Komisi Pemilihan Umum Provinsi Banten menggunakan SIMPKL untuk mengelola pengajuan magang dan PKL, mencatat kehadiran peserta, serta menerbitkan sertifikat.

## Layanan

| Tahap | Peserta | Administrator |
| --- | --- | --- |
| Pendaftaran | Mengisi formulir dan mengunggah surat pengantar. | Memeriksa berkas, meminta perbaikan, dan menetapkan hasil pengajuan. |
| Aktivasi akun | Membuat kata sandi melalui tautan aktivasi dan masuk dengan NIM atau NISN. | Mengelola akun dan mengirim ulang tautan aktivasi bila diperlukan. |
| Kehadiran | Mencatat jam masuk dan pulang dengan foto, melihat riwayat bulanan, dan mengajukan izin. | Mengatur jadwal dan lokasi absensi, memeriksa foto masuk dan pulang, serta meninjau izin. |
| Laporan kegiatan | Mengisi laporan harian dan melihat rekap kegiatan. | Memeriksa laporan dan menyusun rekap kehadiran. |
| Sertifikat | Mengajukan dan mengunduh sertifikat. | Memeriksa pengajuan dan menerbitkan sertifikat yang dapat diverifikasi melalui kode QR. |

## Pengelolaan data

SIMPKL memeriksa lokasi dan mendeteksi keberadaan wajah pada foto absensi. Peserta dapat melihat bukti foto miliknya. Administrator dapat memeriksa foto melalui **Absensi Harian** dan **Monitoring Absensi**.

Konfigurasi server, kredensial, basis data operasional, dan dokumen peserta disimpan terpisah dari repositori.

## Teknologi

Aplikasi menggunakan PHP, Laravel, dan MySQL atau MariaDB. Pemrosesan foto memerlukan GD dengan dukungan JPEG atau Imagick. Notifikasi dan tautan aktivasi dapat dikirim melalui WhatsApp.
