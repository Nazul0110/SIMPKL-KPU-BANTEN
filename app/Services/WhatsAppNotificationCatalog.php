<?php
namespace App\Services;

/** All labels and default message texts for notifications supported by v6.4.2.
 * Certificate notifications enabled only for eligible applicants and issued documents. */
final class WhatsAppNotificationCatalog
{
    public static function groups(): array
    {
        return [
            'Pendaftaran Magang / PKL' => [
                'pengajuan' => 'Pengajuan diterima sistem',
                'diterima' => 'Pengajuan disetujui',
                'ditolak' => 'Pengajuan ditolak',
                'revisi' => 'Perbaikan pengajuan',
            ],
            'Absensi & Laporan' => [
                'absensi_dibuka' => 'Pembukaan absensi masuk',
                'pengingat_masuk' => 'Pengingat jam masuk',
                'terlambat' => 'Keterlambatan Magang',
                'lupa_absen' => 'Belum Absen Masuk (Magang)',
                'pulang_awal' => 'Pulang sebelum target',
                'pengingat_pulang' => 'Pengingat pembukaan absen pulang (Magang)',
                'laporan_wajib' => 'Pengingat laporan wajib',
                'laporan_dibuka' => 'Pembukaan laporan kegiatan',
            ],
            'Izin / Sakit' => [
                'izin_disetujui' => 'Izin / sakit disetujui',
                'izin_ditolak' => 'Izin / sakit ditolak',
            ],
            'Keamanan Akun' => [
                'reset_password' => 'Kata sandi direset admin',
                'password_diubah' => 'Kata sandi berhasil diubah',
                'akun_nonaktif' => 'Akun dinonaktifkan',
                'akun_aktif' => 'Akun diaktifkan kembali',
            ],
            'Sertifikat' => [
                'sertifikat_diajukan' => 'Pengajuan Sertifikat Masuk',
                'sertifikat_terbit' => 'Sertifikat Diterbitkan',
                'sertifikat_diperbarui' => 'Sertifikat Diperbarui',
            ],
            'Jadwal & Periode' => [
                'periode_diubah' => 'Periode Magang / PKL berubah',
                'periode_berakhir' => 'Pengingat akhir periode',
                'jadwal_diubah' => 'Jam kerja diubah admin',
            ],
        ];
    }

    public static function adminRegistrationActivation(): string
    {
        return "*{{nama_bot}}*\n\nYth. {{nama}},\n\nAkun SIMPKL Anda telah berhasil didaftarkan oleh administrator KPU Provinsi Banten.\n\nSilakan melakukan aktivasi akun dan membuat kata sandi melalui tautan berikut:\n\n{{tautan_aktivasi}}\n\nSetelah aktivasi berhasil, silakan masuk ke portal SIMPKL menggunakan NIM/NISN dan kata sandi yang telah Anda buat.\n\nTerima kasih.\n\n*KPU Provinsi Banten*";
    }

    public static function defaults(): array
    {
        $head = "*{{nama_bot}}*\n\nYth. {{nama}},\n\n";
        return [
            'pengajuan' => $head . 'Terima kasih telah mengajukan permohonan {{jenis}} di Komisi Pemilihan Umum Provinsi Banten.

Pengajuan Anda telah kami terima dan sedang dalam proses verifikasi. Hasil verifikasi akan disampaikan melalui WhatsApp setelah pemeriksaan selesai.

Informasi resmi KPU Provinsi Banten dapat diakses melalui:
https://banten.kpu.go.id/

Terima kasih atas perhatian Anda.',
            'diterima' => $head . 'Kami informasikan bahwa pengajuan {{jenis}} Anda di Komisi Pemilihan Umum Provinsi Banten telah *disetujui*.

Untuk mengakses layanan absensi, informasi kegiatan, dan administrasi, silakan aktifkan akun Anda melalui tautan berikut:

*Aktivasi Akun*
{{tautan_aktivasi}}

Setelah aktivasi berhasil, Anda dapat masuk menggunakan NIM/NISN dan kata sandi yang telah dibuat. Tautan ini bersifat pribadi dan berlaku selama 14 hari sejak diterbitkan.

Selamat bergabung dan semoga kegiatan Anda berjalan dengan baik.',
            'ditolak' => $head . 'Terima kasih atas minat Anda untuk melaksanakan kegiatan {{jenis}} di Komisi Pemilihan Umum Provinsi Banten.

Berdasarkan hasil verifikasi, pengajuan Anda *belum dapat disetujui*.

*Catatan hasil verifikasi:*
{{catatan}}

Terima kasih atas perhatian dan pengertian Anda.',
            'revisi' => $head . 'Berdasarkan hasil verifikasi pengajuan {{jenis}} Anda, terdapat data atau dokumen yang perlu dilengkapi.

*Catatan perbaikan:*
{{catatan}}

Mohon menindaklanjuti catatan tersebut sesuai petunjuk admin agar proses verifikasi dapat dilanjutkan.

Terima kasih atas kerja sama Anda.',
            'absensi_dibuka' => '*PEMBERITAHUAN ABSENSI MASUK*

Absensi masuk hari ini telah dibuka. Silakan melakukan absensi melalui SIMPKL setibanya di lokasi kegiatan.

Terima kasih atas kedisiplinan Anda.

*{{nama_bot}}*',
            'pengingat_masuk' => $head . 'Mohon melakukan absensi masuk sesuai jadwal kegiatan yang berlaku. Silakan periksa jadwal Anda melalui SIMPKL.',
            'terlambat' => $head . 'Anda tercatat terlambat melakukan absensi masuk. Mohon memenuhi ketentuan kompensasi kehadiran yang tercantum di SIMPKL.

Simpan laporan kegiatan secara permanen sebelum absen pulang. Kepulangan sebelum target kompensasi akan dicatat.',
            'lupa_absen' => $head . 'Anda belum tercatat melakukan absensi masuk hingga batas waktu yang berlaku. Jika mengikuti kegiatan, ketentuan lupa absen masuk berlaku.

Simpan laporan kegiatan secara permanen sebelum absen pulang. Perhatikan target kepulangan di SIMPKL. Kepulangan sebelum target akan dicatat.',
            'pulang_awal' => $head . 'Absensi pulang Anda telah tercatat sebelum target waktu kegiatan terpenuhi. Mohon memperhatikan ketentuan kompensasi dan berkoordinasi dengan pembimbing.',
            'pengingat_pulang' => $head . 'Mohon periksa jadwal kepulangan dan target kompensasi, jika ada, melalui SIMPKL. Pastikan laporan kegiatan telah disimpan secara permanen sebelum absen pulang.',
            'laporan_dibuka' => $head . 'Laporan kegiatan harian telah dibuka. Silakan lengkapi dan simpan laporan secara permanen sebelum absen pulang.',
            'laporan_wajib' => $head . 'Anda belum tercatat melakukan absensi masuk hingga batas waktu yang berlaku. Jika mengikuti kegiatan, lengkapi dan simpan laporan kegiatan secara permanen sebelum absen pulang.',
            'izin_disetujui' => $head . 'Pengajuan {{jenis_izin}} Anda untuk tanggal {{tanggal}} telah *disetujui*.

Catatan kehadiran akan mengikuti keputusan pengajuan tersebut. Silakan periksa riwayat kehadiran melalui SIMPKL.

Terima kasih.',
            'izin_ditolak' => $head . 'Pengajuan {{jenis_izin}} Anda untuk tanggal {{tanggal}} *belum dapat disetujui*.

*Catatan admin:*
{{catatan}}

Silakan menghubungi admin apabila memerlukan informasi lebih lanjut. Terima kasih atas pengertian Anda.',
            'reset_password' => $head . 'Sebagai pemberitahuan keamanan, kata sandi akun SIMPKL Anda telah direset oleh administrator.

Silakan mengikuti prosedur pemulihan akun yang diberikan oleh admin. Jangan membagikan kata sandi kepada pihak lain.

Jika perubahan ini bukan atas permintaan Anda, segera hubungi admin KPU Provinsi Banten.',
            'password_diubah' => $head . 'Kata sandi akun SIMPKL Anda telah berhasil diubah.

Gunakan kata sandi terbaru untuk mengakses akun dan jaga kerahasiaannya.

Apabila Anda tidak melakukan perubahan ini, segera hubungi admin KPU Provinsi Banten.',
            'akun_nonaktif' => $head . 'Kami informasikan bahwa akun SIMPKL Anda telah dinonaktifkan oleh administrator.

Akses akun tidak tersedia selama status tersebut berlaku. Silakan menghubungi admin jika memerlukan informasi lebih lanjut.

Terima kasih.',
            'akun_aktif' => $head . 'Akun SIMPKL Anda telah diaktifkan kembali oleh administrator.

Silakan masuk menggunakan akun Anda untuk mengakses layanan yang tersedia sesuai periode kegiatan.

Terima kasih.',
            'periode_diubah' => $head . 'Periode kegiatan {{jenis}} Anda telah diperbarui.

*Periode terbaru*
Mulai: {{tanggal_mulai}}
Selesai: {{tanggal_selesai}}

Mohon menyesuaikan pelaksanaan kegiatan dengan periode tersebut. Terima kasih atas kerja sama Anda.',
            'periode_berakhir' => $head . 'Kami mengingatkan bahwa periode kegiatan {{jenis}} Anda akan berakhir pada *{{tanggal_selesai}}*.

Mohon menyelesaikan kegiatan dan administrasi yang masih diperlukan. Setelah periode selesai, pengajuan sertifikat tersedia melalui SIMPKL sesuai ketentuan.

Terima kasih atas partisipasi Anda.',
            'jadwal_diubah' => $head . 'Terdapat perubahan jadwal kegiatan {{jenis}} yang ditetapkan oleh admin.

*Jadwal terbaru*
Jam masuk: {{jam_masuk}} WIB
Jam pulang: {{jam_pulang}} WIB
Berlaku: {{tanggal_berlaku}}

Mohon menyesuaikan kehadiran dengan jadwal terbaru. Terima kasih.',
            'sertifikat_diajukan' => $head . 'Pengajuan sertifikat kegiatan {{jenis}} Anda telah diterima dan sedang dalam proses penerbitan.

Pemberitahuan akan disampaikan melalui WhatsApp setelah sertifikat tersedia. Silakan memantau status pengajuan pada menu Sertifikat di SIMPKL.

Terima kasih.',
            'sertifikat_diperbarui' => $head . 'Kami informasikan bahwa terdapat pembaruan pada sertifikat kegiatan {{jenis}} Anda di Komisi Pemilihan Umum Provinsi Banten.

Sertifikat terbaru telah tersedia dan dapat diunduh melalui menu Sertifikat pada akun SIMPKL Anda. Mohon gunakan dokumen terbaru sebagai pengganti sertifikat sebelumnya.

Terima kasih atas perhatian Anda.',
            'sertifikat_terbit' => $head . 'Kami informasikan bahwa sertifikat kegiatan {{jenis}} Anda di Komisi Pemilihan Umum Provinsi Banten telah *diterbitkan*.

Silakan masuk ke akun SIMPKL dan buka menu Sertifikat untuk mengunduh dokumen.

Terima kasih atas partisipasi dan kontribusi Anda. Semoga pengalaman yang diperoleh bermanfaat bagi pendidikan dan karier Anda.',
        ];
    }

    public static function defaultEnabled(string $type): bool
    {
        return $type === 'pulang_awal' || in_array($type, self::legacyTypes(), true);
    }

    public static function currentMessage(string $type, ?string $message): string
    {
        $defaults = self::defaults();
        if (trim((string) $message) === '') return $defaults[$type] ?? '';
        $head = "*{{nama_bot}}*\n\nYth. {{nama}},\n\n";
        $old = [
            'terlambat' => $head . 'Berdasarkan catatan kehadiran hari ini, Anda tercatat melakukan absensi masuk melebihi jadwal yang telah ditentukan.

*Rincian Kehadiran*
Absensi masuk: {{jam_masuk_aktual}} WIB
Keterlambatan: {{menit_terlambat}} menit
Penyesuaian jam pulang: *{{jam_pulang}} WIB*

Mohon menyelesaikan kegiatan hingga waktu yang telah disesuaikan. Terima kasih atas kedisiplinan dan kerja sama Anda.',
            'lupa_absen' => $head . 'Hingga batas absensi masuk pukul {{batas_masuk}} WIB, belum terdapat catatan Absen Masuk Anda hari ini.

Jika Anda tetap mengikuti kegiatan, ketentuan Lupa Absen Masuk berlaku.

Tambahan waktu: 60 menit
Target pulang: *{{jam_pulang}} WIB*

Mohon lengkapi laporan kegiatan harian sebelum melakukan Absen Pulang.',
            'pulang_awal' => $head . 'Waktu kegiatan Magang Anda belum selesai sehingga Absen Pulang belum dapat dilakukan.

Target pulang: *{{jam_pulang}} WIB*
Sisa waktu: {{menit_kurang}} menit

Silakan melakukan Absen Pulang setelah waktu yang ditetapkan. Terima kasih atas kerja sama Anda.',
            'pengingat_pulang' => $head . 'Waktu kegiatan Magang Anda akan segera berakhir.

Target pulang: *{{jam_pulang}} WIB*
Sisa waktu: {{menit_tersisa}} menit

Mohon selesaikan kegiatan dan lakukan Absen Pulang sesuai jadwal yang berlaku.',
        ];
        $previous = [
            'pengingat_masuk' => $head . 'Kami mengingatkan jadwal kegiatan {{jenis}} Anda hari ini.

Tanggal: {{tanggal}}
Jam masuk: *{{jam_masuk}} WIB*
Jam pulang: {{jam_pulang}} WIB

Mohon hadir dan melakukan absensi sesuai waktu yang telah ditetapkan.

Selamat beraktivitas.',
            'terlambat' => $head . 'Berdasarkan catatan kehadiran, Anda terlambat melakukan Absen Masuk.

Absen masuk: {{jam_masuk_aktual}} WIB
Keterlambatan: {{menit_terlambat}} menit
Jadwal pulang: {{jadwal_pulang}} WIB
Target kompensasi: {{jam_pulang}} WIB

Absen Pulang tersedia sesuai jadwal setelah laporan disimpan permanen. Pulang sebelum target akan dicatat.',
            'lupa_absen' => $head . 'Hingga batas absensi masuk pukul {{batas_masuk}} WIB, belum terdapat catatan Absen Masuk Anda hari ini.

Jika mengikuti kegiatan, ketentuan Lupa Absen Masuk berlaku.
Jadwal pulang: {{jadwal_pulang}} WIB
Target kompensasi: {{jam_pulang}} WIB

Simpan laporan kegiatan secara permanen sebelum Absen Pulang. Pulang sebelum target akan dicatat.',
            'pulang_awal' => $head . 'Absen Pulang Anda telah tercatat pada {{tanggal}}.

Waktu pulang: {{jam_pulang_aktual}} WIB
Target pulang: {{jam_pulang}} WIB
Sisa waktu terhadap target: {{menit_kurang}} menit

Mohon memperhatikan ketentuan waktu kegiatan dan berkoordinasi dengan pembimbing.',
            'pengingat_pulang' => $head . 'Absen Pulang akan dibuka pada pukul {{jam_pulang}} WIB.

Sisa waktu: {{menit_tersisa}} menit

Pastikan laporan kegiatan telah disimpan permanen. Jika terdapat kompensasi, perhatikan target waktu pada SIMPKL.',
            'laporan_dibuka' => $head . 'Laporan kegiatan harian sudah dibuka pada pukul {{jam_laporan}} WIB.

Silakan masuk ke SIMPKL, lengkapi laporan kegiatan hari ini dan simpan secara permanen sebelum Absen Pulang.

Terima kasih atas kerja sama Anda.',
            'laporan_wajib' => $head . 'Berdasarkan catatan hari ini, Anda belum melakukan Absen Masuk hingga batas waktu yang berlaku.

Jika Anda mengikuti kegiatan, laporan kegiatan harian *wajib dilengkapi* sebelum Absen Pulang. Silakan mengisi laporan melalui SIMPKL.

Terima kasih atas perhatian Anda.',
        ];
        $normalized = static fn (string $value) => trim(str_replace("\r\n", "\n", $value));
        if (isset($previous[$type]) && $normalized($message) === $normalized($previous[$type])) return $defaults[$type];
        if (isset($old[$type]) && $normalized($message) === $normalized($old[$type])) return $defaults[$type];
        if ($type === 'pulang_awal' && preg_match('/belum (?:dapat|bisa) (?:dilakukan|absen)|belum tersedia|setelah waktu yang ditetapkan|percobaan pulang/iu', $message)) return $defaults[$type];
        return $message;
    }

    public static function legacyTypes(): array
    {
        return ['pengajuan','diterima','ditolak','revisi','terlambat'];
    }

    public static function timeTypes(): array
    {
        return ['pengingat_masuk' => '07:30', 'laporan_wajib' => '14:00', 'periode_berakhir' => '15:00'];
    }
}
