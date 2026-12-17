<?php

namespace App\Services;

use App\Models\PengaturanWaktuAbsensi;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/** Jadwal bersama. Tambahan waktu hanya untuk Magang. */
class JadwalAbsensiService
{
    public static function validasiJadwal(string $masuk, string $pulang, int $toleransi, ?string $buka = null): array
    {
        if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $masuk) || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $pulang)) return ['jam_masuk' => 'Gunakan format jam yang valid.'];
        if ($buka !== null && (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $buka) || $buka > $masuk)) return ['jam_buka' => 'Jam pembukaan harus pada atau sebelum jam masuk.'];
        if ($toleransi < 0 || $toleransi > 240) return ['toleransi_menit' => 'Toleransi harus 0 sampai 240 menit.'];
        $menit = static function (string $waktu): int {
            [$jam, $menit] = explode(':', $waktu);
            return (int) $jam * 60 + (int) $menit;
        };
        $awal = $menit($masuk);
        $akhir = $menit($pulang);
        if ($akhir <= $awal) return ['jam_pulang' => 'Jam pulang harus lebih besar daripada jam masuk pada hari yang sama.'];
        if ($awal + $toleransi >= $akhir) return ['toleransi_menit' => 'Batas absen masuk harus sebelum jam pulang.'];
        if ($akhir + max(60, $toleransi + 1) >= 1440) return ['jam_pulang' => 'Jam pulang wajib termasuk kompensasi harus tetap pada hari yang sama.'];
        return [];
    }

    public function aturan(User $user, CarbonInterface $tanggal): array
    {
        $jenis = $user->pengajuan?->jenis;
        abort_unless(in_array($jenis, ['PKL', 'Magang'], true), 422, 'Jenis kegiatan tidak ditemukan.');
        $bersama = PengaturanWaktuAbsensi::where('jenis', 'PKL')->firstOrFail();
        $day = $tanggal->toDateString();
        $rows = DB::table('jadwal_absensi_aturan')
            ->whereIn('kunci', ['global', 'hari-'.$tanggal->dayOfWeekIso, 'peserta-'.$user->id])
            ->where('mulai', '<=', $day)->orderByDesc('mulai')->get();
        $resolved = WorkCalendar::resolveSchedule(AttendanceScheduleRules::resolve($bersama, $rows, (int) $user->id, $tanggal), WorkCalendar::special($tanggal));
        $batas = CarbonImmutable::parse($day.' '.$resolved['masuk'], config('app.timezone', 'Asia/Jakarta'))
            ->addMinutes($resolved['toleransi']);
        return $resolved + ['jenis' => $jenis, 'batas' => $batas->format('H:i'), 'kompensasi' => $jenis === 'Magang'];
    }

    public function lockSettings(): void
    {
        PengaturanWaktuAbsensi::where('jenis', 'PKL')->lockForUpdate()->firstOrFail();
    }

    /** Waktu batas inklusif hingga detik ke-59 pada menit batas. */
    public function pembukaanMasuk(array $aturan, CarbonInterface $waktu): CarbonImmutable
    {
        return CarbonImmutable::parse($waktu->toDateString().' '.($aturan['buka'] ?? '00:00'), config('app.timezone', 'Asia/Jakarta'));
    }

    public function batasMasuk(array $aturan, CarbonInterface $waktu): CarbonImmutable
    {
        return CarbonImmutable::parse($waktu->toDateString().' '.$aturan['masuk'], config('app.timezone', 'Asia/Jakarta'))
            ->addMinutes((int) $aturan['toleransi'])->endOfMinute();
    }

    public function snapshotMasuk(User $user, CarbonInterface $waktu): array
    {
        $aturan = $this->aturan($user, $waktu);
        $tz = config('app.timezone', 'Asia/Jakarta');
        $mulai = CarbonImmutable::parse($waktu->toDateString().' '.$aturan['masuk'], $tz);
        $akhir = CarbonImmutable::parse($waktu->toDateString().' '.$aturan['pulang'], $tz);
        $terlambat = max(0, (int) ceil(($waktu->getTimestamp() - $mulai->getTimestamp()) / 60));
        $kompensasi = $aturan['kompensasi'] && $terlambat > 0;
        $wajib = $kompensasi ? $akhir->addMinutes($terlambat) : $akhir;
        return [
            'jadwal_masuk' => $aturan['masuk'], 'jadwal_pulang' => $aturan['pulang'],
            'pulang_wajib_pada' => $wajib, 'menit_terlambat' => $terlambat,
            'kompensasi_diterapkan' => $kompensasi,
            'sumber_jadwal' => $aturan['sumber'], 'status' => $terlambat ? 'terlambat' : 'hadir',
            'lupa_absen_masuk' => false,
        ];
    }

    /** Digunakan saat peserta tidak melakukan Absen Masuk hingga batas terlewati. */
    public function snapshotLupa(User $user, CarbonInterface $waktu): array
    {
        $aturan = $this->aturan($user, $waktu);
        $tz = config('app.timezone', 'Asia/Jakarta');
        $akhir = CarbonImmutable::parse($waktu->toDateString().' '.$aturan['pulang'], $tz);
        $kompensasi = $aturan['jenis'] === 'Magang';
        return [
            'jadwal_masuk' => $aturan['masuk'], 'jadwal_pulang' => $aturan['pulang'],
            'pulang_wajib_pada' => $kompensasi ? $akhir->addHour() : $akhir,
            'menit_terlambat' => null, 'kompensasi_diterapkan' => $kompensasi,
            'sumber_jadwal' => $aturan['sumber'], 'status' => 'hadir',
            'lupa_absen_masuk' => true, 'keterangan' => 'Lupa Absen Masuk',
        ];
    }

    public function checkoutOpening(CarbonInterface $waktu, ?string $jadwalPulang): ?CarbonImmutable
    {
        $jam = substr((string) $jadwalPulang, 0, 5);
        if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $jam)) return null;
        return CarbonImmutable::parse($waktu->toDateString().' '.$jam, config('app.timezone', 'Asia/Jakarta'));
    }

    public function menitKurang(CarbonInterface $waktuPulang, CarbonInterface $target): int
    {
        return CheckoutPolicy::remainingMinutes($waktuPulang, $target);
    }
}
