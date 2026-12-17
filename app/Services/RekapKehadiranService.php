<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\PengajuanIzin;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

/** Rekap menggunakan tanggal pelaksanaan yang disetujui dan hari kerja Senin-Jumat. */
class RekapKehadiranService
{
    public static function hariDinilai(string $key, string $tanggal, string $hariIni): bool
    {
        return $tanggal <= $hariIni && in_array($key, ['hadir', 'izin', 'sakit', 'alpa'], true);
    }

    public function hariLibur(): array
    {
        return DB::table('hari_libur_simpkl')->pluck('nama', 'tanggal')->all();
    }

    public function ringkasanBanyak(Collection $users, array $libur, CarbonImmutable $sekarang): Collection
    {
        $valid = $users->filter(function ($user) {
            $p = $user->pengajuan;
            return $p && $p->tanggal_mulai && $p->tanggal_selesai
                && $p->tanggal_mulai->format('Y-m-d') <= $p->tanggal_selesai->format('Y-m-d');
        });
        if ($valid->isEmpty()) {
            return $users->map(fn ($user) => ['user' => $user, 'rekap' => ['tersedia' => false]]);
        }
        $mulai = $valid->min(fn ($user) => $user->pengajuan->mulaiPencatatan()->format('Y-m-d'));
        $selesai = $valid->max(fn ($user) => $user->pengajuan->tanggal_selesai->format('Y-m-d'));
        $ids = $valid->pluck('id')->all();
        $absensi = Absensi::whereIn('user_id', $ids)
            ->whereBetween('tanggal', [$mulai, $selesai])
            ->orderBy('tanggal')->get(['user_id', 'tanggal', 'status', 'jam_masuk', 'jam_pulang',
                'menit_kurang', 'menit_terlambat', 'keterangan'])->groupBy('user_id');
        $izin = PengajuanIzin::whereIn('user_id', $ids)
            ->whereBetween('tanggal', [$mulai, $selesai])
            ->where('status', 'menunggu')->get(['user_id', 'tanggal'])->groupBy('user_id');
        return $users->map(function ($user) use ($libur, $sekarang, $absensi, $izin) {
            $rekap = $this->hitungInternal($user, $libur, $sekarang,
                $absensi->get($user->id, collect()), $izin->get($user->id, collect()), false);
            unset($rekap['baris']);
            return ['user' => $user, 'rekap' => $rekap];
        });
    }

    public function hitung(User $user, array $libur, ?CarbonImmutable $sekarang = null): array
    {
        return $this->hitungInternal($user, $libur, $sekarang);
    }

    private function hitungInternal(User $user, array $libur, ?CarbonImmutable $sekarang = null,
        ?Collection $absensiBatch = null, ?Collection $izinBatch = null, bool $rincian = true): array
    {
        $sekarang ??= CarbonImmutable::now('Asia/Jakarta');
        $p = $user->pengajuan;
        if (!$p || !$p->tanggal_mulai || !$p->tanggal_selesai) {
            return ['tersedia' => false];
        }

        $mulaiAsli = CarbonImmutable::parse($p->tanggal_mulai->format('Y-m-d'), 'Asia/Jakarta');
        $mulai = CarbonImmutable::parse($p->mulaiPencatatan()->format('Y-m-d'), 'Asia/Jakarta');
        $selesai = CarbonImmutable::parse($p->tanggal_selesai->format('Y-m-d'), 'Asia/Jakarta');
        if ($mulai->greaterThan($selesai)) return ['tersedia' => false];

        $absensi = ($absensiBatch ?? Absensi::where('user_id', $user->id)
            ->whereBetween('tanggal', [$mulai->toDateString(), $selesai->toDateString()])
            ->orderBy('tanggal')->get())->keyBy(fn ($a) => $a->tanggal->toDateString());
        $izin = ($izinBatch ?? PengajuanIzin::where('user_id', $user->id)
            ->whereBetween('tanggal', [$mulai->toDateString(), $selesai->toDateString()])
            ->where('status', 'menunggu')->get())->keyBy(fn ($a) => $a->tanggal->toDateString());

        $reports = $rincian ? \App\Models\LaporanHarian::where('user_id',$user->id)->whereBetween('tanggal',[$mulai->toDateString(),$selesai->toDateString()])->get()->keyBy(fn ($r) => $r->tanggal->toDateString()) : collect();
        $jumlah = [
            'hari_kerja' => 0, 'hari_dinilai' => 0, 'hadir' => 0, 'izin' => 0,
            'sakit' => 0, 'alpa' => 0, 'terlambat' => 0, 'menunggu' => 0,
            'belum_lengkap' => 0, 'belum' => 0, 'libur' => 0,
            'lupa_absen_masuk' => 0, 'pulang_awal' => 0,
        ];
        $baris = [];
        $hariIni = $sekarang->toDateString();
        $specialDates = DB::table(WorkCalendar::TABLE)->whereBetween('tanggal', [$mulai->toDateString(),$selesai->toDateString()])->pluck('tanggal')->flip();
        for ($tanggal = $mulai; $tanggal->lessThanOrEqualTo($selesai); $tanggal = $tanggal->addDay()) {
            $tgl = $tanggal->toDateString();
            $a = $absensi->get($tgl);
            $hariKerja = WorkCalendar::working($tanggal->isWeekend(), array_key_exists($tgl,$libur), $specialDates->has($tgl));
            $status = 'Belum';
            $key = 'belum';
            $telat = 0;
            $keterangan = '';
            $statusExtra = null;
            $notActivated = $p->mulai_digital && (($user->activated_at && $tgl < $user->activated_at->toDateString()) || (!$user->activated_at && !$user->is_active));
            $dinilai = false;

            if (!$hariKerja) {
                $key = 'libur';
                $status = isset($libur[$tgl]) ? 'Libur Nasional / Kantor' : 'Akhir Pekan';
                $keterangan = $libur[$tgl] ?? '';
                $jumlah['libur']++;
            } else {
                $jumlah['hari_kerja']++;
                if ($a && in_array($a->status, ['izin', 'sakit'], true)) {
                    $key = $a->status;
                    $status = ucfirst($a->status);
                    if ($tgl <= $hariIni) $jumlah[$key]++;
                    $keterangan = (string) ($a->keterangan ?? '');
                } elseif ($a && ($a->jam_masuk || $a->jam_pulang)) {
                    $key = 'hadir'; $status = 'Hadir';
                    $jumlah['hadir']++;
                    if (!$a->jam_masuk && $a->jam_pulang) { $jumlah['lupa_absen_masuk']++; }
                    if ($a->jam_pulang && $a->menit_kurang > 0) $jumlah['pulang_awal']++;
                    $telat = max(0, (int) ($a->menit_terlambat ?? 0));
                    if ($telat > 0 || ($a->status === 'terlambat' && $a->menit_terlambat === null)) {
                        $jumlah['terlambat']++;
                    }
                    if (!$a->jam_pulang && $tgl < $hariIni) $jumlah['belum_lengkap']++;
                    $projection = AdminDailyAttendanceService::row($user, $a, true, false, $tgl, $hariIni);
                    $status = $projection['status'];
                    $statusExtra = $projection['extra'];
                    $keterangan = $statusExtra ?? '';
                    $note = trim((string) ($a->keterangan ?? ''));
                    if ($note !== '' && $note !== $status && $note !== $keterangan) $keterangan = $keterangan === '' ? $note : $keterangan.' · '.$note;
                } elseif ($izin->has($tgl)) {
                    $key = 'menunggu'; $status = 'Menunggu Izin';
                    $jumlah['menunggu']++;
                } elseif ($notActivated) {
                    $jumlah['belum']++;
                    $status = $tgl > $hariIni ? 'Belum Dijalani' : 'Belum Aktivasi';
                } elseif ($tgl < $hariIni) {
                    $key = 'alpa'; $status = 'Alpa';
                    $jumlah['alpa']++;
                } else {
                    $jumlah['belum']++;
                    $status = $tgl > $hariIni ? 'Belum Dijalani' : 'Belum Absen Masuk';
                    if ($tgl === $hariIni && $user->is_active && $p->status === 'diterima') {
                        $schedule = app(JadwalAbsensiService::class);
                        if ($sekarang->greaterThan($schedule->batasMasuk($schedule->aturan($user, $sekarang), $sekarang))) {
                            $status = 'Alpa';
                            $key = 'alpa';
                            $jumlah['belum']--;
                            $jumlah['alpa']++;
                        }
                    }
                }

                $dinilai = self::hariDinilai($key, $tgl, $hariIni);
                if ($dinilai) $jumlah['hari_dinilai']++;
            }
            if (!$rincian) continue;
            $report = $reports->get($tgl);
            $baris[] = [
                'tanggal' => $tanggal,
                'hari_kerja' => $hariKerja,
                'dinilai' => $dinilai,
                'status' => $status,
                'key' => $key,
                'masuk' => $a?->jam_masuk?->format('H:i'),
                'pulang' => $a?->jam_pulang?->format('H:i'),
                'pulang_wajib' => $a?->pulang_wajib_pada?->format('H:i'),
                'sumber_jadwal' => $a ? AttendanceMonitoringProjection::label($a->sumber_jadwal) : null,
                'terlambat' => $telat,
                'keterangan' => $keterangan,
                'status_extra' => $statusExtra,
                'kurang_waktu' => (int) ($a?->menit_kurang ?? 0),
                'laporan_kegiatan' => $report ? $report->laporan_kegiatan : $a?->laporan_kegiatan,
                'foto_kegiatan' => $report ? $report->foto_kegiatan : $a?->foto_kegiatan,
                'report_status' => DailyReportWorkflow::status($report,$a,!$hariKerja || $notActivated || in_array($a?->status,['izin','sakit'],true)),
                'report_id' => $report?->id,
            ];
        }
        $jumlah['persen_hadir'] = $jumlah['hari_dinilai'] > 0
            ? round($jumlah['hadir'] / $jumlah['hari_dinilai'] * 100, 1) : 0;

        return [
            'tersedia' => true,
            'nama' => $user->name,
            'nis_nim' => $p->nis_nim,
            'jenis' => $p->jenis,
            'instansi' => $p->instansi_pendidikan,
            'mulai' => $mulaiAsli,
            'mulai_digital' => $mulai,
            'selesai' => $selesai,
            'jumlah' => $jumlah,
            'baris' => $baris,
        ];
    }
}
