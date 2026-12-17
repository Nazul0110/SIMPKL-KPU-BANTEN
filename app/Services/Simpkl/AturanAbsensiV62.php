<?php
declare(strict_types=1);

namespace App\Services\Simpkl;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/**
 * Kalkulator aturan SIMPKL v6.2. Tidak membaca atau menulis database.
 * Integrasikan dari controller absensi setelah validasi GPS, akun, dan foto.
 */
final class AturanAbsensiV62
{
    /**
     * $tanggal format Y-m-d, $jamMasuk format H:i atau null untuk lupa absen.
     * $jenis = magang|pkl. Input jam berasal dari waktu server, BUKAN browser.
     *
     * @return array<string,mixed>
     */
    public function evaluasi(
        string $jenis,
        string $tanggal,
        ?string $jamMasuk,
        string $jamNormalMasuk = '08:00',
        string $jamNormalPulang = '16:00',
        int $toleransiMenit = 60,
        int $penggantiLupaMenit = 60
    ): array {
        $jenis = strtolower(trim($jenis));
        if (!in_array($jenis, ['magang', 'pkl'], true)) {
            throw new InvalidArgumentException('Jenis peserta harus magang atau pkl.');
        }
        if ($toleransiMenit < 0 || $toleransiMenit > 720 || $penggantiLupaMenit < 0 || $penggantiLupaMenit > 720) {
            throw new InvalidArgumentException('Durasi menit harus 0 sampai 720.');
        }
        $normalMasuk = self::waktu($tanggal, $jamNormalMasuk);
        $normalPulang = self::waktu($tanggal, $jamNormalPulang);
        if ($normalPulang <= $normalMasuk) {
            throw new InvalidArgumentException('Jam pulang normal harus setelah jam masuk normal dalam hari yang sama.');
        }
        $batas = $normalMasuk->modify('+' . $toleransiMenit . ' minutes');
        $lupa = $jamMasuk === null || trim($jamMasuk) === '';
        $masuk = $lupa ? null : self::waktu($tanggal, $jamMasuk);
        $lewatBatas = !$lupa && $masuk > $batas;
        $diizinkanMasuk = !$lupa && !$lewatBatas;
        $terlambat = $lupa ? 0 : max(0, (int) floor(($masuk->getTimestamp() - $normalMasuk->getTimestamp()) / 60));
        $pengganti = 0;
        if ($jenis === 'magang') {
            $pengganti = ($lupa || $lewatBatas) ? $penggantiLupaMenit : $terlambat;
        }
        $targetPulang = $normalPulang->modify('+' . $pengganti . ' minutes');

        return [
            'jenis' => $jenis,
            'tanggal' => $tanggal,
            'jam_normal_masuk' => $normalMasuk->format('H:i'),
            'batas_absen_masuk' => $batas->format('H:i'),
            'jam_normal_pulang' => $normalPulang->format('H:i'),
            'boleh_absen_masuk' => $diizinkanMasuk,
            'boleh_absen_pulang_tanpa_masuk' => $lupa || $lewatBatas,
            'keterangan' => ($lupa || $lewatBatas) ? 'Lupa Absen Masuk' : ($terlambat > 0 ? 'Terlambat' : 'Tepat Waktu'),
            'menit_terlambat' => $lupa ? null : $terlambat,
            'menit_pengganti' => $pengganti,
            'target_pulang' => $targetPulang->format('H:i'),
            'target_pulang_iso' => $targetPulang->format('Y-m-d\TH:i:sP'),
            'notifikasi_pengganti_whatsapp' => $jenis === 'magang' && $pengganti > 0,
        ];
    }

    /** Berapa menit menuju target pulang (minimal 0), bergantung waktu server. */
    public function sisaMenit(string $targetIso, ?DateTimeImmutable $sekarang = null): int
    {
        $target = new DateTimeImmutable($targetIso);
        $sekarang = $sekarang ?? new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
        return max(0, (int) ceil(($target->getTimestamp() - $sekarang->getTimestamp()) / 60));
    }

    /** Jangan panggil fungsi ini sebagai pengganti validasi kehadiran/GPS oleh server. */
    public function bolehPulang(string $targetIso, ?DateTimeImmutable $sekarang = null): bool
    {
        $target = new DateTimeImmutable($targetIso);
        $sekarang = $sekarang ?? new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
        return $sekarang >= $target;
    }

    private static function waktu(string $tanggal, string $jam): DateTimeImmutable
    {
        $tz = new DateTimeZone('Asia/Jakarta');
        $str = $tanggal . ' ' . $jam;
        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $str, $tz);
        $errors = DateTimeImmutable::getLastErrors();
        if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) || $date->format('Y-m-d H:i') !== $str) {
            throw new InvalidArgumentException('Tanggal/jam tidak valid: ' . $str);
        }
        return $date;
    }
}
